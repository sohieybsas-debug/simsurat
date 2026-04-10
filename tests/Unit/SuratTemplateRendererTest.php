<?php

namespace Tests\Unit;

use App\Support\SuratTemplateRenderer;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class SuratTemplateRendererTest extends TestCase
{
    private string $publicPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->publicPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'persuratan-public-' . uniqid();
        mkdir($this->publicPath, 0755, true);

        app()->usePublicPath($this->publicPath);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->publicPath)) {
            $this->deleteDirectory($this->publicPath);
        }

        parent::tearDown();
    }

    public function test_parse_uploaded_docx_handles_placeholders_split_by_word_xml(): void
    {
        $templatePath = $this->makeDocxTemplate(
            '<w:document><w:body><w:p><w:r><w:t>{{</w:t></w:r><w:proofErr w:type="spellStart"/><w:r><w:t>nomor_surat</w:t></w:r><w:proofErr w:type="spellEnd"/><w:r><w:t>}}</w:t></w:r></w:p><w:p><w:r><w:t>{{tanggal_acara|date|Tanggal Acara}}</w:t></w:r></w:p></w:body></w:document>'
        );

        $uploadedFile = new UploadedFile(
            $templatePath,
            'template.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );

        $schema = SuratTemplateRenderer::parseUploadedTemplate($uploadedFile);

        $this->assertSame(['nomor_surat', 'tanggal_acara'], array_column($schema, 'key'));

        @unlink($templatePath);
    }

    public function test_parse_uploaded_html_accepts_placeholders_with_spaces_around_pipes(): void
    {
        $templatePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'template-spaced-' . uniqid() . '.html';
        file_put_contents($templatePath, '<p>{{ tujuan }}</p><p>{{ isi_surat | textarea | Isi Surat }}</p>');

        $uploadedFile = new UploadedFile(
            $templatePath,
            'template-spaced.html',
            'text/html',
            null,
            true
        );

        $schema = SuratTemplateRenderer::parseUploadedTemplate($uploadedFile);

        $this->assertSame(['tujuan', 'isi_surat'], array_column($schema, 'key'));
        $this->assertSame(['text', 'textarea'], array_column($schema, 'type'));
        $this->assertSame(['Tujuan', 'Isi Surat'], array_column($schema, 'label'));

        @unlink($templatePath);
    }

    public function test_render_docx_replaces_placeholders_split_by_word_xml(): void
    {
        $templatePath = $this->makeDocxTemplate(
            '<w:document><w:body><w:p><w:r><w:t>{{</w:t></w:r><w:r><w:t>tujuan</w:t></w:r><w:r><w:t>}}</w:t></w:r></w:p></w:body></w:document>'
        );

        $outputFile = SuratTemplateRenderer::renderTemplate(
            $templatePath,
            'docx',
            ['tujuan' => 'Dinas Pendidikan'],
            'renderer-test-' . uniqid()
        );

        $generatedPath = $this->publicPath . DIRECTORY_SEPARATOR . 'uploadsk' . DIRECTORY_SEPARATOR . $outputFile;

        $zip = new ZipArchive();
        $zip->open($generatedPath);
        $documentXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $this->assertStringContainsString('Dinas Pendidikan', $documentXml);
        $this->assertStringNotContainsString('{{', $documentXml);

        @unlink($templatePath);
        @unlink($generatedPath);
    }

    public function test_render_html_replaces_placeholders_with_spaces_around_pipes(): void
    {
        $templatePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'template-render-spaced-' . uniqid() . '.html';
        file_put_contents($templatePath, '<p>{{ tujuan }}</p><p>{{ isi_surat | textarea | Isi Surat }}</p><p>{{ ttd_qr }}</p>');

        $outputFile = SuratTemplateRenderer::renderTemplate(
            $templatePath,
            'html',
            [
                'tujuan' => 'Dinas Pendidikan',
                'isi_surat' => 'Isi surat percobaan',
            ],
            'renderer-spaced-' . uniqid()
        );

        $generatedPath = $this->publicPath . DIRECTORY_SEPARATOR . 'uploadsk' . DIRECTORY_SEPARATOR . $outputFile;
        $generatedHtml = file_get_contents($generatedPath);

        $this->assertStringContainsString('Dinas Pendidikan', (string) $generatedHtml);
        $this->assertStringContainsString('Isi surat percobaan', (string) $generatedHtml);
        $this->assertStringContainsString('<!--TTD_QR-->', (string) $generatedHtml);
        $this->assertStringNotContainsString('{{', (string) $generatedHtml);

        @unlink($templatePath);
        @unlink($generatedPath);
    }

    public function test_render_docx_can_inject_multiple_qr_placeholders(): void
    {
        $templatePath = $this->makeDocxTemplate(
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . '<w:p><w:r><w:t>{{pimpinan_2_nama}}</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>{{ttd_qr_pimpinan_2}}</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>{{pimpinan_1_nama}}</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>{{ttd_qr_pimpinan_1}}</w:t></w:r></w:p>'
            . '</w:body></w:document>'
        );

        $qrPath = $this->makeTinyPng();

        $outputFile = SuratTemplateRenderer::renderDocxTemplateWithImages(
            $templatePath,
            [
                'pimpinan_2_nama' => 'Pimpinan 2 Testing',
                'pimpinan_1_nama' => 'Pimpinan 1 Testing',
            ],
            'renderer-multi-qr-' . uniqid(),
            [
                'ttd_qr_pimpinan_2' => [
                    'path' => $qrPath,
                    'width_mm' => 20,
                    'height_mm' => 20,
                    'name' => 'QR Pimpinan 2',
                ],
                'ttd_qr_pimpinan_1' => [
                    'path' => $qrPath,
                    'width_mm' => 20,
                    'height_mm' => 20,
                    'name' => 'QR Pimpinan 1',
                ],
            ]
        );

        $generatedPath = $this->publicPath . DIRECTORY_SEPARATOR . 'uploadsk' . DIRECTORY_SEPARATOR . $outputFile;

        $zip = new ZipArchive();
        $zip->open($generatedPath);
        $documentXml = (string) $zip->getFromName('word/document.xml');
        $relsXml = (string) $zip->getFromName('word/_rels/document.xml.rels');
        $mediaEntries = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = (string) $zip->getNameIndex($i);
            if (str_starts_with($entryName, 'word/media/')) {
                $mediaEntries[] = $entryName;
            }
        }

        $zip->close();

        $this->assertStringContainsString('Pimpinan 2 Testing', $documentXml);
        $this->assertStringContainsString('Pimpinan 1 Testing', $documentXml);
        $this->assertStringNotContainsString('{{ttd_qr_pimpinan_2}}', $documentXml);
        $this->assertStringNotContainsString('{{ttd_qr_pimpinan_1}}', $documentXml);
        $this->assertSame(2, substr_count($documentXml, '<wp:inline'));
        $this->assertSame(2, count($mediaEntries));
        $this->assertStringContainsString('relationships/image', $relsXml);

        @unlink($templatePath);
        @unlink($qrPath);
        @unlink($generatedPath);
    }

    public function test_render_docx_can_inject_fixed_disposition_qr_placeholders(): void
    {
        $templatePath = $this->makeDocxTemplate(
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . '<w:p><w:r><w:t>{{</w:t></w:r><w:r><w:t>qr_pimpinan</w:t></w:r><w:r><w:t>1}}</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>{{qr_pimpinan2}}</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>{{catatan|textarea|Catatan}}</w:t></w:r></w:p>'
            . '</w:body></w:document>'
        );

        $qrPath = $this->makeTinyPng();

        $outputFile = SuratTemplateRenderer::renderDocxTemplateWithImages(
            $templatePath,
            [
                'catatan' => 'Catatan direktur final',
            ],
            'renderer-fixed-disposisi-' . uniqid(),
            [
                'qr_pimpinan1' => [
                    'path' => $qrPath,
                    'width_mm' => 24,
                    'height_mm' => 24,
                    'name' => 'QR Pimpinan 1',
                ],
                'qr_pimpinan2' => [
                    'path' => $qrPath,
                    'width_mm' => 24,
                    'height_mm' => 24,
                    'name' => 'QR Pimpinan 2',
                ],
            ]
        );

        $generatedPath = $this->publicPath . DIRECTORY_SEPARATOR . 'uploadsk' . DIRECTORY_SEPARATOR . $outputFile;

        $zip = new ZipArchive();
        $zip->open($generatedPath);
        $documentXml = (string) $zip->getFromName('word/document.xml');
        $relsXml = (string) $zip->getFromName('word/_rels/document.xml.rels');
        $zip->close();

        $this->assertStringContainsString('Catatan direktur final', $documentXml);
        $this->assertStringNotContainsString('{{qr_pimpinan1}}', $documentXml);
        $this->assertStringNotContainsString('{{qr_pimpinan2}}', $documentXml);
        $this->assertStringNotContainsString('{{catatan|textarea|Catatan}}', $documentXml);
        $this->assertSame(2, substr_count($documentXml, '<wp:inline'));
        $this->assertStringContainsString('relationships/image', $relsXml);

        @unlink($templatePath);
        @unlink($qrPath);
        @unlink($generatedPath);
    }

    public function test_render_docx_with_only_pimpinan_2_qr_clears_pimpinan_1_placeholder(): void
    {
        $templatePath = $this->makeDocxTemplate(
            '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . '<w:p><w:r><w:t>{{qr_pimpinan2}}</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>{{qr_pimpinan1}}</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>{{catatan|textarea|Catatan}}</w:t></w:r></w:p>'
            . '</w:body></w:document>'
        );

        $qrPath = $this->makeTinyPng();

        $outputFile = SuratTemplateRenderer::renderDocxTemplateWithImages(
            $templatePath,
            [
                'catatan' => 'Approval tahap pimpinan 2',
            ],
            'renderer-p2-only-' . uniqid(),
            [
                'qr_pimpinan2' => [
                    'path' => $qrPath,
                    'width_mm' => 24,
                    'height_mm' => 24,
                    'name' => 'QR Pimpinan 2',
                ],
            ]
        );

        $generatedPath = $this->publicPath . DIRECTORY_SEPARATOR . 'uploadsk' . DIRECTORY_SEPARATOR . $outputFile;

        $zip = new ZipArchive();
        $zip->open($generatedPath);
        $documentXml = (string) $zip->getFromName('word/document.xml');
        $relsXml = (string) $zip->getFromName('word/_rels/document.xml.rels');
        $zip->close();

        $this->assertStringContainsString('Approval tahap pimpinan 2', $documentXml);
        $this->assertStringNotContainsString('{{qr_pimpinan2}}', $documentXml);
        $this->assertStringNotContainsString('{{qr_pimpinan1}}', $documentXml);
        $this->assertSame(1, substr_count($documentXml, '<wp:inline'));
        $this->assertStringContainsString('relationships/image', $relsXml);

        @unlink($templatePath);
        @unlink($qrPath);
        @unlink($generatedPath);
    }

    private function makeDocxTemplate(string $documentXml): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'template-' . uniqid() . '.docx';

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

    private function deleteDirectory(string $path): void
    {
        $items = array_diff(scandir($path) ?: [], ['.', '..']);

        foreach ($items as $item) {
            $itemPath = $path . DIRECTORY_SEPARATOR . $item;

            if (is_dir($itemPath)) {
                $this->deleteDirectory($itemPath);
                continue;
            }

            @unlink($itemPath);
        }

        @rmdir($path);
    }

    private function makeTinyPng(): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qr-' . uniqid() . '.png';
        $binary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9WlTH0gAAAAASUVORK5CYII=');
        file_put_contents($path, $binary);

        return $path;
    }
}
