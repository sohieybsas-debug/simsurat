<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$preparer = app(App\Support\SuratMasukDispositionTemplatePreparer::class);
$source = storage_path('app/disposition_templates/template_disposisi.docx');
$target = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'disposisi-template-check-' . uniqid() . '.docx';
$preparer->prepareForTemplateProcessor($source, $target);
$zip = new ZipArchive();
$zip->open($target);
$xml = $zip->getFromName('word/document.xml');
$zip->close();
var_dump(strpos($xml, '{{pengajuan}}') !== false);
var_dump(strpos($xml, '{{qr_pimpinan1}}') !== false);
var_dump(strpos($xml, '{{qr_pimpinan2}}') !== false);
$template = new PhpOffice\PhpWord\TemplateProcessor($target);
$template->setMacroChars('{{', '}}');
var_dump($template->getVariables());
@unlink($target);
