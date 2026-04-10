<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lembagas', function (Blueprint $table) {
            if (! Schema::hasColumn('lembagas', 'kode_lembaga')) {
                $table->string('kode_lembaga', 50)->nullable()->after('nama_lembaga');
            }

            if (! Schema::hasColumn('lembagas', 'nomor_surat_format')) {
                $table->string('nomor_surat_format')->default('NJ-I/{kode_lembaga}/{nomor_pad}/A.I/{bulan_pad}.{tahun}')->after('is_active');
            }

            if (! Schema::hasColumn('lembagas', 'nomor_surat_reset')) {
                $table->string('nomor_surat_reset', 20)->default('yearly')->after('nomor_surat_format');
            }

            if (! Schema::hasColumn('lembagas', 'nomor_surat_digit')) {
                $table->unsignedTinyInteger('nomor_surat_digit')->default(4)->after('nomor_surat_reset');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lembagas', function (Blueprint $table) {
            foreach (['kode_lembaga', 'nomor_surat_format', 'nomor_surat_reset', 'nomor_surat_digit'] as $column) {
                if (Schema::hasColumn('lembagas', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
