<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class SuratTemplateRenderer
{
    public const RESERVED_PLACEHOLDERS = [
        'ttd_qr',
        'ttd_qr_pimpinan_1',
        'ttd_qr_pimpinan_2',
        'qr_pimpinan1',
        'qr_pimpinan2',
    ];

    public static function parseUploadedTemplate(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        $content = match ($extension) {
            'html', 'txt' => file_get_contents($file->getRealPath()),
            'docx' => self::extractDocxXml($file->getRealPath()),
            default => throw new RuntimeException('Format template tidak didukung.'),
        };

        return self::buildSchema((string) $content);
    }

    public static function renderTemplate(string $templatePath, string $extension, array $data, string $outputName): string
    {
        return match ($extension) {
            'html', 'txt' => self::renderTextTemplate($templatePath, $extension, $data, $outputName),
            'docx' => self::renderDocxTemplate($templatePath, $data, $outputName),
            default => throw new RuntimeException('Format template tidak didukung untuk generate surat.'),
        };
    }

    public static function hasPlaceholder(string $templatePath, string $extension, string $key): bool
    {
        $content = match (strtolower($extension)) {
            'html', 'txt' => file_get_contents($templatePath),
            'docx' => self::extractDocxXml($templatePath),
            default => null,
        };

        if (! is_string($content) || $content === '') {
            return false;
        }

        return preg_match(self::placeholderPattern($key), $content) === 1;
    }

    public static function renderDocxTemplateWithImage(
        string $templatePath,
        array $data,
        string $outputName,
        string $placeholderKey,
        string $imagePath,
        float $imageWidthMm = 28.0,
        ?float $imageHeightMm = null,
        ?string $outputDir = null
    ): ?string {
        return self::renderDocxTemplateWithImages(
            $templatePath,
            $data,
            $outputName,
            [
                $placeholderKey => [
                    'path' => $imagePath,
                    'width_mm' => $imageWidthMm,
                    'height_mm' => $imageHeightMm ?? $imageWidthMm,
                    'name' => Str::headline(str_replace('_', ' ', $placeholderKey)),
                ],
            ],
            $outputDir
        );
    }

    public static function renderDocxTemplateWithImages(
        string $templatePath,
        array $data,
        string $outputName,
        array $imagePlaceholders,
        ?string $outputDir = null
    ): ?string {
        $outputDir = self::ensureOutputDirectory($outputDir);
        $generatedDocx = $outputDir . DIRECTORY_SEPARATOR . $outputName . '.docx';
        copy($templatePath, $generatedDocx);

        $zip = new ZipArchive();
        if ($zip->open($generatedDocx) !== true) {
            throw new RuntimeException('Template DOCX tidak dapat diproses untuk tanda tangan digital.');
        }

        $preparedImages = [];

        foreach ($imagePlaceholders as $placeholderKey => $config) {
            $imagePath = $config['path'] ?? null;

            if (! is_string($imagePath) || $imagePath === '' || ! file_exists($imagePath)) {
                $zip->close();
                throw new RuntimeException('File gambar untuk placeholder DOCX tidak ditemukan.');
            }

            $imageName = 'qr_signature_' . Str::lower(Str::random(12)) . '.' . pathinfo($imagePath, PATHINFO_EXTENSION);
            $zip->addFile($imagePath, 'word/media/' . $imageName);
            self::ensureDocxImageContentType($zip, pathinfo($imageName, PATHINFO_EXTENSION));

            $preparedImages[(string) $placeholderKey] = [
                'image_name' => $imageName,
                'width_mm' => (float) ($config['width_mm'] ?? 28.0),
                'height_mm' => (float) ($config['height_mm'] ?? ($config['width_mm'] ?? 28.0)),
                'name' => (string) ($config['name'] ?? Str::headline(str_replace('_', ' ', (string) $placeholderKey))),
            ];
        }

        $updated = false;
        $docPrId = 7000;
        $targetEntries = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);

            if (! Str::startsWith($entryName, 'word/') || ! Str::endsWith($entryName, '.xml')) {
                continue;
            }

            if (Str::contains($entryName, '/_rels/')) {
                continue;
            }

            $targetEntries[] = $entryName;
        }

        foreach ($targetEntries as $entryName) {
            $xml = $zip->getFromName($entryName);
            if ($xml === false) {
                continue;
            }

            $xml = self::normalizeDocxPlaceholderMarkup($xml);
            $xml = self::replaceDocxDataPlaceholders($xml, $data, array_keys($preparedImages));

            foreach ($preparedImages as $placeholderKey => $config) {
                [$xml, $entryUpdated, $docPrId] = self::injectDocxImageAtPlaceholder(
                    $zip,
                    $entryName,
                    $xml,
                    $placeholderKey,
                    $config['image_name'],
                    $config['width_mm'],
                    $config['height_mm'],
                    $docPrId,
                    $config['name']
                );

                $updated = $updated || $entryUpdated;
            }

            foreach (array_diff(self::RESERVED_PLACEHOLDERS, array_keys($preparedImages)) as $placeholderKey) {
                $xml = preg_replace(self::placeholderPattern($placeholderKey), '', $xml) ?? $xml;
            }

            $zip->addFromString($entryName, $xml);
        }

        $zip->close();

        if (! $updated) {
            if (file_exists($generatedDocx)) {
                unlink($generatedDocx);
            }

            return null;
        }

        return basename($generatedDocx);
    }

    public static function buildSchema(string $content): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*(?:\|\s*([a-zA-Z]+)\s*)?(?:\|\s*([^}]+?)\s*)?\}\}/', $content, $matches, PREG_SET_ORDER);

        $fields = [];

        foreach ($matches as $match) {
            $key = $match[1];

            if (self::isReservedPlaceholder($key)) {
                continue;
            }

            if (isset($fields[$key])) {
                continue;
            }

            $type = strtolower($match[2] ?? 'text');
            $label = trim($match[3] ?? Str::headline(str_replace('_', ' ', $key)));

            if (! in_array($type, ['text', 'textarea', 'date', 'number'], true)) {
                $type = 'text';
            }

            $fields[$key] = [
                'key' => $key,
                'label' => $label,
                'type' => $type,
                'placeholder' => self::placeholderTag($key, $match[2] ?? null, $match[3] ?? null),
            ];
        }

        return array_values($fields);
    }

    private static function renderTextTemplate(string $templatePath, string $extension, array $data, string $outputName): string
    {
        $templateContent = file_get_contents($templatePath);

        foreach (self::RESERVED_PLACEHOLDERS as $placeholderKey) {
            $replacement = $placeholderKey === 'ttd_qr'
                ? '<!--TTD_QR-->'
                : '';

            $templateContent = preg_replace(
                self::placeholderPattern($placeholderKey),
                $replacement,
                $templateContent
            ) ?? $templateContent;
        }

        foreach ($data as $key => $value) {
            $escapedValue = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            $escapedValue = nl2br($escapedValue);
            $templateContent = preg_replace(
                '/\{\{\s*' . preg_quote($key, '/') . '\s*(?:\|\s*[a-zA-Z]+\s*)?(?:\|\s*[^}]+?\s*)?\}\}/',
                $escapedValue,
                $templateContent
            );
        }

        $outputDir = self::ensureOutputDirectory();

        $finalExtension = $extension === 'txt' ? 'html' : $extension;
        $targetFile = $outputDir . DIRECTORY_SEPARATOR . $outputName . '.' . $finalExtension;
        file_put_contents($targetFile, $templateContent);

        return basename($targetFile);
    }

    private static function renderDocxTemplate(string $templatePath, array $data, string $outputName): string
    {
        $outputDir = self::ensureOutputDirectory();

        $generatedDocx = $outputDir . DIRECTORY_SEPARATOR . $outputName . '.docx';
        copy($templatePath, $generatedDocx);

        $zip = new ZipArchive();
        if ($zip->open($generatedDocx) !== true) {
            throw new RuntimeException('Template DOCX tidak dapat diproses.');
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

            // Word often splits placeholders across multiple XML nodes.
            $xml = self::normalizeDocxPlaceholderMarkup($xml);
            $xml = self::replaceDocxDataPlaceholders($xml, $data);

            foreach (self::RESERVED_PLACEHOLDERS as $placeholderKey) {
                $xml = preg_replace(self::placeholderPattern($placeholderKey), '', $xml) ?? $xml;
            }

            $zip->addFromString($entryName, $xml);
        }

        $zip->close();

        return basename($generatedDocx);
    }

    private static function ensureOutputDirectory(?string $outputDir = null): string
    {
        $outputDir = $outputDir ?: public_path('uploadsk');

        if (! file_exists($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        return $outputDir;
    }

    private static function extractDocxXml(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File DOCX template tidak dapat dibaca.');
        }

        $xmlContent = '';

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if (! Str::startsWith($entryName, 'word/') || ! Str::endsWith($entryName, '.xml')) {
                continue;
            }

            $content = $zip->getFromName($entryName);
            if ($content !== false) {
                $xmlContent .= ' ' . self::normalizeDocxPlaceholderMarkup($content);
            }
        }

        $zip->close();

        return $xmlContent;
    }

    private static function normalizeDocxPlaceholderMarkup(string $xml): string
    {
        $normalized = preg_replace_callback('/\{\{.*?\}\}/s', function (array $matches): string {
            return preg_replace('/<[^>]+>/', '', $matches[0]) ?? $matches[0];
        }, $xml);

        return $normalized ?? $xml;
    }

    private static function placeholderTag(string $key, ?string $type = null, ?string $label = null): string
    {
        $typeSegment = $type ? '|' . trim($type) : '';
        $labelSegment = $label ? '|' . trim($label) : '';

        return '{{' . $key . $typeSegment . $labelSegment . '}}';
    }

    private static function replaceDocxDataPlaceholders(string $xml, array $data, array $excludedKeys = []): string
    {
        foreach ($data as $key => $value) {
            if (in_array(strtolower(trim((string) $key)), array_map(static fn ($item) => strtolower(trim((string) $item)), $excludedKeys), true)) {
                continue;
            }

            $safeValue = htmlspecialchars(str_replace(["\r\n", "\r", "\n"], ' ', (string) $value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml = preg_replace(
                self::placeholderPattern((string) $key),
                $safeValue,
                $xml
            ) ?? $xml;
        }

        return $xml;
    }

    private static function injectDocxImageAtPlaceholder(
        ZipArchive $zip,
        string $entryName,
        string $xml,
        string $placeholderKey,
        string $imageName,
        float $imageWidthMm,
        float $imageHeightMm,
        int $docPrStartId,
        string $imageLabel = 'QR Signature'
    ): array {
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->preserveWhiteSpace = true;
        $document->formatOutput = false;

        libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml);
        libxml_clear_errors();

        if (! $loaded) {
            return [$xml, false, $docPrStartId];
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $textNodes = $xpath->query('//w:t');
        if ($textNodes === false) {
            return [$xml, false, $docPrStartId];
        }

        $placeholderPattern = self::placeholderPattern($placeholderKey);
        $targetTextNodes = [];

        foreach ($textNodes as $textNode) {
            if (! $textNode instanceof DOMElement) {
                continue;
            }

            if (preg_match($placeholderPattern, trim($textNode->textContent)) !== 1) {
                continue;
            }

            $targetTextNodes[] = $textNode;
        }

        if ($targetTextNodes === []) {
            return [$xml, false, $docPrStartId];
        }

        $relationshipId = self::ensureDocxImageRelationship($zip, $entryName, $imageName);
        $widthEmu = self::millimetersToEmu($imageWidthMm);
        $heightEmu = self::millimetersToEmu($imageHeightMm);

        foreach ($targetTextNodes as $textNode) {
            $fragment = $document->createDocumentFragment();
            $fragment->appendXML(self::buildDocxDrawingXml(
                $relationshipId,
                $widthEmu,
                $heightEmu,
                $docPrStartId,
                $imageLabel
            ));

            $textNode->parentNode?->replaceChild($fragment, $textNode);
            $docPrStartId++;
        }

        return [$document->saveXML(), true, $docPrStartId];
    }

    private static function ensureDocxImageRelationship(ZipArchive $zip, string $entryName, string $imageName): string
    {
        $relsPath = self::docxRelationshipPath($entryName);
        $relsXml = $zip->getFromName($relsPath);

        if ($relsXml === false) {
            $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->preserveWhiteSpace = true;
        $document->formatOutput = false;

        libxml_use_internal_errors(true);
        $loaded = $document->loadXML($relsXml);
        libxml_clear_errors();

        if (! $loaded) {
            throw new RuntimeException('Relasi gambar DOCX tidak dapat dibuat.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('rel', 'http://schemas.openxmlformats.org/package/2006/relationships');

        $target = 'media/' . $imageName;
        $existingRelation = $xpath->query('//rel:Relationship[@Target="' . $target . '"]')->item(0);
        if ($existingRelation instanceof DOMElement) {
            return $existingRelation->getAttribute('Id');
        }

        $maxNumericId = 0;
        foreach ($xpath->query('//rel:Relationship') as $relationshipNode) {
            if (! $relationshipNode instanceof DOMElement) {
                continue;
            }

            if (preg_match('/rId(\d+)/i', $relationshipNode->getAttribute('Id'), $matches) === 1) {
                $maxNumericId = max($maxNumericId, (int) $matches[1]);
            }
        }

        $relationshipId = 'rId' . ($maxNumericId + 1);
        $root = $document->documentElement;
        if (! $root) {
            throw new RuntimeException('Root relasi DOCX tidak ditemukan.');
        }

        $relationship = $document->createElementNS(
            'http://schemas.openxmlformats.org/package/2006/relationships',
            'Relationship'
        );
        $relationship->setAttribute('Id', $relationshipId);
        $relationship->setAttribute('Type', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/image');
        $relationship->setAttribute('Target', $target);
        $root->appendChild($relationship);

        $zip->addFromString($relsPath, $document->saveXML());

        return $relationshipId;
    }

    private static function ensureDocxImageContentType(ZipArchive $zip, string $extension): void
    {
        $extension = strtolower($extension);
        $contentType = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            default => 'image/png',
        };

        $contentTypesXml = $zip->getFromName('[Content_Types].xml');
        if ($contentTypesXml === false) {
            return;
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->preserveWhiteSpace = true;
        $document->formatOutput = false;

        libxml_use_internal_errors(true);
        $loaded = $document->loadXML($contentTypesXml);
        libxml_clear_errors();

        if (! $loaded) {
            return;
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('ct', 'http://schemas.openxmlformats.org/package/2006/content-types');

        $existingNode = $xpath->query('//ct:Default[@Extension="' . $extension . '"]')->item(0);
        if ($existingNode instanceof DOMElement) {
            return;
        }

        $root = $document->documentElement;
        if (! $root) {
            return;
        }

        $defaultNode = $document->createElementNS(
            'http://schemas.openxmlformats.org/package/2006/content-types',
            'Default'
        );
        $defaultNode->setAttribute('Extension', $extension);
        $defaultNode->setAttribute('ContentType', $contentType);
        $root->appendChild($defaultNode);

        $zip->addFromString('[Content_Types].xml', $document->saveXML());
    }

    private static function docxRelationshipPath(string $entryName): string
    {
        $directory = trim(dirname($entryName), '.');
        $baseName = basename($entryName);

        return ($directory ? $directory . '/' : '') . '_rels/' . $baseName . '.rels';
    }

    private static function buildDocxDrawingXml(
        string $relationshipId,
        int $widthEmu,
        int $heightEmu,
        int $docPrId,
        string $name
    ): string {
        $escapedName = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return <<<XML
<w:drawing xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">
  <wp:inline distT="0" distB="0" distL="0" distR="0">
    <wp:extent cx="{$widthEmu}" cy="{$heightEmu}"/>
    <wp:effectExtent l="0" t="0" r="0" b="0"/>
    <wp:docPr id="{$docPrId}" name="{$escapedName}"/>
    <wp:cNvGraphicFramePr>
      <a:graphicFrameLocks noChangeAspect="1"/>
    </wp:cNvGraphicFramePr>
    <a:graphic>
      <a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">
        <pic:pic>
          <pic:nvPicPr>
            <pic:cNvPr id="{$docPrId}" name="{$escapedName}.png"/>
            <pic:cNvPicPr/>
          </pic:nvPicPr>
          <pic:blipFill>
            <a:blip r:embed="{$relationshipId}"/>
            <a:stretch>
              <a:fillRect/>
            </a:stretch>
          </pic:blipFill>
          <pic:spPr>
            <a:xfrm>
              <a:off x="0" y="0"/>
              <a:ext cx="{$widthEmu}" cy="{$heightEmu}"/>
            </a:xfrm>
            <a:prstGeom prst="rect">
              <a:avLst/>
            </a:prstGeom>
          </pic:spPr>
        </pic:pic>
      </a:graphicData>
    </a:graphic>
  </wp:inline>
</w:drawing>
XML;
    }

    private static function millimetersToEmu(float $millimeters): int
    {
        return (int) round($millimeters * 36000);
    }

    private static function placeholderPattern(string $key): string
    {
        return '/\{\{\s*' . preg_quote($key, '/') . '\s*(?:\|\s*[a-zA-Z]+\s*)?(?:\|\s*[^}]+?\s*)?\}\}/i';
    }

    private static function isReservedPlaceholder(string $key): bool
    {
        return in_array(strtolower(trim($key)), self::RESERVED_PLACEHOLDERS, true);
    }
}
