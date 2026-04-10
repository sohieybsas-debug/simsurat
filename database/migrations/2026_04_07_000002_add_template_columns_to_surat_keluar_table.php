<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_keluar', 'surat_template_id')) {
                $table->unsignedBigInteger('surat_template_id')->nullable()->after('lembaga_id');
            }

            if (! Schema::hasColumn('surat_keluar', 'template_data')) {
                $table->json('template_data')->nullable()->after('file_surat');
            }
        });

        $foreignKeyExists = $this->suratTemplateForeignKeyExists();

        if (! $foreignKeyExists) {
            Schema::table('surat_keluar', function (Blueprint $table) {
                $table->foreign('surat_template_id')
                    ->references('id')
                    ->on('surat_keluar_templates')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            $foreignKeyExists = $this->suratTemplateForeignKeyExists();

            if ($foreignKeyExists) {
                $table->dropForeign(['surat_template_id']);
            }

            if (Schema::hasColumn('surat_keluar', 'surat_template_id')) {
                $table->dropColumn('surat_template_id');
            }

            if (Schema::hasColumn('surat_keluar', 'template_data')) {
                $table->dropColumn('template_data');
            }
        });
    }

    private function suratTemplateForeignKeyExists(): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            return false;
        }

        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'surat_keluar')
            ->where('COLUMN_NAME', 'surat_template_id')
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->exists();
    }
};
