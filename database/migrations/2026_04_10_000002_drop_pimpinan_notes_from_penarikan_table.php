<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('penarikan')) {
            return;
        }

        Schema::table('penarikan', function (Blueprint $table) {
            if (Schema::hasColumn('penarikan', 'catatan_pimpinan_2')) {
                $table->dropColumn('catatan_pimpinan_2');
            }

            if (Schema::hasColumn('penarikan', 'catatan_pimpinan_1')) {
                $table->dropColumn('catatan_pimpinan_1');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('penarikan')) {
            return;
        }

        Schema::table('penarikan', function (Blueprint $table) {
            if (! Schema::hasColumn('penarikan', 'catatan_pimpinan_2')) {
                $table->text('catatan_pimpinan_2')->nullable()->after('tanggal');
            }

            if (! Schema::hasColumn('penarikan', 'catatan_pimpinan_1')) {
                $table->text('catatan_pimpinan_1')->nullable()->after('catatan_pimpinan_2');
            }
        });
    }
};
