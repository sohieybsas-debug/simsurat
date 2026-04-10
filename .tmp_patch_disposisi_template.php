<?php
$source = 'D:/template_disposisi.docx';
$target = 'C:/laragon/www/simsurat/storage/app/disposition_templates/surat_masuk_disposisi_template_auto.docx';
if (!copy($source, $target)) {
    fwrite(STDERR, "Gagal menyalin template sumber\n");
    exit(1);
}
$zip = new ZipArchive();
if ($zip->open($target) !== true) {
    fwrite(STDERR, "Gagal membuka template target\n");
    exit(1);
}
$xmlContent = $zip->getFromName('word/document.xml');
if ($xmlContent === false) {
    fwrite(STDERR, "word/document.xml tidak ditemukan\n");
    exit(1);
}
$doc = new DOMDocument('1.0', 'UTF-8');
$doc->preserveWhiteSpace = true;
$doc->formatOutput = false;
$doc->loadXML($xmlContent);
$nsUri = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
$xpath = new DOMXPath($doc);
$xpath->registerNamespace('w', $nsUri);
$tables = $xpath->query('//w:tbl');
if ($tables->length < 3) {
    fwrite(STDERR, "Struktur tabel template tidak sesuai\n");
    exit(1);
}
$setParagraphText = function (DOMElement $paragraph, string $text) use ($doc, $nsUri): void {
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
    $run = $doc->createElementNS($nsUri, 'w:r');
    $textNode = $doc->createElementNS($nsUri, 'w:t');
    if (trim($text) !== $text || str_contains($text, '  ')) {
        $textNode->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
    }
    $textNode->appendChild($doc->createTextNode($text));
    $run->appendChild($textNode);
    $paragraph->appendChild($run);
};
$paragraphAt = function (int $tableIndex, int $rowIndex, int $cellIndex, int $paragraphIndex) use ($tables, $xpath): ?DOMElement {
    $table = $tables->item($tableIndex - 1);
    if (! $table instanceof DOMElement) {
        return null;
    }
    $query = sprintf('./w:tr[%d]/w:tc[%d]/w:p[%d]', $rowIndex, $cellIndex, $paragraphIndex);
    $node = $xpath->query($query, $table)?->item(0);
    return $node instanceof DOMElement ? $node : null;
};
$targets = [
    [2, 6, 3, 1, '{{nomor_arsip}}'],
    [3, 2, 1, 2, 'Manajemen dan SDM : {{pimpinan_2_nama}}'],
    [3, 2, 1, 3, 'Catatan Pimpinan 2 : {{catatan_pimpinan_2|textarea|Catatan Pimpinan 2}}'],
    [3, 2, 1, 4, '{{ttd_qr_pimpinan_2}}'],
    [3, 3, 1, 2, 'Direktur : {{pimpinan_1_nama}}'],
    [3, 3, 1, 3, 'Catatan Direktur : {{catatan_pimpinan_1|textarea|Catatan Direktur}}'],
    [3, 3, 1, 4, '{{ttd_qr_pimpinan_1}}'],
];
foreach ($targets as [$tableIndex, $rowIndex, $cellIndex, $paragraphIndex, $value]) {
    $paragraph = $paragraphAt($tableIndex, $rowIndex, $cellIndex, $paragraphIndex);
    if (! $paragraph) {
        fwrite(STDERR, "Target paragraf tidak ditemukan: {$tableIndex}-{$rowIndex}-{$cellIndex}-{$paragraphIndex}\n");
        exit(1);
    }
    $setParagraphText($paragraph, $value);
}
$zip->deleteName('word/document.xml');
$zip->addFromString('word/document.xml', $doc->saveXML());
if (! $zip->close()) {
    fwrite(STDERR, "Gagal menyimpan template target\n");
    exit(1);
}
echo "Template final dibuat", PHP_EOL;
