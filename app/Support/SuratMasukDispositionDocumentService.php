<?php

namespace App\Support;

use App\Models\DisposisiSuratMasuk;
use App\Models\SuratMasuk;
use App\Models\User;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use Throwable;

class SuratMasukDispositionDocumentService
{
    private const READ_ONLY_TEMPLATE_FILES = [
        'app/disposition_templates/template_disposisi.docx',
        'app/disposition_templates/template_disposisi.pdf',
    ];
    private const TEMPLATE_FILES = [
        'app/disposition_templates/surat_masuk_disposisi_template_fixed.docx',
        'app/disposition_templates/surat_masuk_disposisi_template_ready.docx',
    ];
    private const TEMPLATE_QR_PIMPINAN_1_KEYS = ['qr_pimpinan1', 'ttd_qr_pimpinan_1'];
    private const TEMPLATE_QR_PIMPINAN_2_KEYS = ['qr_pimpinan2', 'ttd_qr_pimpinan_2'];
    private const LIBREOFFICE_BINARIES = [
        'C:\Program Files\LibreOffice\program\soffice.com',
        'C:\Program Files\LibreOffice\program\soffice.exe',
    ];
    private const GHOSTSCRIPT_BINARIES = [
        'C:\Program Files\gs\gs10.01.2\bin\gswin64c.exe',
        'C:\Program Files\gs\gs10.01.2\bin\gswin32c.exe',
    ];

    public function __construct(
        private readonly SuratMasukDispositionTemplatePreparer $templatePreparer
    ) {
    }

    public function generateFinalDocument(DisposisiSuratMasuk $disposisi): string
    {
        $disposisi->loadMissing(['suratMasuk.lembaga', 'dariUser', 'approvedBy', 'approvedByPimpinan2', 'keUser']);

        if (! $disposisi->suratMasuk) {
            throw new RuntimeException('Surat masuk untuk disposisi ini tidak ditemukan.');
        }

        $temporaryPaths = [];

        try {
            $sourcePdfPath = $this->resolveSuratMasukPdfPath($disposisi->suratMasuk, $temporaryPaths);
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

            $sheetPath = $this->buildDispositionTemplatePdf($disposisi, $qrPaths, $temporaryPaths);
            $temporaryPaths[] = $sheetPath;

            $outputName = $this->buildOutputName($disposisi);
            $targetPath = public_path('uploads/' . $outputName);

            $this->mergePdfFiles([$sheetPath, $sourcePdfPath], $targetPath);

            return $outputName;
        } finally {
            $this->cleanupTemporaryPaths($temporaryPaths);
        }
    }

    private function buildDispositionTemplatePdf(DisposisiSuratMasuk $disposisi, array $qrPaths, array &$temporaryPaths): string
    {
        $readOnlyTemplatePath = $this->resolveReadOnlyTemplatePath();

        if ($readOnlyTemplatePath) {
            try {
                $extension = strtolower(pathinfo($readOnlyTemplatePath, PATHINFO_EXTENSION));

                if (in_array($extension, ['doc', 'docx'], true)) {
                    return $this->buildDispositionSheetPdfFromDocxTemplate(
                        $disposisi,
                        $qrPaths,
                        $readOnlyTemplatePath,
                        $temporaryPaths
                    );
                }

                return $this->buildDispositionSheetPdfFromReadOnlyTemplate(
                    $disposisi,
                    $qrPaths,
                    $readOnlyTemplatePath,
                    $temporaryPaths
                );
            } catch (Throwable $exception) {
                Log::warning('Template disposisi kantor gagal dirender, fallback ke template internal.', [
                    'disposisi_id' => $disposisi->id_disposisi,
                    'template_path' => $readOnlyTemplatePath,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        $templatePath = $this->resolveTemplatePath();
        $qrPlaceholders = $this->resolveTemplateQrPlaceholders($templatePath);

        if (
            ! file_exists($templatePath)
            || ($qrPaths['pimpinan_1'] ?? null) && ! $qrPlaceholders['pimpinan_1']
            || ($qrPaths['pimpinan_2'] ?? null) && ! $qrPlaceholders['pimpinan_2']
        ) {
            return $this->buildDispositionSheetPdf($disposisi, $qrPaths);
        }

        $temporaryDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi_docx_' . Str::lower(Str::random(10));
        if (! mkdir($temporaryDir, 0755, true) && ! is_dir($temporaryDir)) {
            throw new RuntimeException('Folder sementara template disposisi tidak dapat dibuat.');
        }

        $temporaryPaths[] = $temporaryDir;
        $outputBaseName = 'disposisi_sheet_' . Str::lower(Str::random(10));

        $imagePlaceholders = [];

        if (($qrPaths['pimpinan_2'] ?? null) && $qrPlaceholders['pimpinan_2']) {
            $imagePlaceholders[$qrPlaceholders['pimpinan_2']] = [
                'path' => $qrPaths['pimpinan_2'],
                'width_mm' => 28,
                'height_mm' => 28,
                'name' => 'QR Pimpinan 2',
            ];
        }

        if (($qrPaths['pimpinan_1'] ?? null) && $qrPlaceholders['pimpinan_1']) {
            $imagePlaceholders[$qrPlaceholders['pimpinan_1']] = [
                'path' => $qrPaths['pimpinan_1'],
                'width_mm' => 28,
                'height_mm' => 28,
                'name' => 'QR Pimpinan 1',
            ];
        }

        if ($imagePlaceholders === []) {
            return $this->buildDispositionSheetPdf($disposisi, $qrPaths);
        }

        try {
            $generatedDocx = SuratTemplateRenderer::renderDocxTemplateWithImages(
                $templatePath,
                $this->buildTemplateReplacementData($disposisi),
                $outputBaseName,
                $imagePlaceholders,
                $temporaryDir
            );

            if (! $generatedDocx) {
                throw new RuntimeException('Placeholder QR pada template disposisi tidak ditemukan.');
            }

            $generatedDocxPath = $temporaryDir . DIRECTORY_SEPARATOR . $generatedDocx;
            $temporaryPaths[] = $generatedDocxPath;

            $generatedPdfPath = $this->convertWordToPdfIfNeeded($generatedDocxPath);
            if ($generatedPdfPath !== $generatedDocxPath) {
                $temporaryPaths[] = $generatedPdfPath;
            }

            return $generatedPdfPath;
        } catch (Throwable $exception) {
            Log::warning('Template disposisi surat masuk gagal dirender, fallback ke PDF manual.', [
                'disposisi_id' => $disposisi->id_disposisi,
                'message' => $exception->getMessage(),
            ]);

            return $this->buildDispositionSheetPdf($disposisi, $qrPaths);
        }
    }

    public function deleteGeneratedFile(?string $fileName): void
    {
        if (! $fileName) {
            return;
        }

        $path = public_path('uploads/' . $fileName);
        if (file_exists($path)) {
            unlink($path);
        }
    }

    private function resolveSuratMasukPdfPath(SuratMasuk $suratMasuk, array &$temporaryPaths): string
    {
        $sourcePath = public_path('uploads/' . $suratMasuk->file_surat);
        if (! file_exists($sourcePath)) {
            throw new RuntimeException('File surat masuk sumber tidak ditemukan.');
        }

        $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
        if ($extension === 'pdf') {
            return $sourcePath;
        }

        if (! in_array($extension, ['doc', 'docx'], true)) {
            throw new RuntimeException('Format file surat masuk belum didukung untuk digabungkan otomatis.');
        }

        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'surat_masuk_pdf_' . Str::lower(Str::random(10));
        if (! mkdir($tempDir, 0755, true) && ! is_dir($tempDir)) {
            throw new RuntimeException('Folder sementara untuk konversi PDF tidak dapat dibuat.');
        }

        $temporaryPaths[] = $tempDir;

        $pdfPath = $tempDir . DIRECTORY_SEPARATOR . pathinfo($suratMasuk->file_surat, PATHINFO_FILENAME) . '.pdf';
        $this->convertWithLibreOffice(
            $sourcePath,
            $tempDir,
            $pdfPath,
            'File surat masuk gagal dikonversi ke PDF untuk proses disposisi final.'
        );

        return $pdfPath;
    }

    private function buildDispositionSheetPdf(DisposisiSuratMasuk $disposisi, array $qrPaths): string
    {
        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();

        $suratMasuk = $disposisi->suratMasuk;
        $lembaga = $suratMasuk->lembaga?->nama_lembaga ?? 'Lembaga';

        $pdf->SetFillColor(243, 246, 249);
        $pdf->SetDrawColor(210, 218, 230);
        $pdf->Rect(10, 10, 190, 277, 'D');
        $pdf->Rect(10, 10, 190, 24, 'F');

        $pdf->SetXY(14, 14);
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 7, $this->toAscii('LEMBAR DISPOSISI SURAT MASUK'), 0, 1);
        $pdf->SetX(14);
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 6, $this->toAscii($lembaga), 0, 1);

        $this->drawInfoRow($pdf, 'Nomor Surat', $suratMasuk->nomor_surat ?? '-');
        $this->drawInfoRow($pdf, 'Pengirim', $suratMasuk->pengirim ?? '-');
        $this->drawInfoRow($pdf, 'Tanggal Surat', $suratMasuk->tanggal_surat_formatted ?? '-');
        $this->drawInfoRow($pdf, 'Tanggal Diterima', $suratMasuk->tanggal_diterima_formatted ?? '-');
        $this->drawMultiRow($pdf, 'Perihal', $suratMasuk->perihal ?? '-');

        $pdf->Ln(2);
        $this->drawSectionTitle($pdf, 'Alur Persetujuan');
        $this->drawInfoRow($pdf, 'Admin Pengirim', $disposisi->dariUser->name ?? '-');
        $this->drawInfoRow($pdf, 'Tujuan Awal', $disposisi->tujuan_role ?: '-');
        $this->drawInfoRow($pdf, 'Status Final', $disposisi->status_label);

        $pdf->Ln(2);
        $this->drawSectionTitle($pdf, 'Catatan');
        $this->drawMultiRow($pdf, 'Catatan Admin', $disposisi->catatan_admin ?: '-');
        $this->drawMultiRow($pdf, 'Catatan Pimpinan 2', $disposisi->catatan_pimpinan_2 ?: '-');
        $this->drawMultiRow($pdf, 'Catatan Pimpinan 1', $disposisi->catatan_pimpinan_1 ?: '-');

        $pdf->Ln(2);
        $this->drawSectionTitle($pdf, 'Persetujuan');

        if ($disposisi->hasPimpinan2Approval()) {
            $approvedAtPimpinan2 = $disposisi->approved_pimpinan_2_at
                ? $disposisi->approved_pimpinan_2_at->copy()->locale('id')->translatedFormat('d F Y H:i')
                : '-';
            $this->drawInfoRow($pdf, 'Disetujui Pimpinan 2', $disposisi->approvedByPimpinan2->name ?? 'Pimpinan 2');
            $this->drawInfoRow($pdf, 'Waktu Persetujuan P2', $approvedAtPimpinan2);
        }

        if ($disposisi->hasPimpinan1Approval()) {
            $approvedAtPimpinan1 = $disposisi->approved_at
                ? $disposisi->approved_at->copy()->locale('id')->translatedFormat('d F Y H:i')
                : '-';
            $this->drawInfoRow($pdf, 'Disetujui Pimpinan 1', $disposisi->approvedBy->name ?? 'Pimpinan 1');
            $this->drawInfoRow($pdf, 'Waktu Persetujuan P1', $approvedAtPimpinan1);
        }

        $approvalBlocks = $this->buildApprovalBlocks($disposisi, $qrPaths);

        $pdf->SetXY(14, 224);
        $pdf->SetFont('Arial', '', 10);
        $pdf->MultiCell(
            110,
            5.5,
            $this->toAscii(
                'Dokumen ini dihasilkan otomatis dari alur persetujuan disposisi. Halaman pertama adalah lembar disposisi, dan halaman setelahnya adalah file surat masuk asli.'
            )
        );

        $this->drawApprovalPanels($pdf, $approvalBlocks);

        $sheetPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi_sheet_' . Str::lower(Str::random(10)) . '.pdf';
        $pdf->Output('F', $sheetPath);

        return $sheetPath;
    }

    private function buildDispositionSheetPdfFromDocxTemplate(
        DisposisiSuratMasuk $disposisi,
        array $qrPaths,
        string $templatePath,
        array &$temporaryPaths
    ): string {
        $temporaryDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi_docx_' . Str::lower(Str::random(10));
        if (! mkdir($temporaryDir, 0755, true) && ! is_dir($temporaryDir)) {
            throw new RuntimeException('Folder sementara template disposisi tidak dapat dibuat.');
        }

        $temporaryPaths[] = $temporaryDir;

        $preparedTemplatePath = $temporaryDir . DIRECTORY_SEPARATOR . 'template_disposisi_working.docx';
        $this->templatePreparer->prepareForTemplateProcessor($templatePath, $preparedTemplatePath);
        $temporaryPaths[] = $preparedTemplatePath;

        $templateProcessor = new TemplateProcessor($preparedTemplatePath);
        $templateProcessor->setMacroChars('{{', '}}');

        $templateVariables = $templateProcessor->getVariables();
        if ($templateVariables === []) {
            throw new RuntimeException('Placeholder template disposisi tidak ditemukan.');
        }

        $this->ensureRequiredQrPlaceholdersExist($templateVariables, $qrPaths);
        $this->fillDocxTemplate($templateProcessor, $templateVariables, $this->buildTemplateReplacementData($disposisi), $qrPaths);

        $generatedDocxPath = $temporaryDir . DIRECTORY_SEPARATOR . 'disposisi_sheet_' . Str::lower(Str::random(10)) . '.docx';
        $templateProcessor->saveAs($generatedDocxPath);
        $temporaryPaths[] = $generatedDocxPath;

        $generatedPdfPath = $this->convertWordToPdfIfNeeded($generatedDocxPath);
        if ($generatedPdfPath !== $generatedDocxPath) {
            $temporaryPaths[] = $generatedPdfPath;
        }

        return $generatedPdfPath;
    }

    private function buildDispositionSheetPdfFromReadOnlyTemplate(
        DisposisiSuratMasuk $disposisi,
        array $qrPaths,
        string $templatePath,
        array &$temporaryPaths
    ): string {
        $backgroundPdfPath = $this->resolveReadOnlyTemplatePdfPath($templatePath, $temporaryPaths);

        $pdf = new Fpdi();
        $pageCount = $pdf->setSourceFile($backgroundPdfPath);

        if ($pageCount < 1) {
            throw new RuntimeException('Halaman template disposisi tidak ditemukan.');
        }

        $templateId = $pdf->importPage(1);
        $size = $pdf->getTemplateSize($templateId);

        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
        $pdf->useTemplate($templateId);

        $this->drawReadOnlyTemplateOverlays($pdf, $disposisi, $qrPaths);

        $sheetPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi_sheet_' . Str::lower(Str::random(10)) . '.pdf';
        $pdf->Output('F', $sheetPath);

        return $sheetPath;
    }

    private function buildTemplateReplacementData(DisposisiSuratMasuk $disposisi): array
    {
        $suratMasuk = $disposisi->suratMasuk;
        $pimpinan1 = $disposisi->approvedBy?->name ?: $this->resolvePimpinan1Name($suratMasuk?->lembaga_id);
        $pimpinan2 = $disposisi->approvedByPimpinan2?->name ?: $this->resolvePimpinan2Name($suratMasuk?->lembaga_id);
        $approvedByLatest = $disposisi->hasPimpinan1Approval() ? $pimpinan1 : $pimpinan2;
        $approvedAtLatest = $disposisi->hasPimpinan1Approval()
            ? $disposisi->approved_at
            : $disposisi->approved_pimpinan_2_at;

        return [
            'lembaga_nama' => $this->valueOrDash($suratMasuk?->lembaga?->nama_lembaga),
            'pengajuan' => $this->valueOrDash($suratMasuk?->pengajuan),
            'laporan' => $this->valueOrDash($suratMasuk?->laporan),
            'jenis_surat' => $this->valueOrDash($suratMasuk?->jenis_surat),
            'surat' => $this->valueOrDash($suratMasuk?->jenis_surat),
            'pengirim' => $this->valueOrDash($suratMasuk?->pengirim),
            'asal' => $this->valueOrDash($suratMasuk?->pengirim),
            'tanggal_surat' => $this->valueOrDash($suratMasuk?->tanggal_surat_formatted),
            'tanggal_diterima' => $this->valueOrDash($suratMasuk?->tanggal_diterima_formatted),
            'tanggal_terima' => $this->valueOrDash($suratMasuk?->tanggal_diterima_formatted),
            'tanggal_administrasi' => $this->valueOrDash($suratMasuk?->tanggal_administrasi_formatted ?: $suratMasuk?->tanggal_surat_formatted),
            'tanggal_pengajuan' => $this->valueOrDash($suratMasuk?->tanggal_administrasi_formatted ?: $suratMasuk?->tanggal_surat_formatted),
            'tanggal_pengajuan_laporan_surat' => $this->valueOrDash($suratMasuk?->tanggal_administrasi_formatted ?: $suratMasuk?->tanggal_surat_formatted),
            'nomor_surat' => $this->valueOrDash($suratMasuk?->nomor_surat),
            'perihal' => $this->valueOrDash($suratMasuk?->perihal),
            'nomor_arsip' => $this->valueOrDash($suratMasuk?->nomor_arsip),
            'admin_pengirim' => $this->valueOrDash($disposisi->dariUser?->name),
            'tujuan_awal' => $this->valueOrDash($disposisi->tujuan_role),
            'status_final' => $this->valueOrDash($disposisi->status_label),
            'catatan' => $this->valueOrDash($disposisi->catatan_pimpinan_1 ?: $disposisi->catatan ?: $disposisi->catatan_pimpinan_2),
            'catatan_admin' => $this->valueOrDash($disposisi->catatan_admin),
            'catatan_pimpinan_2' => $this->valueOrDash($disposisi->catatan_pimpinan_2),
            'catatan_pimpinan_1' => $this->valueOrDash($disposisi->catatan_pimpinan_1),
            'pimpinan_2_nama' => $this->valueOrDash($pimpinan2),
            'manajemen_sdm' => $this->valueOrDash($pimpinan2),
            'pimpinan_1_nama' => $this->valueOrDash($pimpinan1),
            'direktur' => $this->valueOrDash($pimpinan1),
            'disetujui_oleh' => $this->valueOrDash($approvedByLatest),
            'waktu_persetujuan' => $this->valueOrDash(
                $approvedAtLatest
                    ? $approvedAtLatest->copy()->locale('id')->translatedFormat('d F Y H:i')
                    : null
            ),
            'waktu_persetujuan_pimpinan_2' => $this->valueOrDash(
                $disposisi->approved_pimpinan_2_at
                    ? $disposisi->approved_pimpinan_2_at->copy()->locale('id')->translatedFormat('d F Y H:i')
                    : null
            ),
            'waktu_persetujuan_pimpinan_1' => $this->valueOrDash(
                $disposisi->approved_at
                    ? $disposisi->approved_at->copy()->locale('id')->translatedFormat('d F Y H:i')
                    : null
            ),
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

            throw new RuntimeException('Placeholder QR pada template disposisi tidak ditemukan.');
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

    private function drawReadOnlyTemplateOverlays(Fpdi $pdf, DisposisiSuratMasuk $disposisi, array $qrPaths): void
    {
        $data = $this->buildTemplateReplacementData($disposisi);

        $tableFields = [
            ['key' => 'pengajuan', 'x' => 102.0, 'y' => 62.0, 'w' => 86.0, 'h' => 5.6],
            ['key' => 'laporan', 'x' => 102.0, 'y' => 69.4, 'w' => 86.0, 'h' => 5.6],
            ['key' => 'jenis_surat', 'x' => 102.0, 'y' => 76.8, 'w' => 86.0, 'h' => 5.6],
            ['key' => 'pengirim', 'x' => 102.0, 'y' => 90.1, 'w' => 86.0, 'h' => 5.6],
            ['key' => 'tanggal_terima', 'x' => 102.0, 'y' => 97.4, 'w' => 86.0, 'h' => 5.6],
            ['key' => 'tanggal_pengajuan', 'x' => 102.0, 'y' => 104.8, 'w' => 86.0, 'h' => 5.6],
            ['key' => 'nomor_surat', 'x' => 102.0, 'y' => 112.3, 'w' => 86.0, 'h' => 5.6],
            ['key' => 'perihal', 'x' => 102.0, 'y' => 119.7, 'w' => 86.0, 'h' => 5.6],
            ['key' => 'nomor_arsip', 'x' => 102.0, 'y' => 127.1, 'w' => 86.0, 'h' => 5.6],
        ];

        foreach ($tableFields as $field) {
            $this->drawOverlayCell(
                $pdf,
                $field['x'],
                $field['y'],
                $field['w'],
                $field['h'],
                $data[$field['key']] ?? '-'
            );
        }

        $catatanPimpinan2 = trim((string) ($disposisi->catatan_pimpinan_2 ?? ''));
        $catatanPimpinan1 = trim((string) ($disposisi->catatan_pimpinan_1 ?? ''));

        $this->drawReadOnlyApprovalTextBlock(
            $pdf,
            27.0,
            157.0,
            86.0,
            31.0,
            'Manajemen dan SDM :',
            $catatanPimpinan2
        );

        $this->drawReadOnlyApprovalTextBlock(
            $pdf,
            27.0,
            223.0,
            86.0,
            31.0,
            'Catatan Direktur:',
            $catatanPimpinan1
        );

        $this->drawReadOnlyApprovalSignatureBlock(
            $pdf,
            132.0,
            160.0,
            54.0,
            48.0,
            trim((string) ($disposisi->approvedByPimpinan2?->name ?: $this->resolvePimpinan2Name($disposisi->suratMasuk?->lembaga_id))),
            $qrPaths['pimpinan_2'] ?? null,
            145.0,
            167.0,
            28.0,
            198.8
        );

        $this->drawReadOnlyApprovalSignatureBlock(
            $pdf,
            126.0,
            226.0,
            60.0,
            46.0,
            trim((string) ($disposisi->approvedBy?->name ?: $this->resolvePimpinan1Name($disposisi->suratMasuk?->lembaga_id))),
            $qrPaths['pimpinan_1'] ?? null,
            145.0,
            227.0,
            28.0,
            258.0
        );
    }

    private function drawReadOnlyApprovalTextBlock(
        Fpdi $pdf,
        float $x,
        float $y,
        float $width,
        float $height,
        string $label,
        string $value
    ): void {
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect($x - 1.0, $y - 1.0, $width + 2.0, $height + 2.0, 'F');

        $pdf->SetXY($x, $y);
        $pdf->SetFont('Arial', '', 10.5);
        $pdf->Cell($width, 5.0, $this->toAscii($label), 0, 1, 'L');

        $value = trim($value);
        if ($value === '') {
            return;
        }

        $pdf->SetX($x);
        $pdf->MultiCell($width, 4.8, $this->toAscii($value));
    }

    private function drawReadOnlyApprovalSignatureBlock(
        Fpdi $pdf,
        float $x,
        float $y,
        float $width,
        float $height,
        string $name,
        ?string $qrPath,
        float $qrX,
        float $qrY,
        float $qrSize,
        float $nameY
    ): void {
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect($x - 1.0, $y - 1.0, $width + 2.0, $height + 2.0, 'F');

        if ($qrPath && file_exists($qrPath)) {
            $pdf->Image($qrPath, $qrX, $qrY, $qrSize, $qrSize, 'PNG');
        }

        if (trim($name) === '') {
            return;
        }

        $pdf->SetXY($x, $nameY);
        $pdf->SetFont('Times', '', 11);
        $pdf->MultiCell($width, 4.8, $this->toAscii($name), 0, 'C');
    }

    private function drawOverlayCell(Fpdi $pdf, float $x, float $y, float $width, float $height, string $value): void
    {
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect($x - 0.8, $y - 0.3, $width + 1.2, $height + 0.6, 'F');

        $this->drawFittedText($pdf, $x, $y, $width, $height, $value !== '' ? $value : '-', 'Arial', '', 11, 8.5);
    }

    private function drawFittedText(
        Fpdi $pdf,
        float $x,
        float $y,
        float $width,
        float $height,
        string $value,
        string $font,
        string $style,
        float $maxSize,
        float $minSize
    ): void {
        $text = $this->toAscii($value);
        $size = $maxSize;

        while ($size > $minSize) {
            $pdf->SetFont($font, $style, $size);
            if ($pdf->GetStringWidth($text) <= $width) {
                break;
            }

            $size -= 0.5;
        }

        if ($pdf->GetStringWidth($text) > $width) {
            $ellipsis = '...';
            while ($text !== '' && $pdf->GetStringWidth($text . $ellipsis) > $width) {
                $text = mb_substr($text, 0, mb_strlen($text) - 1);
            }

            $text = rtrim($text) . $ellipsis;
        }

        $pdf->SetXY($x, $y);
        $pdf->Cell($width, $height, $text, 0, 0, 'L');
    }

    private function drawSectionTitle(\FPDF $pdf, string $title): void
    {
        $pdf->SetFillColor(232, 238, 245);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(190, 8, $this->toAscii($title), 0, 1, 'L', true);
    }

    private function drawInfoRow(\FPDF $pdf, string $label, string $value): void
    {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetX(14);
        $pdf->Cell(42, 7, $this->toAscii($label), 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(4, 7, ':', 0, 0);
        $pdf->Cell(138, 7, $this->toAscii($value), 0, 1);
    }

    private function drawMultiRow(\FPDF $pdf, string $label, string $value): void
    {
        $startY = $pdf->GetY();

        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetXY(14, $startY);
        $pdf->Cell(42, 7, $this->toAscii($label), 0, 0);

        $pdf->SetFont('Arial', '', 10);
        $pdf->SetXY(56, $startY);
        $pdf->Cell(4, 7, ':', 0, 0);
        $pdf->SetXY(60, $startY);
        $pdf->MultiCell(126, 6, $this->toAscii($value));

        $pdf->Ln(1);
    }

    private function buildApprovalBlocks(DisposisiSuratMasuk $disposisi, array $qrPaths): array
    {
        $blocks = [];

        if (($qrPaths['pimpinan_2'] ?? null) && $disposisi->hasPimpinan2Approval()) {
            $blocks[] = [
                'title' => 'QR Pimpinan 2',
                'label' => 'Pimpinan 2',
                'approved_by' => $disposisi->approvedByPimpinan2->name ?? 'Pimpinan 2',
                'approved_at' => $disposisi->approved_pimpinan_2_at?->format('d-m-Y H:i') ?? '-',
                'path' => $qrPaths['pimpinan_2'],
            ];
        }

        if (($qrPaths['pimpinan_1'] ?? null) && $disposisi->hasPimpinan1Approval()) {
            $blocks[] = [
                'title' => 'QR Pimpinan 1',
                'label' => 'Pimpinan 1',
                'approved_by' => $disposisi->approvedBy->name ?? 'Pimpinan 1',
                'approved_at' => $disposisi->approved_at?->format('d-m-Y H:i') ?? '-',
                'path' => $qrPaths['pimpinan_1'],
            ];
        }

        return $blocks;
    }

    private function drawApprovalPanels(\FPDF $pdf, array $approvalBlocks): void
    {
        if ($approvalBlocks === []) {
            return;
        }

        $panelWidth = 58;
        $panelHeight = count($approvalBlocks) > 1 ? 30 : 42;
        $x = 132;
        $y = count($approvalBlocks) > 1 ? 206 : 220;

        foreach ($approvalBlocks as $index => $block) {
            $panelY = $y + ($index * ($panelHeight + 5));

            $pdf->SetDrawColor(170, 178, 191);
            $pdf->SetFillColor(250, 252, 255);
            $pdf->Rect($x, $panelY, $panelWidth, $panelHeight, 'DF');

            $pdf->SetXY($x + 3, $panelY + 3);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell($panelWidth - 6, 4, $this->toAscii($block['title']), 0, 1, 'C');

            $pdf->Image($block['path'], $x + 3, $panelY + 8, 18, 18, 'PNG');

            $pdf->SetFont('Arial', '', 6.5);
            $pdf->SetXY($x + 24, $panelY + 8);
            $pdf->MultiCell($panelWidth - 27, 3.4, $this->toAscii('Disetujui: ' . $block['approved_by']));
            $pdf->SetX($x + 24);
            $pdf->MultiCell($panelWidth - 27, 3.4, $this->toAscii('Waktu: ' . $block['approved_at']));
            $pdf->SetX($x + 24);
            $pdf->MultiCell($panelWidth - 27, 3.4, $this->toAscii('Verifikasi ' . $block['label']));
        }
    }

    private function resolveApprovalVerificationUrls(DisposisiSuratMasuk $disposisi): array
    {
        return [
            'pimpinan_2' => $disposisi->pimpinan_2_approval_verification_url,
            'pimpinan_1' => $disposisi->pimpinan_1_approval_verification_url,
        ];
    }

    private function mergePdfFiles(array $sourceFiles, string $targetPath): void
    {
        $pdf = new Fpdi();
        $temporaryNormalizedFiles = [];

        try {
            foreach ($sourceFiles as $sourceFile) {
                try {
                    $pageCount = $pdf->setSourceFile($sourceFile);
                } catch (Throwable $exception) {
                    $normalizedPdf = $this->normalizePdfForFpdi($sourceFile);
                    $temporaryNormalizedFiles[] = $normalizedPdf;

                    Log::warning('PDF sumber disposisi dinormalisasi agar kompatibel dengan FPDI.', [
                        'source_file' => $sourceFile,
                        'message' => $exception->getMessage(),
                    ]);

                    $pageCount = $pdf->setSourceFile($normalizedPdf);
                }

                for ($page = 1; $page <= $pageCount; $page++) {
                    $templateId = $pdf->importPage($page);
                    $size = $pdf->getTemplateSize($templateId);

                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($templateId);
                }
            }

            $pdf->Output('F', $targetPath);
        } finally {
            foreach ($temporaryNormalizedFiles as $temporaryNormalizedFile) {
                if (file_exists($temporaryNormalizedFile)) {
                    @unlink($temporaryNormalizedFile);
                }
            }
        }
    }

    private function createTemporaryQrPng(string $url): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'qr_sm_');

        if ($tmpPath === false) {
            throw new RuntimeException('File sementara QR disposisi tidak dapat dibuat.');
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
            throw new RuntimeException('Canvas QR PNG disposisi tidak dapat dibuat.');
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
            throw new RuntimeException('QR PNG disposisi tidak dapat disimpan ke file sementara.');
        }

        return $tmpPath;
    }

    private function buildOutputName(DisposisiSuratMasuk $disposisi): string
    {
        $base = $disposisi->suratMasuk?->nomor_surat ?: ('surat-masuk-' . $disposisi->surat_masuk_id);

        return time() . '_disposisi_final_' . Str::slug($base) . '.pdf';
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
            'Template disposisi gagal dikonversi ke PDF.'
        );

        if (file_exists($filePath)) {
            unlink($filePath);
        }

        return $pdfPath;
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

    private function normalizePdfForFpdi(string $sourcePath): string
    {
        if (strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION)) !== 'pdf') {
            throw new RuntimeException('Hanya file PDF yang dapat dinormalisasi untuk FPDI.');
        }

        $ghostscriptBinary = $this->resolveGhostscriptBinary();
        $normalizedPdfPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fpdi_normalized_' . Str::lower(Str::random(10)) . '.pdf';

        $command = escapeshellarg($ghostscriptBinary)
            . ' -dSAFER -dNOPAUSE -dBATCH -sDEVICE=pdfwrite -dCompatibilityLevel=1.4'
            . ' -sOutputFile=' . escapeshellarg($normalizedPdfPath)
            . ' ' . escapeshellarg($sourcePath)
            . ' 2>&1';

        exec($command, $output, $returnCode);

        if ($returnCode !== 0 || ! file_exists($normalizedPdfPath)) {
            $detail = trim(implode(PHP_EOL, $output));
            throw new RuntimeException($detail !== ''
                ? 'PDF sumber gagal dinormalisasi untuk proses merge. Detail: ' . $detail
                : 'PDF sumber gagal dinormalisasi untuk proses merge.');
        }

        return $normalizedPdfPath;
    }

    private function resolveGhostscriptBinary(): string
    {
        foreach (self::GHOSTSCRIPT_BINARIES as $binary) {
            if (file_exists($binary)) {
                return $binary;
            }
        }

        $candidates = array_merge(
            glob('C:\Program Files\gs\*\bin\gswin64c.exe') ?: [],
            glob('C:\Program Files\gs\*\bin\gswin32c.exe') ?: [],
            glob('C:\Program Files (x86)\gs\*\bin\gswin64c.exe') ?: [],
            glob('C:\Program Files (x86)\gs\*\bin\gswin32c.exe') ?: [],
        );

        if ($candidates !== []) {
            rsort($candidates);

            return $candidates[0];
        }

        throw new RuntimeException('Ghostscript tidak ditemukan untuk normalisasi PDF.');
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

    private function resolveReadOnlyTemplatePath(): ?string
    {
        foreach (self::READ_ONLY_TEMPLATE_FILES as $templateFile) {
            $resolvedPath = storage_path($templateFile);

            if (file_exists($resolvedPath)) {
                return $resolvedPath;
            }
        }

        return null;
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

    private function resolveReadOnlyTemplatePdfPath(string $templatePath, array &$temporaryPaths): string
    {
        $extension = strtolower(pathinfo($templatePath, PATHINFO_EXTENSION));

        if ($extension === 'pdf') {
            return $templatePath;
        }

        if (! in_array($extension, ['doc', 'docx'], true)) {
            throw new RuntimeException('Format template read-only disposisi tidak didukung.');
        }

        $temporaryDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi_template_source_' . Str::lower(Str::random(10));
        if (! mkdir($temporaryDir, 0755, true) && ! is_dir($temporaryDir)) {
            throw new RuntimeException('Folder sementara template disposisi read-only tidak dapat dibuat.');
        }

        $temporaryPaths[] = $temporaryDir;
        $pdfPath = $temporaryDir . DIRECTORY_SEPARATOR . pathinfo($templatePath, PATHINFO_FILENAME) . '.pdf';

        $this->convertWithLibreOffice(
            $templatePath,
            $temporaryDir,
            $pdfPath,
            'Template disposisi read-only gagal dikonversi ke PDF.'
        );

        return $pdfPath;
    }

    private function resolveTemplateQrPlaceholders(string $templatePath): array
    {
        return [
            'pimpinan_1' => $this->firstMatchingTemplatePlaceholder($templatePath, self::TEMPLATE_QR_PIMPINAN_1_KEYS),
            'pimpinan_2' => $this->firstMatchingTemplatePlaceholder($templatePath, self::TEMPLATE_QR_PIMPINAN_2_KEYS),
        ];
    }

    private function firstMatchingTemplatePlaceholder(string $templatePath, array $placeholderKeys): ?string
    {
        foreach ($placeholderKeys as $placeholderKey) {
            if (SuratTemplateRenderer::hasPlaceholder($templatePath, 'docx', $placeholderKey)) {
                return $placeholderKey;
            }
        }

        return null;
    }

    private function resolvePimpinan1Name(?int $lembagaId): ?string
    {
        if (! $lembagaId) {
            return null;
        }

        return User::query()
            ->where('lembaga_id', $lembagaId)
            ->get()
            ->first(fn (User $user) => $user->isPimpinan1() || $user->roleMatches(User::ROLE_KEPALA_SEKOLAH, 'kepala_sekolah'))
            ?->name;
    }

    private function resolvePimpinan2Name(?int $lembagaId): ?string
    {
        if (! $lembagaId) {
            return null;
        }

        return User::query()
            ->where('lembaga_id', $lembagaId)
            ->get()
            ->first(fn (User $user) => $user->isPimpinan2())
            ?->name;
    }

    private function valueOrDash(?string $value): string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : '-';
    }

    private function toAscii(string $value): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $value);

        if ($converted !== false) {
            return $converted;
        }

        return preg_replace('/[^\x20-\x7E]/', '', $value) ?: '-';
    }
}
