<?php

namespace App\Support;

use App\Models\SuratKeluarTemplate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use ZipArchive;

class SuratTemplatePreviewAssetService
{
    public function getPreviewAsset(SuratKeluarTemplate $template): ?array
    {
        $templatePath = public_path('surat_templates/' . $template->file_template);
        if (! file_exists($templatePath)) {
            return null;
        }

        $previewDir = public_path('template_previews');
        if (! is_dir($previewDir) && ! mkdir($previewDir, 0755, true) && ! is_dir($previewDir)) {
            return null;
        }

        $version = optional($template->updated_at)->timestamp ?: filemtime($templatePath) ?: time();
        $baseName = 'template_' . $template->id . '_' . $version;
        $sampleData = $this->buildSampleData($template);
        $extension = strtolower($template->file_extension);

        return match ($extension) {
            'html', 'txt' => $this->buildHtmlPreviewAsset($templatePath, $template, $previewDir, $baseName, $sampleData),
            'docx' => $this->buildDocxPreviewAsset($templatePath, $template, $previewDir, $baseName, $sampleData),
            default => null,
        };
    }

    private function buildHtmlPreviewAsset(string $templatePath, SuratKeluarTemplate $template, string $previewDir, string $baseName, array $sampleData): ?array
    {
        $targetFile = $previewDir . DIRECTORY_SEPARATOR . $baseName . '.html';

        if (! file_exists($targetFile)) {
            $content = file_get_contents($templatePath);
            if ($content === false) {
                return null;
            }

            $content = preg_replace(
                '/\{\{\s*ttd_qr(?:\|[a-zA-Z]+)?(?:\|[^}]+)?\s*\}\}/',
                '<div style="width:110px;height:110px;border:2px dashed #0d6efd;color:#0d6efd;display:flex;align-items:center;justify-content:center;font:700 12px Arial,sans-serif;margin-left:auto;">AREA QR</div>',
                $content
            ) ?? $content;

            foreach ($sampleData as $key => $value) {
                $replacement = nl2br(e((string) $value));
                $content = preg_replace(
                    '/\{\{\s*' . preg_quote($key, '/') . '(?:\|[a-zA-Z]+)?(?:\|[^}]+)?\s*\}\}/',
                    $replacement,
                    $content
                ) ?? $content;
            }

            file_put_contents($targetFile, $content);
        }

        return [
            'type' => 'html',
            'url' => '/template_previews/' . basename($targetFile),
            'page_count' => 1,
        ];
    }

    private function buildDocxPreviewAsset(string $templatePath, SuratKeluarTemplate $template, string $previewDir, string $baseName, array $sampleData): ?array
    {
        $pdfPath = $previewDir . DIRECTORY_SEPARATOR . $baseName . '.pdf';
        if (file_exists($pdfPath)) {
            return [
                'type' => 'pdf',
                'url' => '/template_previews/' . basename($pdfPath),
                'page_count' => $this->countPdfPages($pdfPath),
            ];
        }

        $docxPath = $previewDir . DIRECTORY_SEPARATOR . $baseName . '.docx';
        if (! file_exists($docxPath)) {
            copy($templatePath, $docxPath);

            $zip = new ZipArchive();
            if ($zip->open($docxPath) !== true) {
                return null;
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);

                if (! Str::startsWith($entryName, 'word/') || ! Str::endsWith($entryName, '.xml')) {
                    continue;
                }

                $xml = $zip->getFromName($entryName);
                if ($xml === false) {
                    continue;
                }

                $xml = $this->normalizeDocxPlaceholderMarkup($xml);
                $xml = preg_replace(
                    '/\{\{\s*ttd_qr(?:\|[a-zA-Z]+)?(?:\|[^}]+)?\s*\}\}/',
                    'AREA QR',
                    $xml
                ) ?? $xml;

                foreach ($sampleData as $key => $value) {
                    $safeValue = htmlspecialchars(str_replace(["\r\n", "\r", "\n"], ' ', (string) $value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml = preg_replace(
                        '/\{\{\s*' . preg_quote($key, '/') . '(?:\|[a-zA-Z]+)?(?:\|[^}]+)?\s*\}\}/',
                        $safeValue,
                        $xml
                    ) ?? $xml;
                }

                $zip->addFromString($entryName, $xml);
            }

            $zip->close();
        }

        $this->convertDocxToPdf($docxPath, $previewDir);

        if (! file_exists($pdfPath)) {
            return null;
        }

        return [
            'type' => 'pdf',
            'url' => '/template_previews/' . basename($pdfPath),
            'page_count' => $this->countPdfPages($pdfPath),
        ];
    }

    private function buildSampleData(SuratKeluarTemplate $template): array
    {
        $sampleData = [
            'nomor_surat' => '002/04/IV/2026',
            'tujuan' => 'Yth Penerima Surat',
            'tanggal_surat' => Carbon::create(2026, 4, 30)->locale('id')->translatedFormat('d F Y'),
            'perihal' => 'Undangan',
        ];

        foreach ($template->fields_schema ?? [] as $field) {
            $key = $field['key'] ?? null;
            if (! $key) {
                continue;
            }

            $label = $field['label'] ?? Str::headline(str_replace('_', ' ', $key));
            $type = $field['type'] ?? 'text';

            $sampleData[$key] = match ($type) {
                'date' => Carbon::create(2026, 4, 30)->locale('id')->translatedFormat('d F Y'),
                'number' => '1',
                'textarea' => 'Contoh ' . strtolower($label) . ' untuk preview template.',
                default => 'Contoh ' . $label,
            };
        }

        return $sampleData;
    }

    private function convertDocxToPdf(string $docxPath, string $outputDir): void
    {
        $soffice = '"C:\Program Files\LibreOffice\program\soffice.exe"';
        $command = $soffice
            . ' --headless --convert-to pdf'
            . ' --outdir ' . escapeshellarg($outputDir)
            . ' ' . escapeshellarg($docxPath);

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('Preview PDF template tidak dapat dibuat.');
        }
    }

    private function normalizeDocxPlaceholderMarkup(string $xml): string
    {
        $normalized = preg_replace_callback('/\{\{.*?\}\}/s', function (array $matches): string {
            return preg_replace('/<[^>]+>/', '', $matches[0]) ?? $matches[0];
        }, $xml);

        return $normalized ?? $xml;
    }

    private function countPdfPages(string $pdfPath): int
    {
        try {
            $pdf = new Fpdi();
            return $pdf->setSourceFile($pdfPath);
        } catch (\Throwable) {
            return 1;
        }
    }
}
