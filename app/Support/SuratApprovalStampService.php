<?php

namespace App\Support;

use App\Models\SuratKeluar;
use App\Models\SuratKeluarTemplate;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SuratApprovalStampService
{
    public function generateSignedFile(SuratKeluar $surat): ?string
    {
        if (! $surat->approval_verification_url) {
            return null;
        }

        $surat->loadMissing(['template', 'approvedBy']);

        $templateSignedFile = $this->generateSignedTemplateFile($surat);
        if ($templateSignedFile) {
            return $templateSignedFile;
        }

        if (! $surat->file_surat) {
            return null;
        }

        $sourcePath = public_path('uploadsk/' . $surat->file_surat);
        if (! file_exists($sourcePath)) {
            throw new RuntimeException('File surat sumber tidak ditemukan untuk proses tanda tangan digital.');
        }

        $extension = strtolower(pathinfo($surat->file_surat, PATHINFO_EXTENSION));

        return match ($extension) {
            'pdf' => $this->stampPdf($surat, $sourcePath),
            'html' => $this->stampHtml($surat, $sourcePath),
            default => null,
        };
    }

    public function deleteSignedFile(?string $fileName): void
    {
        if (! $fileName) {
            return;
        }

        $path = public_path('uploadsk/' . $fileName);
        if (file_exists($path)) {
            unlink($path);
        }
    }

    private function stampPdf(SuratKeluar $surat, string $sourcePath): string
    {
        $pdf = new Fpdi();
        $pageCount = $pdf->setSourceFile($sourcePath);
        $qrTempPath = $this->createTemporaryQrPng($surat->approval_verification_url);
        $placement = $this->resolvePdfQrPlacement($surat, $pageCount);

        try {
            for ($page = 1; $page <= $pageCount; $page++) {
                $templateId = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($templateId);

                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($templateId);

                if ($placement && $page === $placement['page']) {
                    $this->drawPlacedQr($pdf, $qrTempPath, $placement);
                } elseif (! $placement && $page === $pageCount) {
                    $this->drawApprovalPanel($pdf, $qrTempPath, $surat, $size['width'], $size['height']);
                }
            }

            $outputName = $this->buildOutputName($surat, 'pdf');
            $targetPath = public_path('uploadsk/' . $outputName);
            $pdf->Output('F', $targetPath);

            return $outputName;
        } finally {
            if (file_exists($qrTempPath)) {
                unlink($qrTempPath);
            }
        }
    }

    private function stampHtml(SuratKeluar $surat, string $sourcePath): string
    {
        $html = file_get_contents($sourcePath);
        if ($html === false) {
            throw new RuntimeException('File HTML surat tidak dapat dibaca.');
        }

        $qrSvg = $this->generateQrSvg($surat->approval_verification_url, 240);
        $approvedAt = $surat->approved_at?->copy()->locale('id')->translatedFormat('d F Y H:i') ?? '-';
        $approvedBy = e($surat->approvedBy->name ?? 'Pimpinan');
        $verificationUrl = e($surat->approval_verification_url);

        $placeholderQrMarkup = <<<HTML
<span aria-label="QR Tanda Tangan" style="width:140px;height:140px;display:inline-block;vertical-align:middle;">{$qrSvg}</span>
HTML;

        $approvalBlock = <<<HTML
<section style="margin-top:32px;padding:18px;border:1px solid #d7dee8;border-radius:14px;background:#f8fbff;display:flex;align-items:center;justify-content:space-between;gap:20px;">
    <div style="font-family:Arial,sans-serif;font-size:13px;line-height:1.6;color:#1f2937;">
        <div style="font-size:16px;font-weight:700;margin-bottom:6px;">Tanda Tangan Digital</div>
        <div>Disetujui oleh: {$approvedBy}</div>
        <div>Waktu persetujuan: {$approvedAt}</div>
        <div>Scan QR untuk verifikasi keaslian surat.</div>
        <div style="margin-top:6px;color:#2563eb;word-break:break-all;">{$verificationUrl}</div>
    </div>
    <div style="min-width:150px;text-align:center;">
        {$placeholderQrMarkup}
    </div>
</section>
HTML;

        if (Str::contains($html, '<!--TTD_QR-->')) {
            $html = str_replace('<!--TTD_QR-->', $placeholderQrMarkup, $html);
        } elseif (Str::contains($html, '</body>')) {
            $html = str_replace('</body>', $approvalBlock . '</body>', $html);
        } else {
            $html .= $approvalBlock;
        }

        $outputName = $this->buildOutputName($surat, 'html');
        $targetPath = public_path('uploadsk/' . $outputName);
        file_put_contents($targetPath, $html);

        return $outputName;
    }

    private function generateSignedTemplateFile(SuratKeluar $surat): ?string
    {
        $template = $surat->template;
        if (! $template instanceof SuratKeluarTemplate) {
            return null;
        }

        $extension = strtolower((string) $template->file_extension);
        if ($extension !== 'docx') {
            return null;
        }

        $templatePath = public_path('surat_templates/' . $template->file_template);
        if (! file_exists($templatePath) || ! SuratTemplateRenderer::hasPlaceholder($templatePath, $extension, 'ttd_qr')) {
            return null;
        }

        $qrTempPath = $this->createTemporaryQrPng($surat->approval_verification_url);

        try {
            $outputBaseName = pathinfo($this->buildOutputName($surat, 'pdf'), PATHINFO_FILENAME);
            $generatedDocx = SuratTemplateRenderer::renderDocxTemplateWithImage(
                $templatePath,
                $this->buildTemplateReplacementData($surat),
                $outputBaseName,
                'ttd_qr',
                $qrTempPath,
                $template->qr_pdf_width ?: 28,
                $template->qr_pdf_height ?: ($template->qr_pdf_width ?: 28)
            );

            if (! $generatedDocx) {
                return null;
            }

            return $this->convertWordToPdfIfNeeded($generatedDocx);
        } finally {
            if (file_exists($qrTempPath)) {
                unlink($qrTempPath);
            }
        }
    }

    private function drawApprovalPanel(Fpdi $pdf, string $qrPath, SuratKeluar $surat, float $pageWidth, float $pageHeight): void
    {
        $panelWidth = min(72, $pageWidth * 0.33);
        $panelHeight = 42;
        $margin = 10;
        $x = max($margin, $pageWidth - $panelWidth - $margin);
        $y = max($margin, $pageHeight - $panelHeight - $margin);
        $qrSize = 24;

        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetDrawColor(190, 198, 210);
        $pdf->Rect($x, $y, $panelWidth, $panelHeight, 'DF');

        $pdf->Image($qrPath, $x + 3, $y + 3, $qrSize, $qrSize, 'PNG');

        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetXY($x + 30, $y + 4);
        $pdf->Cell($panelWidth - 33, 4, 'TTD Digital', 0, 2);

        $pdf->SetFont('Arial', '', 7);
        $pdf->SetX($x + 30);
        $pdf->MultiCell($panelWidth - 33, 3.5, $this->toAscii('Disetujui: ' . ($surat->approvedBy->name ?? 'Pimpinan')));

        $approvedAt = $surat->approved_at?->format('d-m-Y H:i') ?? '-';
        $pdf->SetX($x + 30);
        $pdf->MultiCell($panelWidth - 33, 3.5, 'Waktu: ' . $approvedAt);

        $pdf->SetXY($x + 3, $y + 30);
        $pdf->SetFont('Arial', '', 6);
        $pdf->Cell($panelWidth - 6, 3, 'Scan QR untuk verifikasi', 0, 2);
    }

    private function createTemporaryQrPng(string $url): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'qr_');

        if ($tmpPath === false) {
            throw new RuntimeException('File sementara QR tidak dapat dibuat.');
        }

        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('Ekstensi GD belum tersedia untuk membuat QR PNG.');
        }

        $matrix = Encoder::encode($url, ErrorCorrectionLevel::H(), 'UTF-8')->getMatrix();
        $margin = 1;
        $moduleCount = $matrix->getWidth() + ($margin * 2);
        $targetSize = 320;
        $moduleSize = max(4, (int) floor($targetSize / $moduleCount));
        $imageSize = $moduleCount * $moduleSize;

        $image = imagecreatetruecolor($imageSize, $imageSize);
        if ($image === false) {
            throw new RuntimeException('Canvas QR PNG tidak dapat dibuat.');
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);

        imagefill($image, 0, 0, $white);

        for ($y = 0; $y < $matrix->getHeight(); $y++) {
            for ($x = 0; $x < $matrix->getWidth(); $x++) {
                if ($matrix->get($x, $y) !== 1) {
                    continue;
                }

                $left = ($x + $margin) * $moduleSize;
                $top = ($y + $margin) * $moduleSize;
                $right = $left + $moduleSize - 1;
                $bottom = $top + $moduleSize - 1;

                imagefilledrectangle($image, $left, $top, $right, $bottom, $black);
            }
        }

        $saved = imagepng($image, $tmpPath);
        imagedestroy($image);

        if (! $saved) {
            throw new RuntimeException('QR PNG tidak dapat disimpan ke file sementara.');
        }

        return $tmpPath;
    }

    private function resolvePdfQrPlacement(SuratKeluar $surat, int $pageCount): ?array
    {
        $surat->loadMissing('template');
        $template = $surat->template;

        if (! $template instanceof SuratKeluarTemplate || ! $template->hasPdfQrPlacement()) {
            return null;
        }

        $page = match ($template->qr_pdf_page_mode) {
            'first' => 1,
            'custom' => min(max((int) ($template->qr_pdf_page_number ?: 1), 1), $pageCount),
            default => $pageCount,
        };

        return [
            'page' => $page,
            'x' => (float) $template->qr_pdf_x,
            'y' => (float) $template->qr_pdf_y,
            'width' => (float) $template->qr_pdf_width,
            'height' => (float) $template->qr_pdf_height,
        ];
    }

    private function drawPlacedQr(Fpdi $pdf, string $qrPath, array $placement): void
    {
        $pdf->Image(
            $qrPath,
            $placement['x'],
            $placement['y'],
            $placement['width'],
            $placement['height'],
            'PNG'
        );
    }

    private function generateQrSvg(string $url, int $size): string
    {
        return (string) QrCode::format('svg')
            ->size($size)
            ->margin(1)
            ->errorCorrection('H')
            ->generate($url);
    }

    private function buildOutputName(SuratKeluar $surat, string $extension): string
    {
        return time() . '_signed_' . Str::slug($surat->nomor_surat ?: ('surat-' . $surat->getKey())) . '.' . $extension;
    }

    private function buildTemplateReplacementData(SuratKeluar $surat): array
    {
        $tanggalSurat = $surat->tanggal_surat
            ? Carbon::parse($surat->tanggal_surat)->locale('id')->translatedFormat('d F Y')
            : '';

        return array_merge([
            'nomor_surat' => $surat->nomor_surat,
            'tujuan' => $surat->tujuan,
            'tanggal_surat' => $tanggalSurat,
            'perihal' => $surat->perihal,
        ], $surat->template_data ?? []);
    }

    private function convertWordToPdfIfNeeded(string $fileName): string
    {
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (! in_array($extension, ['doc', 'docx'], true)) {
            return $fileName;
        }

        $uploadPath = public_path('uploadsk');
        $originalFilePath = $uploadPath . DIRECTORY_SEPARATOR . $fileName;
        $baseFileName = pathinfo($fileName, PATHINFO_FILENAME);
        $pdfPath = $uploadPath . DIRECTORY_SEPARATOR . $baseFileName . '.pdf';
        $soffice = '"C:\Program Files\LibreOffice\program\soffice.exe"';

        $command = $soffice
            . ' --headless --convert-to pdf'
            . ' --outdir ' . escapeshellarg($uploadPath)
            . ' ' . escapeshellarg($originalFilePath);

        exec($command, $output, $returnCode);

        if ($returnCode === 0 && file_exists($pdfPath)) {
            if (file_exists($originalFilePath)) {
                unlink($originalFilePath);
            }

            return $baseFileName . '.pdf';
        }

        return $fileName;
    }

    private function toAscii(string $value): string
    {
        return preg_replace('/[^\x20-\x7E]/', '', $value) ?: 'Disetujui digital';
    }
}
