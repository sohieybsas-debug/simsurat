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
        Schema::create('surat_keluar_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lembaga_id')->constrained('lembagas', 'id_lembaga')->cascadeOnDelete();
            $table->string('nama_template');
            $table->string('jenis_surat')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('file_template');
            $table->string('file_extension', 10);
            $table->json('fields_schema')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_keluar_templates');
    }
};
