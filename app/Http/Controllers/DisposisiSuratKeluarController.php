<?php

namespace App\Http\Controllers;

use App\Models\DisposisiSuratKeluar;
use App\Models\SuratKeluar;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DisposisiSuratKeluarController extends Controller
{
    public function kirim(Request $request, $suratId)
    {
        $request->validate([
            'ke_user_id' => 'required|exists:users,id',
            'catatan'    => 'nullable|string'
        ]);

        $surat = SuratKeluar::findOrFail($suratId);

        // simpan disposisi
        DisposisiSuratKeluar::create([
            'surat_keluar_id' => $surat->id,
            'dari_user_id'    => Auth::id(),
            'ke_user_id'      => $request->ke_user_id,
            'catatan'         => $request->catatan,
            'status'          => 'dikirim',
        ]);

        // update status surat
        $surat->update([
            'status' => 'menunggu_persetujuan'
        ]);

        return redirect()->back()->with('success', 'Surat berhasil dikirim ke pimpinan');
    }

    public function inbox()
    {
        $disposisi = DisposisiSuratKeluar::with('surat')
            ->where('ke_role', Auth::id())
            ->latest()
            ->get();

        return view('Disposisi.disposisiKeluar', compact('disposisi'));
    }

    public function inboxKepsek()
    {
        $disposisi = DisposisiSuratKeluar::with([
            'suratKeluar',
            'dariUser'
        ])
            ->where('ke_user_id', Auth::id())
            ->where('status', 'dikirim')
            ->latest()
            ->get();

        return view('kepsek.inbox', compact('disposisi'));
    }


    public function setujui(Request $request, $id)
    {
        $request->validate([
            'catatan' => 'nullable|string'
        ]);

        $disposisi = DisposisiSuratKeluar::findOrFail($id);

        // update disposisi
        $disposisi->update([
            'status'  => 'disetujui',
            'catatan' => $request->catatan
        ]);

        // update surat
        $disposisi->surat->update([
            'status' => 'disetujui'
        ]);

        return redirect()->back()->with('success', 'Surat disetujui');
    }

    public function revisi(Request $request, $id)
    {
        $request->validate([
            'catatan' => 'required|string'
        ]);

        $disposisi = DisposisiSuratKeluar::findOrFail($id);

        // update disposisi
        $disposisi->update([
            'status'  => 'direvisi',
            'catatan' => $request->catatan
        ]);

        // update surat
        $disposisi->surat->update([
            'status' => 'direvisi'
        ]);

        return redirect()->back()->with('warning', 'Surat dikembalikan untuk revisi');
    }
}
