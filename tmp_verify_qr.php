<?php

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\SuratTemplateRenderer;

$templates = glob(public_path('surat_templates/*.docx'));
if ($templates === false || $templates === []) {
    echo "NO_TEMPLATE\n";
    exit(0);
}

$pngPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test_qr_placeholder.png';

$image = imagecreatetruecolor(40, 40);
$white = imagecolorallocate($image, 255, 255, 255);
$black = imagecolorallocate($image, 0, 0, 0);
imagefill($image, 0, 0, $white);
imagefilledrectangle($image, 5, 5, 34, 34, $black);
imagepng($image, $pngPath);
imagedestroy($image);

$generatedFile = SuratTemplateRenderer::renderDocxTemplateWithImage(
    $templates[0],
    [
        'nomor_surat' => '001/TEST/IV/2026',
        'tujuan' => 'Tujuan Uji',
        'tanggal_surat' => '08 April 2026',
        'perihal' => 'Uji Placeholder',
    ],
    'signed_test_placeholder',
    'ttd_qr',
    $pngPath,
    28,
    28
);

echo ($generatedFile ?: 'NO_FILE') . "\n";

if (file_exists($pngPath)) {
    unlink($pngPath);
}
