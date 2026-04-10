<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$disposisi = App\Models\DisposisiSuratMasuk::with(['suratMasuk','approvedBy','approvedByPimpinan2','dariUser','keUser'])->find(6);
$service = app(App\Support\SuratMasukDispositionDocumentService::class);

try {
    $result = $service->generateFinalDocument($disposisi);
    echo "OK\n";
    echo $result . "\n";
} catch (Throwable $e) {
    echo get_class($e) . "\n";
    echo $e->getMessage() . "\n";
    echo $e->getFile() . ':' . $e->getLine() . "\n";
}
