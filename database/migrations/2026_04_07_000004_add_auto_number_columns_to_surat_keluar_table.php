<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_keluar', 'nomor_urut')) {
                $table->unsignedInteger('nomor_urut')->nullable()->after('nomor_surat');
            }

            if (! Schema::hasColumn('surat_keluar', 'nomor_surat_kode')) {
                $table->string('nomor_surat_kode', 100)->nullable()->after('nomor_urut');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            foreach (['nomor_urut', 'nomor_surat_kode'] as $column) {
                if (Schema::hasColumn('surat_keluar', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
