<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FOREIGN_KEY_NAME = 'disposisis_surat_masuk_id_foreign';

    public function up(): void
    {
        if (
            ! Schema::hasTable('disposisis')
            || ! Schema::hasTable('surat_masuk')
            || ! Schema::hasColumn('disposisis', 'surat_masuk_id')
        ) {
            return;
        }

        $orphanIds = DB::table('disposisis as disposisi')
            ->leftJoin('surat_masuk as surat', 'surat.id_sm', '=', 'disposisi.surat_masuk_id')
            ->whereNull('surat.id_sm')
            ->pluck('disposisi.id_disposisi');

        if ($orphanIds->isNotEmpty()) {
            DB::table('disposisis')
                ->whereIn('id_disposisi', $orphanIds->all())
                ->delete();
        }

        if ($this->hasForeignKey(self::FOREIGN_KEY_NAME)) {
            return;
        }

        Schema::table('disposisis', function (Blueprint $table) {
            $table->foreign('surat_masuk_id', self::FOREIGN_KEY_NAME)
                ->references('id_sm')
                ->on('surat_masuk')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('disposisis') || ! $this->hasForeignKey(self::FOREIGN_KEY_NAME)) {
            return;
        }

        Schema::table('disposisis', function (Blueprint $table) {
            $table->dropForeign(self::FOREIGN_KEY_NAME);
        });
    }

    private function hasForeignKey(string $constraintName): bool
    {
        $databaseName = DB::connection()->getDatabaseName();

        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', $databaseName)
            ->where('TABLE_NAME', 'disposisis')
            ->where('CONSTRAINT_NAME', $constraintName)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();
    }
};
