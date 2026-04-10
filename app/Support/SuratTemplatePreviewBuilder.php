<?php

namespace App\Support;

use App\Models\SuratKeluarTemplate;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;
use ZipArchive;

class SuratTemplatePreviewBuilder
{
    public static function build(SuratKeluarTemplate $template): string
    {
        $path = public_path('surat_templates/' . $template->file_template);
        if (! file_exists($path)) {
            return self::fallback('File template tidak ditemukan.');
        }

        return match (strtolower($template->file_extension)) {
            'html' => self::buildHtmlPreview($path, $template),
            'txt' => self::buildTextPreview($path, $template),
            'docx' => self::buildDocxPreview($path, $template),
            default => self::fallback('Preview template belum tersedia untuk format ini.'),
        };
    }

    private static function buildHtmlPreview(string $path, SuratKeluarTemplate $template): string
    {
        $html = file_get_contents($path);
        if ($html === false) {
            return self::fallback('Template HTML tidak dapat dibaca.');
        }

        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $html = self::extractBody($html);
        $html = self::replacePlaceholders($html, $template);

        return '<div class="template-preview-document template-preview-html">' . $html . '</div>';
    }

    private static function buildTextPreview(string $path, SuratKeluarTemplate $template): string
    {
        $content = file_get_contents($path);
        if ($content === false) {
            return self::fallback('Template teks tidak dapat dibaca.');
        }

        $content = e($content);
        $content = self::replaceEscapedPlaceholders($content, $template);
        $content = nl2br($content);

        return '<div class="template-preview-document template-preview-text">' . $content . '</div>';
    }

    private static function buildDocxPreview(string $path, SuratKeluarTemplate $template): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return self::fallback('Template DOCX tidak dapat diproses.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            return self::fallback('Isi template DOCX tidak ditemukan.');
        }

        $xml = self::normalizeDocxPlaceholderMarkup($xml);
        $document = new DOMDocument();

        libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml);
        libxml_clear_errors();

        if (! $loaded) {
            return self::fallback('Template DOCX tidak dapat dibaca sebagai preview.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $body = $xpath->query('/w:document/w:body')->item(0);
        if (! $body instanceof DOMElement) {
            return self::fallback('Isi body template DOCX tidak ditemukan.');
        }

        $blocks = [];

        foreach ($body->childNodes as $childNode) {
            if (! $childNode instanceof DOMElement) {
                continue;
            }

            if ($childNode->localName === 'p') {
                $blocks[] = self::renderDocxParagraph($childNode, $xpath, $template);
                continue;
            }

            if ($childNode->localName === 'tbl') {
                $blocks[] = self::renderDocxTable($childNode, $xpath, $template);
            }
        }

        $blocks = array_values(array_filter($blocks));

        if ($blocks === []) {
            return self::fallback('Preview DOCX belum bisa ditampilkan untuk template ini.');
        }

        return '<div class="template-preview-document template-preview-docx">' . implode('', $blocks) . '</div>';
    }

    private static function replacePlaceholders(string $content, SuratKeluarTemplate $template): string
    {
        return preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*(?:\|\s*([a-zA-Z]+)\s*)?(?:\|\s*([^}]+?)\s*)?\}\}/',
            function (array $matches) use ($template): string {
                return self::placeholderBadge($matches[1], $matches[3] ?? null, $template);
            },
            $content
        ) ?? $content;
    }

    private static function replaceEscapedPlaceholders(string $content, SuratKeluarTemplate $template): string
    {
        return preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*(?:\|\s*([a-zA-Z]+)\s*)?(?:\|\s*([^}]+?)\s*)?\}\}/',
            function (array $matches) use ($template): string {
                return self::placeholderBadge($matches[1], $matches[3] ?? null, $template);
            },
            $content
        ) ?? $content;
    }

    private static function placeholderBadge(string $key, ?string $inlineLabel, SuratKeluarTemplate $template): string
    {
        if (strtolower(trim($key)) === 'ttd_qr') {
            return '<span class="template-preview-qr-anchor">AREA QR</span>';
        }

        $label = collect($template->fields_schema ?? [])
            ->firstWhere('key', $key)['label']
            ?? trim((string) $inlineLabel)
            ?: Str::headline(str_replace('_', ' ', $key));

        return '<span class="template-preview-field">[' . e($label) . ']</span>';
    }

    private static function extractBody(string $html): string
    {
        if (preg_match('/<body\b[^>]*>(.*)<\/body>/is', $html, $matches)) {
            return $matches[1];
        }

        return $html;
    }

    private static function normalizeDocxPlaceholderMarkup(string $xml): string
    {
        $normalized = preg_replace_callback('/\{\{.*?\}\}/s', function (array $matches): string {
            return preg_replace('/<[^>]+>/', '', $matches[0]) ?? $matches[0];
        }, $xml);

        return $normalized ?? $xml;
    }

    private static function renderDocxParagraph(DOMElement $paragraph, DOMXPath $xpath, SuratKeluarTemplate $template): string
    {
        $alignment = strtolower(trim((string) $xpath->evaluate('string(./w:pPr/w:jc/@w:val)', $paragraph)));
        $className = match ($alignment) {
            'center' => 'template-preview-align-center',
            'right', 'end' => 'template-preview-align-right',
            'both', 'justify' => 'template-preview-align-justify',
            default => 'template-preview-align-left',
        };

        $parts = [];

        foreach ($paragraph->childNodes as $childNode) {
            if (! $childNode instanceof DOMElement) {
                continue;
            }

            if ($childNode->localName === 'r') {
                $parts[] = self::renderDocxRun($childNode, $template);
                continue;
            }

            if ($childNode->localName === 'hyperlink') {
                foreach ($childNode->childNodes as $hyperlinkChild) {
                    if ($hyperlinkChild instanceof DOMElement && $hyperlinkChild->localName === 'r') {
                        $parts[] = self::renderDocxRun($hyperlinkChild, $template);
                    }
                }
            }
        }

        $content = trim(implode('', $parts));
        if ($content === '') {
            $content = '&nbsp;';
        }

        return '<p class="template-preview-paragraph ' . $className . '">' . $content . '</p>';
    }

    private static function renderDocxRun(DOMElement $run, SuratKeluarTemplate $template): string
    {
        $text = '';

        foreach ($run->childNodes as $childNode) {
            if (! $childNode instanceof DOMElement) {
                continue;
            }

            if ($childNode->localName === 't') {
                $text .= $childNode->textContent;
                continue;
            }

            if ($childNode->localName === 'tab') {
                $text .= "\t";
                continue;
            }

            if (in_array($childNode->localName, ['br', 'cr'], true)) {
                $text .= "\n";
            }
        }

        return self::formatInlineText($text, $template);
    }

    private static function renderDocxTable(DOMElement $table, DOMXPath $xpath, SuratKeluarTemplate $template): string
    {
        $rowsHtml = [];

        foreach ($xpath->query('./w:tr', $table) as $rowNode) {
            if (! $rowNode instanceof DOMElement) {
                continue;
            }

            $cellsHtml = [];

            foreach ($xpath->query('./w:tc', $rowNode) as $cellNode) {
                if (! $cellNode instanceof DOMElement) {
                    continue;
                }

                $cellBlocks = [];

                foreach ($xpath->query('./w:p', $cellNode) as $paragraphNode) {
                    if ($paragraphNode instanceof DOMElement) {
                        $cellBlocks[] = self::renderDocxParagraph($paragraphNode, $xpath, $template);
                    }
                }

                $cellContent = trim(implode('', $cellBlocks));
                if ($cellContent === '') {
                    $cellContent = '&nbsp;';
                }

                $cellsHtml[] = '<td>' . $cellContent . '</td>';
            }

            if ($cellsHtml !== []) {
                $rowsHtml[] = '<tr>' . implode('', $cellsHtml) . '</tr>';
            }
        }

        if ($rowsHtml === []) {
            return '';
        }

        return '<table class="template-preview-table"><tbody>' . implode('', $rowsHtml) . '</tbody></table>';
    }

    private static function formatInlineText(string $text, SuratKeluarTemplate $template): string
    {
        $segments = preg_split(
            '/(\{\{\s*[a-zA-Z0-9_]+(?:\|[a-zA-Z]+)?(?:\|[^}]+)?\s*\}\})/',
            $text,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );

        if (! is_array($segments)) {
            return e($text);
        }

        $formatted = '';

        foreach ($segments as $segment) {
            if ($segment === '') {
                continue;
            }

            if (preg_match('/^\{\{\s*([a-zA-Z0-9_]+)(?:\|([a-zA-Z]+))?(?:\|([^}]+))?\s*\}\}$/', $segment, $matches) === 1) {
                $formatted .= self::placeholderBadge($matches[1], $matches[3] ?? null, $template);
                continue;
            }

            $escapedSegment = e($segment);
            $escapedSegment = str_replace("\t", '&nbsp;&nbsp;&nbsp;&nbsp;', $escapedSegment);
            $escapedSegment = nl2br($escapedSegment);
            $formatted .= $escapedSegment;
        }

        return $formatted;
    }

    private static function fallback(string $message): string
    {
        return '<div class="template-preview-fallback">' . e($message) . '</div>';
    }
}
