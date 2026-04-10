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
        if (! Schema::hasColumn('users', 'role')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 50)->default('Admin')->change();
        });

        $roleMap = [
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'user' => 'User',
            'kepala_sekolah' => 'Pimpinan 1',
            'Kepala Sekolah' => 'Pimpinan 1',
            'pimpinan_1' => 'Pimpinan 1',
            'pimpinan_2' => 'Pimpinan 2',
        ];

        foreach ($roleMap as $from => $to) {
            DB::table('users')->where('role', $from)->update(['role' => $to]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            return;
        }

        $roleMap = [
            'Super Admin' => 'super_admin',
            'Admin' => 'admin',
            'User' => 'user',
            'Pimpinan 1' => 'Kepala Sekolah',
            'Pimpinan 2' => 'Kepala Sekolah',
        ];

        foreach ($roleMap as $from => $to) {
            DB::table('users')->where('role', $from)->update(['role' => $to]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 50)->default('admin')->change();
        });
    }
};
