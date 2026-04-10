<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('disposisis')) {
            return;
        }

        Schema::table('disposisis', function (Blueprint $table) {
            if (! Schema::hasColumn('disposisis', 'approved_pimpinan_2_by_user_id')) {
                $table->unsignedBigInteger('approved_pimpinan_2_by_user_id')->nullable()->after('status');
            }

            if (! Schema::hasColumn('disposisis', 'approved_pimpinan_2_at')) {
                $table->timestamp('approved_pimpinan_2_at')->nullable()->after('approved_pimpinan_2_by_user_id');
            }

            if (! Schema::hasColumn('disposisis', 'approval_qr_token_pimpinan_2')) {
                $table->string('approval_qr_token_pimpinan_2')->nullable()->after('approved_pimpinan_2_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('disposisis')) {
            return;
        }

        Schema::table('disposisis', function (Blueprint $table) {
            foreach (['approval_qr_token_pimpinan_2', 'approved_pimpinan_2_at', 'approved_pimpinan_2_by_user_id'] as $column) {
                if (Schema::hasColumn('disposisis', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
