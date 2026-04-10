<?php

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$targets = App\Models\DisposisiSuratMasuk::query()
    ->where('status', App\Models\DisposisiSuratMasuk::STATUS_DISETUJUI_PIMPINAN_2)
    ->whereNull('file_disposisi_final')
    ->get();

$service = app(App\Support\SuratMasukDispositionDocumentService::class);

foreach ($targets as $disposisi) {
    try {
        $file = $service->generateFinalDocument($disposisi);
        $disposisi->update(['file_disposisi_final' => $file]);

        echo 'OK ' . $disposisi->id_disposisi . ' ' . $file . PHP_EOL;
    } catch (Throwable $exception) {
        echo 'ERR ' . $disposisi->id_disposisi . ' ' . $exception->getMessage() . PHP_EOL;
    }
}
