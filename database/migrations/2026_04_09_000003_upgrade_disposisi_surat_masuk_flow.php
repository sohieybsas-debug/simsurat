<?php

use App\Models\DisposisiSuratMasuk;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('disposisis')) {
            return;
        }

        DB::statement("ALTER TABLE disposisis MODIFY status VARCHAR(60) NOT NULL DEFAULT '" . DisposisiSuratMasuk::STATUS_DIKIRIM_KE_PIMPINAN_1 . "'");

        Schema::table('disposisis', function (Blueprint $table) {
            if (! Schema::hasColumn('disposisis', 'tujuan_role')) {
                $table->string('tujuan_role')->nullable()->after('ke_user_id');
            }

            if (! Schema::hasColumn('disposisis', 'catatan_admin')) {
                $table->text('catatan_admin')->nullable()->after('catatan');
            }

            if (! Schema::hasColumn('disposisis', 'catatan_pimpinan_2')) {
                $table->text('catatan_pimpinan_2')->nullable()->after('catatan_admin');
            }

            if (! Schema::hasColumn('disposisis', 'catatan_pimpinan_1')) {
                $table->text('catatan_pimpinan_1')->nullable()->after('catatan_pimpinan_2');
            }

            if (! Schema::hasColumn('disposisis', 'approved_by_user_id')) {
                $table->unsignedBigInteger('approved_by_user_id')->nullable()->after('status');
            }

            if (! Schema::hasColumn('disposisis', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
            }

            if (! Schema::hasColumn('disposisis', 'approval_qr_token')) {
                $table->string('approval_qr_token')->nullable()->after('approved_at');
            }

            if (! Schema::hasColumn('disposisis', 'file_disposisi_final')) {
                $table->string('file_disposisi_final')->nullable()->after('approval_qr_token');
            }
        });

        $disposisiTable = DB::table('disposisis')->get();
        $users = User::query()->get()->keyBy('id');

        foreach ($disposisiTable as $disposisi) {
            $keUser = $users->get((int) $disposisi->ke_user_id);
            $tujuanRole = $keUser?->isPimpinan2() ? User::ROLE_PIMPINAN_2 : User::ROLE_PIMPINAN_1;

            $status = match ($disposisi->status) {
                'disetujui' => DisposisiSuratMasuk::STATUS_DISETUJUI_FINAL,
                'direvisi' => DisposisiSuratMasuk::STATUS_DIREVISI_PIMPINAN_2,
                'dikirim' => $tujuanRole === User::ROLE_PIMPINAN_2
                    ? DisposisiSuratMasuk::STATUS_DIKIRIM_KE_PIMPINAN_2
                    : DisposisiSuratMasuk::STATUS_DIKIRIM_KE_PIMPINAN_1,
                default => $disposisi->status ?: DisposisiSuratMasuk::STATUS_DIKIRIM_KE_PIMPINAN_1,
            };

            DB::table('disposisis')
                ->where('id_disposisi', $disposisi->id_disposisi)
                ->update([
                    'status' => $status,
                    'tujuan_role' => $disposisi->tujuan_role ?? $tujuanRole,
                    'catatan_admin' => $disposisi->catatan_admin ?? $disposisi->catatan,
                ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('disposisis')) {
            return;
        }

        Schema::table('disposisis', function (Blueprint $table) {
            if (Schema::hasColumn('disposisis', 'file_disposisi_final')) {
                $table->dropColumn('file_disposisi_final');
            }

            if (Schema::hasColumn('disposisis', 'approval_qr_token')) {
                $table->dropColumn('approval_qr_token');
            }

            if (Schema::hasColumn('disposisis', 'approved_at')) {
                $table->dropColumn('approved_at');
            }

            if (Schema::hasColumn('disposisis', 'approved_by_user_id')) {
                $table->dropColumn('approved_by_user_id');
            }

            if (Schema::hasColumn('disposisis', 'catatan_pimpinan_1')) {
                $table->dropColumn('catatan_pimpinan_1');
            }

            if (Schema::hasColumn('disposisis', 'catatan_pimpinan_2')) {
                $table->dropColumn('catatan_pimpinan_2');
            }

            if (Schema::hasColumn('disposisis', 'catatan_admin')) {
                $table->dropColumn('catatan_admin');
            }

            if (Schema::hasColumn('disposisis', 'tujuan_role')) {
                $table->dropColumn('tujuan_role');
            }
        });

        DB::statement("ALTER TABLE disposisis MODIFY status ENUM('dikirim','disetujui','direvisi','') NOT NULL DEFAULT 'dikirim'");
    }
};
