<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class SuratMasukDispositionTemplatePreparer
{
    private const PATCH_TARGETS = [
        [2, 6, 3, 1, '{{nomor_arsip}}'],
        [3, 2, 1, 2, 'Manajemen dan SDM : {{pimpinan_2_nama}}'],
        [3, 2, 1, 3, 'Catatan Pimpinan 2 : {{catatan_pimpinan_2|textarea|Catatan Pimpinan 2}}'],
        [3, 2, 1, 4, '{{ttd_qr_pimpinan_2}}'],
        [3, 3, 1, 2, 'Direktur : {{pimpinan_1_nama}}'],
        [3, 3, 1, 3, 'Catatan Direktur : {{catatan_pimpinan_1|textarea|Catatan Direktur}}'],
        [3, 3, 1, 4, '{{ttd_qr_pimpinan_1}}'],
    ];

    public function prepare(string $sourcePath, string $targetPath): void
    {
        $this->copyTemplate($sourcePath, $targetPath);

        $zip = new ZipArchive();
        if ($zip->open($targetPath) !== true) {
            throw new RuntimeException('Template disposisi target tidak dapat dibuka.');
        }

        try {
            $xmlContent = $zip->getFromName('word/document.xml');
            if ($xmlContent === false) {
                throw new RuntimeException('word/document.xml pada template disposisi tidak ditemukan.');
            }

            $document = new DOMDocument('1.0', 'UTF-8');
            $document->preserveWhiteSpace = true;
            $document->formatOutput = false;

            if (! $document->loadXML($xmlContent)) {
                throw new RuntimeException('XML template disposisi tidak valid.');
            }

            $xpath = new DOMXPath($document);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

            $tables = $xpath->query('//w:tbl');
            if ($tables === false || $tables->length < 3) {
                throw new RuntimeException('Struktur tabel template disposisi tidak sesuai.');
            }

            foreach (self::PATCH_TARGETS as [$tableIndex, $rowIndex, $cellIndex, $paragraphIndex, $value]) {
                $paragraph = $this->paragraphAt($xpath, $tables, $tableIndex, $rowIndex, $cellIndex, $paragraphIndex);

                if (! $paragraph) {
                    throw new RuntimeException(sprintf(
                        'Target paragraf template disposisi tidak ditemukan (%d-%d-%d-%d).',
                        $tableIndex,
                        $rowIndex,
                        $cellIndex,
                        $paragraphIndex
                    ));
                }

                $this->setParagraphText($document, $paragraph, $value);
            }

            $zip->deleteName('word/document.xml');
            $zip->addFromString('word/document.xml', $document->saveXML());
        } finally {
            $zip->close();
        }
    }

    public function prepareForTemplateProcessor(string $sourcePath, string $targetPath): void
    {
        $this->copyTemplate($sourcePath, $targetPath);

        $zip = new ZipArchive();
        if ($zip->open($targetPath) !== true) {
            throw new RuntimeException('Template disposisi target tidak dapat dibuka.');
        }

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entryName = $zip->getNameIndex($index);

                if (! is_string($entryName) || ! preg_match('/^word\/(?:document|header\d+|footer\d+)\.xml$/', $entryName)) {
                    continue;
                }

                $xmlContent = $zip->getFromName($entryName);
                if ($xmlContent === false) {
                    continue;
                }

                $normalizedXml = $this->normalizeCurlyPlaceholderRuns($xmlContent);
                if ($normalizedXml === $xmlContent) {
                    continue;
                }

                $zip->deleteName($entryName);
                $zip->addFromString($entryName, $normalizedXml);
            }
        } finally {
            $zip->close();
        }
    }

    private function copyTemplate(string $sourcePath, string $targetPath): void
    {
        if (! file_exists($sourcePath)) {
            throw new RuntimeException('Template disposisi sumber tidak ditemukan.');
        }

        $targetDirectory = dirname($targetPath);
        if (! is_dir($targetDirectory) && ! mkdir($targetDirectory, 0755, true) && ! is_dir($targetDirectory)) {
            throw new RuntimeException('Folder target template disposisi tidak dapat dibuat.');
        }

        if (! copy($sourcePath, $targetPath)) {
            throw new RuntimeException('Template disposisi sumber tidak dapat disalin.');
        }
    }

    private function paragraphAt(
        DOMXPath $xpath,
        \DOMNodeList $tables,
        int $tableIndex,
        int $rowIndex,
        int $cellIndex,
        int $paragraphIndex
    ): ?DOMElement {
        $table = $tables->item($tableIndex - 1);
        if (! $table instanceof DOMElement) {
            return null;
        }

        $query = sprintf('./w:tr[%d]/w:tc[%d]/w:p[%d]', $rowIndex, $cellIndex, $paragraphIndex);
        $node = $xpath->query($query, $table)?->item(0);

        return $node instanceof DOMElement ? $node : null;
    }

    private function setParagraphText(DOMDocument $document, DOMElement $paragraph, string $text): void
    {
        $removals = [];

        foreach ($paragraph->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'pPr') {
                continue;
            }

            $removals[] = $child;
        }

        foreach ($removals as $child) {
            $paragraph->removeChild($child);
        }

        $run = $document->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:r');
        $textNode = $document->createElementNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'w:t');

        if (trim($text) !== $text || str_contains($text, '  ')) {
            $textNode->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        }

        $textNode->appendChild($document->createTextNode($text));
        $run->appendChild($textNode);
        $paragraph->appendChild($run);
    }

    private function normalizeCurlyPlaceholderRuns(string $xmlContent): string
    {
        $normalized = preg_replace_callback(
            '/\{\{(?:(?!\}\}).)*\}\}/su',
            static fn (array $matches): string => strip_tags($matches[0]),
            $xmlContent
        );

        return is_string($normalized) ? $normalized : $xmlContent;
    }
}
