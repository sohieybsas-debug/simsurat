<?php

namespace App\Support;

use App\Models\DisposisiPenarikan;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use Throwable;

class PenarikanDispositionDocumentService
{
    private const TEMPLATE_FILES = [
        'app/penarikan_template/Template_penarikan.docx',
    ];
    private const TEMPLATE_QR_PIMPINAN_1_KEYS = ['qr_pimpinan1', 'ttd_qr_pimpinan_1'];
    private const TEMPLATE_QR_PIMPINAN_2_KEYS = ['qr_pimpinan2', 'ttd_qr_pimpinan_2'];
    private const LIBREOFFICE_BINARIES = [
        'C:\Program Files\LibreOffice\program\soffice.com',
        'C:\Program Files\LibreOffice\program\soffice.exe',
    ];

    public function __construct(
        private readonly SuratMasukDispositionTemplatePreparer $templatePreparer
    ) {
    }

    public function generateFinalDocument(DisposisiPenarikan $disposisi): string
    {
        $disposisi->loadMissing(['penarikan', 'dariUser', 'approvedBy', 'approvedByPimpinan2', 'keUser']);

        if (! $disposisi->penarikan) {
            throw new RuntimeException('Data penarikan untuk disposisi ini tidak ditemukan.');
        }

        $temporaryPaths = [];

        try {
            $qrPaths = [];
            $verificationUrls = $this->resolveApprovalVerificationUrls($disposisi);

            foreach ($verificationUrls as $stage => $verificationUrl) {
                if (! $verificationUrl) {
                    continue;
                }

                $qrPaths[$stage] = $this->createTemporaryQrPng($verificationUrl);
                $temporaryPaths[] = $qrPaths[$stage];
            }

            if ($qrPaths === []) {
                throw new RuntimeException('Token QR verifikasi belum tersedia.');
            }

            $generatedPdfPath = $this->buildPdfFromTemplate($disposisi, $qrPaths, $temporaryPaths);
            $temporaryPaths[] = $generatedPdfPath;

            $outputName = $this->buildOutputName($disposisi);
            $targetPath = public_path('uploads/' . $outputName);

            $sourceFiles = [$generatedPdfPath];
            $buktiPdfPath = $this->buildBuktiPenarikanPdf($disposisi, $temporaryPaths);

            if ($buktiPdfPath) {
                $sourceFiles[] = $buktiPdfPath;
            }

            $this->mergePdfFiles($sourceFiles, $targetPath);

            return $outputName;
        } finally {
            $this->cleanupTemporaryPaths($temporaryPaths);
        }
    }

    public function deleteGeneratedFile(?string $fileName): void
    {
        if (! $fileName) {
            return;
        }

        $path = public_path('uploads/' . $fileName);
        if (file_exists($path)) {
            @unlink($path);
        }
    }

    private function buildPdfFromTemplate(DisposisiPenarikan $disposisi, array $qrPaths, array &$temporaryPaths): string
    {
        $templatePath = $this->resolveTemplatePath();
        if (! file_exists($templatePath)) {
            throw new RuntimeException('Template disposisi penarikan tidak ditemukan.');
        }

        $temporaryDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi_penarikan_' . Str::lower(Str::random(10));
        if (! mkdir($temporaryDir, 0755, true) && ! is_dir($temporaryDir)) {
            throw new RuntimeException('Folder sementara disposisi penarikan tidak dapat dibuat.');
        }

        $temporaryPaths[] = $temporaryDir;

        $preparedTemplatePath = $temporaryDir . DIRECTORY_SEPARATOR . 'template_penarikan_working.docx';
        $this->templatePreparer->prepareForTemplateProcessor($templatePath, $preparedTemplatePath);
        $temporaryPaths[] = $preparedTemplatePath;

        $templateProcessor = new TemplateProcessor($preparedTemplatePath);
        $templateProcessor->setMacroChars('{{', '}}');

        $templateVariables = $templateProcessor->getVariables();
        if ($templateVariables === []) {
            throw new RuntimeException('Placeholder template penarikan tidak ditemukan.');
        }

        $this->ensureRequiredQrPlaceholdersExist($templateVariables, $qrPaths);
        $this->fillDocxTemplate($templateProcessor, $templateVariables, $this->buildTemplateReplacementData($disposisi), $qrPaths);

        $generatedDocxPath = $temporaryDir . DIRECTORY_SEPARATOR . 'disposisi_penarikan_' . Str::lower(Str::random(10)) . '.docx';
        $templateProcessor->saveAs($generatedDocxPath);
        $temporaryPaths[] = $generatedDocxPath;

        $generatedPdfPath = $this->convertWordToPdfIfNeeded($generatedDocxPath);
        if ($generatedPdfPath !== $generatedDocxPath) {
            $temporaryPaths[] = $generatedPdfPath;
        }

        return $generatedPdfPath;
    }

    private function buildTemplateReplacementData(DisposisiPenarikan $disposisi): array
    {
        $penarikan = $disposisi->penarikan;

        return [
            'penarikan' => $this->valueOrDash($penarikan?->penarikan),
            'jenis_bank' => $this->valueOrDash($penarikan?->jenis_bank),
            'nominal' => $penarikan?->nominal_formatted ?? '-',
            'terhitung' => $this->valueOrDash($penarikan?->terhitung),
            'tanggal' => $this->valueOrDash($penarikan?->tanggal_formatted),
            'catatan_pimpinan2' => $this->valueOrDash($disposisi->catatan_pimpinan_2),
            'catatan_pimpinan_2' => $this->valueOrDash($disposisi->catatan_pimpinan_2),
            'catatan_pimpinan1' => $this->valueOrDash($disposisi->catatan_pimpinan_1),
            'catatan_pimpinan_1' => $this->valueOrDash($disposisi->catatan_pimpinan_1),
            'approval_qr_token_pimpinan_2' => $this->valueOrDash($disposisi->approval_qr_token_pimpinan_2),
            'approval_qr_token_pimpinan_1' => $this->valueOrDash($disposisi->approval_qr_token),
            'approval_qr_token' => $this->valueOrDash($disposisi->approval_qr_token),
        ];
    }

    private function fillDocxTemplate(
        TemplateProcessor $templateProcessor,
        array $templateVariables,
        array $replacementData,
        array $qrPaths
    ): void {
        $groupedVariables = $this->groupTemplateVariablesByBaseKey($templateVariables);

        foreach ($replacementData as $key => $value) {
            foreach ($groupedVariables[$key] ?? [] as $variableName) {
                $templateProcessor->setValue($variableName, $value);
            }
        }

        $imageReplacements = [
            'qr_pimpinan2' => $qrPaths['pimpinan_2'] ?? null,
            'ttd_qr_pimpinan_2' => $qrPaths['pimpinan_2'] ?? null,
            'qr_pimpinan1' => $qrPaths['pimpinan_1'] ?? null,
            'ttd_qr_pimpinan_1' => $qrPaths['pimpinan_1'] ?? null,
        ];

        foreach ($imageReplacements as $placeholderKey => $imagePath) {
            foreach ($groupedVariables[$placeholderKey] ?? [] as $variableName) {
                if ($imagePath) {
                    $templateProcessor->setImageValue($variableName, [
                        'path' => $imagePath,
                        'width' => 100,
                        'height' => 100,
                    ]);

                    continue;
                }

                $templateProcessor->setValue($variableName, '');
            }
        }
    }

    private function ensureRequiredQrPlaceholdersExist(array $templateVariables, array $qrPaths): void
    {
        $groupedVariables = $this->groupTemplateVariablesByBaseKey($templateVariables);
        $requiredQrKeys = [];

        if ($qrPaths['pimpinan_2'] ?? null) {
            $requiredQrKeys[] = self::TEMPLATE_QR_PIMPINAN_2_KEYS;
        }

        if ($qrPaths['pimpinan_1'] ?? null) {
            $requiredQrKeys[] = self::TEMPLATE_QR_PIMPINAN_1_KEYS;
        }

        foreach ($requiredQrKeys as $placeholderKeys) {
            foreach ($placeholderKeys as $placeholderKey) {
                if (($groupedVariables[$placeholderKey] ?? []) !== []) {
                    continue 2;
                }
            }

            throw new RuntimeException('Placeholder QR pada template disposisi penarikan tidak ditemukan.');
        }
    }

    private function groupTemplateVariablesByBaseKey(array $templateVariables): array
    {
        $groupedVariables = [];

        foreach ($templateVariables as $templateVariable) {
            $baseKey = $this->templateVariableBaseKey($templateVariable);
            $groupedVariables[$baseKey][] = $templateVariable;
        }

        return $groupedVariables;
    }

    private function templateVariableBaseKey(string $templateVariable): string
    {
        $segments = preg_split('/[:|]/', $templateVariable, 2);

        return trim((string) ($segments[0] ?? $templateVariable));
    }

    private function resolveApprovalVerificationUrls(DisposisiPenarikan $disposisi): array
    {
        return [
            'pimpinan_2' => $disposisi->pimpinan_2_approval_verification_url,
            'pimpinan_1' => $disposisi->pimpinan_1_approval_verification_url,
        ];
    }

    private function createTemporaryQrPng(string $url): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'qr_pn_');

        if ($tmpPath === false) {
            throw new RuntimeException('File sementara QR penarikan tidak dapat dibuat.');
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
            throw new RuntimeException('Canvas QR PNG penarikan tidak dapat dibuat.');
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
            throw new RuntimeException('QR PNG penarikan tidak dapat disimpan ke file sementara.');
        }

        return $tmpPath;
    }

    private function buildOutputName(DisposisiPenarikan $disposisi): string
    {
        $base = $disposisi->penarikan?->penarikan ?: ('penarikan-' . $disposisi->penarikan_id);

        return time() . '_disposisi_penarikan_' . Str::slug($base) . '.pdf';
    }

    private function buildBuktiPenarikanPdf(DisposisiPenarikan $disposisi, array &$temporaryPaths): ?string
    {
        $proofFile = $disposisi->penarikan?->bukti_penarikan;
        if (! $proofFile) {
            return null;
        }

        $proofPath = public_path('uploads/penarikan_bukti/' . $proofFile);
        if (! file_exists($proofPath)) {
            return null;
        }

        $extension = strtolower(pathinfo($proofPath, PATHINFO_EXTENSION));
        if (! in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
            throw new RuntimeException('Format bukti penarikan belum didukung untuk digabungkan.');
        }

        $imageSize = @getimagesize($proofPath);
        if (! is_array($imageSize) || empty($imageSize[0]) || empty($imageSize[1])) {
            throw new RuntimeException('Ukuran gambar bukti penarikan tidak dapat dibaca.');
        }

        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, 'Bukti Penarikan', 0, 1, 'C');

        $pageWidth = 210;
        $pageHeight = 297;
        $usableWidth = 170;
        $usableHeight = 240;
        $imageWidthPx = (float) $imageSize[0];
        $imageHeightPx = (float) $imageSize[1];
        $ratio = min($usableWidth / $imageWidthPx, $usableHeight / $imageHeightPx);
        $renderWidth = $imageWidthPx * $ratio;
        $renderHeight = $imageHeightPx * $ratio;
        $x = ($pageWidth - $renderWidth) / 2;
        $y = 25 + (($usableHeight - $renderHeight) / 2);

        $pdf->Image($proofPath, $x, $y, $renderWidth, $renderHeight, strtoupper($extension === 'jpg' ? 'jpeg' : $extension));

        $outputPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bukti_penarikan_' . Str::lower(Str::random(10)) . '.pdf';
        $pdf->Output('F', $outputPath);
        $temporaryPaths[] = $outputPath;

        return $outputPath;
    }

    private function convertWordToPdfIfNeeded(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if (! in_array($extension, ['doc', 'docx'], true)) {
            return $filePath;
        }

        $outputDir = dirname($filePath);
        $baseFileName = pathinfo($filePath, PATHINFO_FILENAME);
        $pdfPath = $outputDir . DIRECTORY_SEPARATOR . $baseFileName . '.pdf';

        $this->convertWithLibreOffice(
            $filePath,
            $outputDir,
            $pdfPath,
            'Template disposisi penarikan gagal dikonversi ke PDF.'
        );

        if (file_exists($filePath)) {
            unlink($filePath);
        }

        return $pdfPath;
    }

    private function mergePdfFiles(array $sourceFiles, string $targetPath): void
    {
        $pdf = new Fpdi();

        foreach ($sourceFiles as $sourceFile) {
            try {
                $pageCount = $pdf->setSourceFile($sourceFile);
            } catch (Throwable $exception) {
                throw new RuntimeException('File output disposisi penarikan tidak dapat digabungkan. Detail: ' . $exception->getMessage());
            }

            for ($page = 1; $page <= $pageCount; $page++) {
                $templateId = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($templateId);

                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($templateId);
            }
        }

        $pdf->Output('F', $targetPath);
    }

    private function convertWithLibreOffice(
        string $sourcePath,
        string $outputDir,
        string $pdfPath,
        string $failureMessage
    ): void {
        $binary = $this->resolveLibreOfficeBinary();
        $profileDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'libreoffice_profile_' . Str::lower(Str::random(10));

        if (! mkdir($profileDir, 0755, true) && ! is_dir($profileDir)) {
            throw new RuntimeException('Folder profil LibreOffice sementara tidak dapat dibuat.');
        }

        $command = escapeshellarg($binary)
            . ' --headless --nologo --nodefault --norestore --nolockcheck --nofirststartwizard'
            . ' ' . escapeshellarg('-env:UserInstallation=' . $this->toLibreOfficeFileUrl($profileDir))
            . ' --convert-to pdf'
            . ' --outdir ' . escapeshellarg($outputDir)
            . ' ' . escapeshellarg($sourcePath)
            . ' 2>&1';

        try {
            exec($command, $output, $returnCode);
        } finally {
            $this->deleteDirectoryRecursively($profileDir);
        }

        if ($returnCode !== 0 || ! file_exists($pdfPath)) {
            $detail = trim(implode(PHP_EOL, $output));
            throw new RuntimeException($detail !== ''
                ? $failureMessage . ' Detail: ' . $detail
                : $failureMessage);
        }
    }

    private function resolveLibreOfficeBinary(): string
    {
        foreach (self::LIBREOFFICE_BINARIES as $binary) {
            if (file_exists($binary)) {
                return $binary;
            }
        }

        throw new RuntimeException('LibreOffice tidak ditemukan untuk konversi PDF.');
    }

    private function resolveTemplatePath(): string
    {
        foreach (self::TEMPLATE_FILES as $templateFile) {
            $path = storage_path($templateFile);

            if (file_exists($path)) {
                return $path;
            }
        }

        return storage_path(self::TEMPLATE_FILES[0]);
    }

    private function cleanupTemporaryPaths(array $paths): void
    {
        rsort($paths);

        foreach ($paths as $path) {
            if (! $path || ! file_exists($path)) {
                continue;
            }

            if (is_dir($path)) {
                $this->deleteDirectoryRecursively($path);
                continue;
            }

            @unlink($path);
        }
    }

    private function toLibreOfficeFileUrl(string $path): string
    {
        $normalizedPath = str_replace('\\', '/', $path);

        if (preg_match('/^[A-Za-z]:/', $normalizedPath) === 1) {
            $normalizedPath = '/' . $normalizedPath;
        }

        return 'file://' . $normalizedPath;
    }

    private function deleteDirectoryRecursively(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $items = array_diff(scandir($path) ?: [], ['.', '..']);

        foreach ($items as $item) {
            $itemPath = $path . DIRECTORY_SEPARATOR . $item;

            if (is_dir($itemPath)) {
                $this->deleteDirectoryRecursively($itemPath);
                continue;
            }

            @unlink($itemPath);
        }

        @rmdir($path);
    }

    private function valueOrDash(?string $value): string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : '-';
    }
}
