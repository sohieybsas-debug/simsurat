<?php

namespace App\Http\Controllers;

use App\Notifications\RevisiDisposisiNotification;
use App\Models\DisposisiSuratKeluar;
use App\Models\User;
use App\Support\SuratApprovalStampService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class Disposisi_SKController extends Controller
{
    public function __construct(
        private readonly SuratApprovalStampService $approvalStampService
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = DisposisiSuratKeluar::with(['suratKeluar.lembaga', 'suratKeluar.approvedBy', 'dariUser.lembaga', 'keUser.lembaga']);

        if ($user->isPimpinan()) {

            $disposisi = $query
                ->where('ke_user_id', $user->id)
                ->latest('id_disposisi')
                ->get();
        } else {
            $disposisi = $query
                ->where('dari_user_id', $user->id)
                ->latest('id_disposisi')
                ->get();
        }

        return view('Disposisi.disposisiKeluar', compact('disposisi'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'surat_keluar_id' => ['required', 'exists:surat_keluar,id_sk'],
            'ke_user_id' => ['required', 'exists:users,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetUser = $this->resolveTargetPimpinan((int) $validated['ke_user_id']);

        DisposisiSuratKeluar::updateOrCreate(
            ['surat_keluar_id' => $validated['surat_keluar_id']],
            [
                'dari_user_id' => Auth::id(),
                'ke_user_id' => $targetUser->id,
                'catatan' => $request->filled('catatan') ? trim((string) $request->catatan) : null,
                'status' => 'dikirim',
            ]
        );

        return redirect()->route('Disposisi_SK.index')->with('success', 'Surat berhasil dikirim ke ' . $targetUser->role . ' - ' . $targetUser->name . '.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiSuratKeluar::findOrFail($id);

        $disposisi->update([
            'status' => 'dikirim',
            'catatan' => $request->filled('catatan') ? trim((string) $request->catatan) : null,
        ]);

        return redirect()->route('Disposisi_SK.index')->with('success', 'Surat dikembalikan untuk disetujui kembali');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function setujui($id_disposisi)
    {
        $disposisi = DisposisiSuratKeluar::with('suratKeluar')->findOrFail($id_disposisi);
        $oldSignedFile = $disposisi->suratKeluar?->file_surat_signed;
        $newSignedFile = null;
        $stampWarning = null;

        if ((int) $disposisi->ke_user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berwenang menyetujui surat ini.');
        }

        if (! $disposisi->suratKeluar) {
            return back()->with('error', 'Surat keluar untuk disposisi ini tidak ditemukan.');
        }

        DB::transaction(function () use ($disposisi) {
            $disposisi->update([
                'status' => 'disetujui',
            ]);

            $disposisi->suratKeluar->update([
                'approved_by_user_id' => Auth::id(),
                'approved_at' => now(),
                'approval_qr_token' => (string) Str::uuid(),
            ]);
        });

        try {
            $disposisi->suratKeluar->refresh();
            $newSignedFile = $this->approvalStampService->generateSignedFile($disposisi->suratKeluar);

            $disposisi->suratKeluar->update([
                'file_surat_signed' => $newSignedFile,
            ]);
        } catch (Throwable $exception) {
            $disposisi->suratKeluar->update([
                'file_surat_signed' => null,
            ]);

            $stampWarning = ' Persetujuan tetap disimpan, tetapi file print final belum berhasil dibuat otomatis.';
        }

        if ($oldSignedFile && $oldSignedFile !== $newSignedFile) {
            $this->approvalStampService->deleteSignedFile($oldSignedFile);
        }

        $message = $newSignedFile
            ? 'Surat disetujui, QR tanda tangan ditempel ke file surat, dan file siap diprint.'
            : 'Surat disetujui dan QR verifikasi berhasil dibuat.';

        return back()->with('success', $message . $stampWarning);
    }

    public function revisi(Request $request, $id_disposisi)
    {
        $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiSuratKeluar::with('suratKeluar')->findOrFail($id_disposisi);
        $oldSignedFile = $disposisi->suratKeluar?->file_surat_signed;

        if ((int) $disposisi->ke_user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berwenang merevisi surat ini.');
        }

        if (! $disposisi->suratKeluar) {
            return back()->with('error', 'Surat keluar untuk disposisi ini tidak ditemukan.');
        }

        DB::transaction(function () use ($disposisi, $request) {
            $disposisi->update([
                'status' => 'direvisi',
                'catatan' => trim((string) $request->catatan),
            ]);

            $disposisi->suratKeluar->update([
                'approved_by_user_id' => null,
                'approved_at' => null,
                'approval_qr_token' => null,
                'file_surat_signed' => null,
            ]);
        });

        $this->approvalStampService->deleteSignedFile($oldSignedFile);

        // Cari admin yang mengirim
        $admin = User::find($disposisi->dari_user_id);

        if ($admin) {
            $admin->notify(new RevisiDisposisiNotification($disposisi));
        }

        return back()->with('success', 'Surat dikembalikan untuk revisi');
    }

    public function kirimUlang(Request $request, $id_sk)
    {
        $validated = $request->validate([
            'ke_user_id' => ['required', 'exists:users,id'],
        ]);

        $disposisi = DisposisiSuratKeluar::with('suratKeluar')
            ->where('surat_keluar_id', $id_sk)
            ->first();
        $oldSignedFile = $disposisi?->suratKeluar?->file_surat_signed;

        if (! $disposisi) {
            return back()->with('error', 'Disposisi tidak ditemukan');
        }

        if ((int) $disposisi->dari_user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berwenang mengirim ulang disposisi ini.');
        }

        $targetUser = $this->resolveTargetPimpinan((int) $validated['ke_user_id']);

        DB::transaction(function () use ($disposisi, $targetUser) {
            $disposisi->update([
                'ke_user_id' => $targetUser->id,
                'status' => 'dikirim',
                'catatan' => null,
            ]);

            if ($disposisi->suratKeluar) {
                $disposisi->suratKeluar->update([
                    'approved_by_user_id' => null,
                    'approved_at' => null,
                    'approval_qr_token' => null,
                    'file_surat_signed' => null,
                ]);
            }
        });

        $this->approvalStampService->deleteSignedFile($oldSignedFile);

        return back()->with('success', 'Surat berhasil dikirim ulang ke ' . $targetUser->role . ' - ' . $targetUser->name . '.');
    }

    private function resolveTargetPimpinan(int $userId): User
    {
        $targetUser = User::where('id', $userId)
            ->where('lembaga_id', Auth::user()->lembaga_id)
            ->firstOrFail();

        if (! $targetUser->isPimpinan()) {
            abort(422, 'Tujuan disposisi harus Pimpinan 1 atau Pimpinan 2.');
        }

        return $targetUser;
    }
}
