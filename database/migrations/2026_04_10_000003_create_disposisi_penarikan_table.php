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
        Schema::create('disposisi_penarikan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penarikan_id')
                ->unique()
                ->constrained('penarikan')
                ->cascadeOnDelete();
            $table->foreignId('dari_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('ke_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('tujuan_role')->nullable();
            $table->text('catatan')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->text('catatan_pimpinan_2')->nullable();
            $table->text('catatan_pimpinan_1')->nullable();
            $table->string('status')->nullable();
            $table->foreignId('approved_pimpinan_2_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('approved_pimpinan_2_at')->nullable();
            $table->string('approval_qr_token_pimpinan_2', 100)->nullable()->unique();
            $table->foreignId('approved_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('approval_qr_token', 100)->nullable()->unique();
            $table->string('file_disposisi_final')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disposisi_penarikan');
    }
};
