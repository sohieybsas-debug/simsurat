<?php

namespace Tests\Unit;

use App\Support\SuratMasukDispositionTemplatePreparer;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class SuratMasukDispositionTemplatePreparerTest extends TestCase
{
    public function test_it_prepares_a_working_copy_without_mutating_the_source_template(): void
    {
        $sourcePath = $this->makeDocxTemplate($this->makeTemplateDocumentXml());
        $targetPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi-template-target-' . uniqid() . '.docx';

        $preparer = new SuratMasukDispositionTemplatePreparer();
        $preparer->prepare($sourcePath, $targetPath);

        $sourceXml = $this->readDocumentXml($sourcePath);
        $targetXml = $this->readDocumentXml($targetPath);

        $this->assertStringNotContainsString('{{nomor_arsip}}', $sourceXml);
        $this->assertStringNotContainsString('{{pimpinan_2_nama}}', $sourceXml);
        $this->assertStringNotContainsString('{{pimpinan_1_nama}}', $sourceXml);

        $this->assertStringContainsString('{{nomor_arsip}}', $targetXml);
        $this->assertStringContainsString('Manajemen dan SDM : {{pimpinan_2_nama}}', $targetXml);
        $this->assertStringContainsString('Catatan Pimpinan 2 : {{catatan_pimpinan_2|textarea|Catatan Pimpinan 2}}', $targetXml);
        $this->assertStringContainsString('{{ttd_qr_pimpinan_2}}', $targetXml);
        $this->assertStringContainsString('Direktur : {{pimpinan_1_nama}}', $targetXml);
        $this->assertStringContainsString('Catatan Direktur : {{catatan_pimpinan_1|textarea|Catatan Direktur}}', $targetXml);
        $this->assertStringContainsString('{{ttd_qr_pimpinan_1}}', $targetXml);

        @unlink($sourcePath);
        @unlink($targetPath);
    }

    public function test_it_throws_when_template_structure_does_not_match_expected_layout(): void
    {
        $sourcePath = $this->makeDocxTemplate(
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:tbl/></w:body></w:document>'
        );
        $targetPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi-template-invalid-' . uniqid() . '.docx';

        $preparer = new SuratMasukDispositionTemplatePreparer();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Struktur tabel template disposisi tidak sesuai.');

        try {
            $preparer->prepare($sourcePath, $targetPath);
        } finally {
            @unlink($sourcePath);
            @unlink($targetPath);
        }
    }

    public function test_it_normalizes_split_word_placeholders_for_template_processor(): void
    {
        $sourcePath = $this->makeDocxTemplate(
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . '<w:p><w:r><w:t>{{</w:t></w:r><w:proofErr w:type="spellStart"/><w:r><w:t>pengajuan</w:t></w:r><w:proofErr w:type="spellEnd"/><w:r><w:t>}}</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>{{catatan</w:t></w:r><w:r><w:t>|textarea|Catatan}}</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>{{qr_pimpinan</w:t></w:r><w:r><w:t>1}}</w:t></w:r></w:p>'
            . '</w:body></w:document>'
        );
        $targetPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi-template-normalized-' . uniqid() . '.docx';

        $preparer = new SuratMasukDispositionTemplatePreparer();
        $preparer->prepareForTemplateProcessor($sourcePath, $targetPath);

        $sourceXml = $this->readDocumentXml($sourcePath);
        $targetXml = $this->readDocumentXml($targetPath);

        $this->assertStringContainsString('<w:t>{{</w:t>', $sourceXml);
        $this->assertStringContainsString('{{pengajuan}}', $targetXml);
        $this->assertStringContainsString('{{catatan|textarea|Catatan}}', $targetXml);
        $this->assertStringContainsString('{{qr_pimpinan1}}', $targetXml);

        $templateProcessor = new TemplateProcessor($targetPath);
        $templateProcessor->setMacroChars('{{', '}}');

        $this->assertSame(
            ['pengajuan', 'catatan|textarea|Catatan', 'qr_pimpinan1'],
            $templateProcessor->getVariables()
        );

        @unlink($sourcePath);
        @unlink($targetPath);
    }

    private function makeTemplateDocumentXml(): string
    {
        $ns = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

        return <<<XML
<w:document xmlns:w="{$ns}">
    <w:body>
        <w:tbl>
            <w:tr>
                <w:tc>
                    <w:p><w:r><w:t>Header</w:t></w:r></w:p>
                </w:tc>
            </w:tr>
        </w:tbl>
        <w:tbl>
            <w:tr><w:tc><w:p><w:r><w:t>R1C1</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>:</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Value 1</w:t></w:r></w:p></w:tc></w:tr>
            <w:tr><w:tc><w:p><w:r><w:t>R2C1</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>:</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Value 2</w:t></w:r></w:p></w:tc></w:tr>
            <w:tr><w:tc><w:p><w:r><w:t>R3C1</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>:</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Value 3</w:t></w:r></w:p></w:tc></w:tr>
            <w:tr><w:tc><w:p><w:r><w:t>R4C1</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>:</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Value 4</w:t></w:r></w:p></w:tc></w:tr>
            <w:tr><w:tc><w:p><w:r><w:t>R5C1</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>:</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Value 5</w:t></w:r></w:p></w:tc></w:tr>
            <w:tr><w:tc><w:p><w:r><w:t>Nomor Arsip</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>:</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>-</w:t></w:r></w:p></w:tc></w:tr>
        </w:tbl>
        <w:tbl>
            <w:tr>
                <w:tc>
                    <w:p><w:r><w:t>PENGESAHAN</w:t></w:r></w:p>
                </w:tc>
            </w:tr>
            <w:tr>
                <w:tc>
                    <w:p><w:r><w:t></w:t></w:r></w:p>
                    <w:p><w:r><w:t>Manajemen dan SDM :</w:t></w:r></w:p>
                    <w:p><w:r><w:t>{{catatan|textarea|Catatan}}</w:t></w:r></w:p>
                    <w:p><w:r><w:t>{{qr_pimpinan2}}</w:t></w:r></w:p>
                </w:tc>
            </w:tr>
            <w:tr>
                <w:tc>
                    <w:p><w:r><w:t></w:t></w:r></w:p>
                    <w:p><w:r><w:t>Direktur :</w:t></w:r></w:p>
                    <w:p><w:r><w:t>{{catatan|textarea|Catatan}}</w:t></w:r></w:p>
                    <w:p><w:r><w:t>{{qr_pimpinan1}}</w:t></w:r></w:p>
                </w:tc>
            </w:tr>
        </w:tbl>
    </w:body>
</w:document>
XML;
    }

    private function makeDocxTemplate(string $documentXml): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi-template-source-' . uniqid() . '.docx';

        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>
XML);
        $zip->addFromString('_rels/.rels', <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . $documentXml);
        $zip->close();

        return $path;
    }

    private function readDocumentXml(string $path): string
    {
        $zip = new ZipArchive();
        $zip->open($path);
        $documentXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        return $documentXml;
    }
}
