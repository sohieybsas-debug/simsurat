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
        Schema::table('surat_keluar', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_keluar', 'approved_by_user_id')) {
                $table->unsignedBigInteger('approved_by_user_id')->nullable()->after('template_data');
                $table->foreign('approved_by_user_id')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('surat_keluar', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
            }

            if (! Schema::hasColumn('surat_keluar', 'approval_qr_token')) {
                $table->string('approval_qr_token', 100)->nullable()->unique()->after('approved_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            if (Schema::hasColumn('surat_keluar', 'approval_qr_token')) {
                $table->dropUnique(['approval_qr_token']);
                $table->dropColumn('approval_qr_token');
            }

            if (Schema::hasColumn('surat_keluar', 'approved_at')) {
                $table->dropColumn('approved_at');
            }

            if (Schema::hasColumn('surat_keluar', 'approved_by_user_id')) {
                $table->dropForeign(['approved_by_user_id']);
                $table->dropColumn('approved_by_user_id');
            }
        });
    }
};
