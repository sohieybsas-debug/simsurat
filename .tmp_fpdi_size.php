<?php
require __DIR__ . '/vendor/autoload.php';
$pdf = new setasign\Fpdi\Fpdi();
$pdf->setSourceFile('C:/laragon/www/simsurat/storage/app/disposition_templates/_debug_pdf/template_disposisi.pdf');
$templateId = $pdf->importPage(1);
$size = $pdf->getTemplateSize($templateId);
echo json_encode($size), PHP_EOL;