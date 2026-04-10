<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('surat_masuk')) {
            return;
        }

        Schema::table('surat_masuk', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_masuk', 'tanggal_diterima')) {
                $table->date('tanggal_diterima')->nullable();
            }

            if (! Schema::hasColumn('surat_masuk', 'pengajuan')) {
                $table->string('pengajuan')->nullable();
            }

            if (! Schema::hasColumn('surat_masuk', 'laporan')) {
                $table->string('laporan')->nullable();
            }

            if (! Schema::hasColumn('surat_masuk', 'jenis_surat')) {
                $table->string('jenis_surat')->nullable();
            }

            if (! Schema::hasColumn('surat_masuk', 'tanggal_administrasi')) {
                $table->date('tanggal_administrasi')->nullable();
            }

            if (! Schema::hasColumn('surat_masuk', 'nomor_arsip')) {
                $table->string('nomor_arsip')->nullable();
            }
        });

        if (Schema::hasColumn('surat_masuk', 'tanggal_surat') && Schema::hasColumn('surat_masuk', 'tanggal_diterima')) {
            DB::table('surat_masuk')
                ->whereNull('tanggal_diterima')
                ->update([
                    'tanggal_diterima' => DB::raw('tanggal_surat'),
                ]);
        }

        if (Schema::hasColumn('surat_masuk', 'tanggal_surat') && Schema::hasColumn('surat_masuk', 'tanggal_administrasi')) {
            DB::table('surat_masuk')
                ->whereNull('tanggal_administrasi')
                ->update([
                    'tanggal_administrasi' => DB::raw('tanggal_surat'),
                ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('surat_masuk')) {
            return;
        }

        Schema::table('surat_masuk', function (Blueprint $table) {
            foreach (['nomor_arsip', 'tanggal_administrasi', 'jenis_surat', 'laporan', 'pengajuan'] as $column) {
                if (Schema::hasColumn('surat_masuk', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
