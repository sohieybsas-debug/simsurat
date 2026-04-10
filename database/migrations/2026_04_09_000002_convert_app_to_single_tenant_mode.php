<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('lembagas') || ! Schema::hasTable('users')) {
            return;
        }

        $defaultLembagaId = $this->ensureSingleLembaga();

        $this->normalizeUsers($defaultLembagaId);
        $this->normalizeTableLembaga('surat_masuk', $defaultLembagaId);
        $this->normalizeTableLembaga('surat_keluar', $defaultLembagaId);
        $this->normalizeTableLembaga('surat_keluar_templates', $defaultLembagaId);

        DB::table('lembagas')
            ->where('id_lembaga', '!=', $defaultLembagaId)
            ->delete();

        $this->ensureTestingAccounts($defaultLembagaId);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Single-tenant cleanup is intentionally not reversed automatically.
    }

    private function ensureSingleLembaga(): int
    {
        $defaultLembaga = DB::table('lembagas')
            ->orderBy('id_lembaga')
            ->first();

        if ($defaultLembaga) {
            DB::table('lembagas')
                ->where('id_lembaga', $defaultLembaga->id_lembaga)
                ->update([
                    'is_active' => 1,
                    'updated_at' => now(),
                ]);

            return (int) $defaultLembaga->id_lembaga;
        }

        return (int) DB::table('lembagas')->insertGetId([
            'nama_lembaga' => 'Lembaga Utama',
            'kode_lembaga' => 'SIMSURAT',
            'jenjang' => 'SMA',
            'is_active' => 1,
            'nomor_surat_format' => 'NJ-I/{kode_lembaga}/{nomor_pad}/A.I/{bulan_pad}.{tahun}',
            'nomor_surat_reset' => 'yearly',
            'nomor_surat_digit' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function normalizeUsers(int $defaultLembagaId): void
    {
        $roleMap = [
            'super_admin' => 'Admin',
            'Super Admin' => 'Admin',
            'admin' => 'Admin',
            'kepala_sekolah' => 'Pimpinan 1',
            'Kepala Sekolah' => 'Pimpinan 1',
            'pimpinan_1' => 'Pimpinan 1',
            'pimpinan_2' => 'Pimpinan 2',
            'user' => 'User',
        ];

        foreach ($roleMap as $from => $to) {
            DB::table('users')->where('role', $from)->update(['role' => $to]);
        }

        DB::table('users')
            ->whereNull('role')
            ->update(['role' => 'User']);

        DB::table('users')->update([
            'lembaga_id' => $defaultLembagaId,
            'updated_at' => now(),
        ]);
    }

    private function normalizeTableLembaga(string $table, int $defaultLembagaId): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'lembaga_id')) {
            return;
        }

        DB::table($table)->update([
            'lembaga_id' => $defaultLembagaId,
        ]);
    }

    private function ensureTestingAccounts(int $defaultLembagaId): void
    {
        $accounts = [
            [
                'name' => 'Admin Testing',
                'username' => 'admin',
                'role' => 'Admin',
            ],
            [
                'name' => 'Pimpinan 1 Testing',
                'username' => 'pimpinan1',
                'role' => 'Pimpinan 1',
            ],
            [
                'name' => 'Pimpinan 2 Testing',
                'username' => 'pimpinan2',
                'role' => 'Pimpinan 2',
            ],
        ];

        foreach ($accounts as $account) {
            $existingId = DB::table('users')
                ->where('username', $account['username'])
                ->value('id');

            $payload = [
                'name' => $account['name'],
                'username' => $account['username'],
                'password' => Hash::make('12345678'),
                'role' => $account['role'],
                'lembaga_id' => $defaultLembagaId,
                'is_active' => 1,
                'updated_at' => now(),
            ];

            if ($existingId) {
                DB::table('users')->where('id', $existingId)->update($payload);
                continue;
            }

            $payload['created_at'] = now();
            DB::table('users')->insert($payload);
        }
    }
};
