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

        Schema::create('disposisi_surat_keluar', function (Blueprint $table) {
            $table->id('id_disposisi');

            $table->unsignedBigInteger('surat_keluar_id');

            $table->string('dari_role');
            $table->string('ke_role');

            $table->text('catatan')->nullable();
            $table->enum('aksi', ['disetujui', 'revisi']);

            $table->timestamps();

            $table->foreign('surat_keluar_id')
                ->references('id_sk')
                ->on('surat_keluar')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disposisi_surat_keluar');
    }
};