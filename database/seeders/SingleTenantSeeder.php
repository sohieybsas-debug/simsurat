<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SingleTenantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $lembagaId = (int) DB::table('lembagas')->insertGetId([
            'nama_lembaga' => 'Lembaga Utama',
            'kode_lembaga' => 'SIMSURAT',
            'jenjang' => 'SMA',
            'is_active' => 1,
            'nomor_surat_format' => \App\Support\SuratNumberGenerator::DEFAULT_FORMAT,
            'nomor_surat_reset' => 'yearly',
            'nomor_surat_digit' => \App\Support\SuratNumberGenerator::DEFAULT_DIGIT,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $users = [
            ['name' => 'Admin Testing', 'username' => 'admin', 'role' => 'Admin'],
            ['name' => 'Pimpinan 1 Testing', 'username' => 'pimpinan1', 'role' => 'Pimpinan 1'],
            ['name' => 'Pimpinan 2 Testing', 'username' => 'pimpinan2', 'role' => 'Pimpinan 2'],
        ];

        foreach ($users as $user) {
            DB::table('users')->insert([
                'name' => $user['name'],
                'username' => $user['username'],
                'password' => Hash::make('12345678'),
                'role' => $user['role'],
                'lembaga_id' => $lembagaId,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
