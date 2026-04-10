<?php

namespace App\Http\Controllers;

use App\Models\DisposisiSuratKeluar;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $tahun = date('Y'); // ambil tahun sekarang
        $lembagaId = $user->lembaga_id;

        $totalSuratMasuk = SuratMasuk::where('lembaga_id', $lembagaId)->count();
        $totalSuratKeluar = SuratKeluar::where('lembaga_id', $lembagaId)->count();
        $totalBelumDisposisi = DisposisiSuratKeluar::where(function ($query) {
            $query->where('status', 'dikirim')
                ->orWhere('status', 'direvisi');
        })
            ->whereHas('suratKeluar', fn ($query) => $query->where('lembaga_id', $lembagaId))
            ->count();
        $totalPengguna = User::where('lembaga_id', $lembagaId)->count();

        // 🔹 Surat Masuk per bulan
        $suratMasukRaw = SuratMasuk::select(
            DB::raw('MONTH(tanggal_surat) as bulan'),
            DB::raw('COUNT(*) as total')
        )
            ->where('lembaga_id', $lembagaId)
            ->whereYear('tanggal_surat', $tahun)
            ->groupBy('bulan')
            ->pluck('total', 'bulan')
            ->toArray();

        // 🔹 Surat Keluar per bulan
        $suratKeluarRaw = SuratKeluar::select(
            DB::raw('MONTH(tanggal_surat) as bulan'),
            DB::raw('COUNT(*) as total')
        )
            ->where('lembaga_id', $lembagaId)
            ->whereYear('tanggal_surat', $tahun)
            ->groupBy('bulan')
            ->pluck('total', 'bulan')
            ->toArray();

        // 🔥 Pastikan 12 bulan lengkap
        $dataMasuk = [];
        $dataKeluar = [];

        for ($i = 1; $i <= 12; $i++) {
            $dataMasuk[] = $suratMasukRaw[$i] ?? 0;
            $dataKeluar[] = $suratKeluarRaw[$i] ?? 0;
        }

        if ($user->isAdmin() || $user->roleMatches(User::ROLE_USER, 'user')) {
            return view('Admin.dashboard', compact(
                'totalSuratMasuk',
                'totalSuratKeluar',
                'totalBelumDisposisi',
                'totalPengguna',
                'dataMasuk',
                'dataKeluar'
            ));
        } elseif ($user->isPimpinan()) {
            return view('Kepsek.dashboard', compact(
                'totalSuratMasuk',
                'totalSuratKeluar',
                'totalBelumDisposisi',
                'totalPengguna',
                'dataMasuk',
                'dataKeluar'
            ));
        }

        abort(403, 'Akses ditolak');
    }
}
