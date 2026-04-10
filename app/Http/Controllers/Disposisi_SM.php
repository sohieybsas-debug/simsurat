<?php

namespace App\Http\Controllers;

use App\Models\DisposisiSuratMasuk;
use App\Models\User;
use App\Support\SuratMasukDispositionDocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class Disposisi_SM extends Controller
{
    public function __construct(
        private readonly SuratMasukDispositionDocumentService $documentService
    ) {
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = DisposisiSuratMasuk::query()
            ->whereHas('suratMasuk')
            ->with([
                'suratMasuk.lembaga',
                'dariUser.lembaga',
                'keUser',
                'approvedBy',
                'approvedByPimpinan2',
            ]);

        if ($user->isPimpinan2()) {
            $disposisi = $query
                ->where(function ($builder) use ($user) {
                    $builder
                        ->where('ke_user_id', $user->id)
                        ->orWhere(function ($historyQuery) use ($user) {
                            $historyQuery
                                ->whereIn('tujuan_role', [User::ROLE_PIMPINAN_2, 'pimpinan_2'])
                                ->whereHas('suratMasuk', function ($suratQuery) use ($user) {
                                    $suratQuery->where('lembaga_id', $user->lembaga_id);
                                });
                        });
                })
                ->latest('id_disposisi')
                ->get();
        } elseif ($user->isPimpinan()) {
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

        return view('DisposisiSM.disposisiMasuk', compact('disposisi'));
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Hanya admin yang boleh mengirim disposisi surat masuk.');
        }

        $validated = $request->validate([
            'surat_masuk_id' => ['required', 'exists:surat_masuk,id_sm'],
            'ke_user_id' => ['required', 'exists:users,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetUser = $this->resolveTargetPimpinan((int) $validated['ke_user_id']);
        $oldGeneratedFile = DisposisiSuratMasuk::where('surat_masuk_id', $validated['surat_masuk_id'])->value('file_disposisi_final');

        DisposisiSuratMasuk::updateOrCreate(
            ['surat_masuk_id' => $validated['surat_masuk_id']],
            $this->buildSubmissionPayload($targetUser, $validated['catatan'] ?? null)
        );

        $this->documentService->deleteGeneratedFile($oldGeneratedFile);

        return redirect()->route('Disposisi_SM.index')->with('success', 'Surat masuk berhasil dikirim ke pimpinan tujuan.');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        //
    }

    public function update(Request $request, string $id)
    {
        //
    }

    public function destroy(string $id)
    {
        //
    }

    public function setujui(Request $request, $id_disposisi)
    {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiSuratMasuk::with(['suratMasuk', 'approvedBy', 'approvedByPimpinan2'])->findOrFail($id_disposisi);
        $this->ensureAssignedToCurrentUser($disposisi);

        if (Auth::user()->isPimpinan2()) {
            $oldGeneratedFile = $disposisi->file_disposisi_final;
            $newGeneratedFile = null;
            $warning = null;
            $catatan = $this->cleanNullableText($validated['catatan'] ?? null);
            $catatanPimpinan2 = $catatan ?? $disposisi->catatan_pimpinan_2;
            $catatanAktif = $catatanPimpinan2 ?? $disposisi->catatan;

            DB::transaction(function () use ($disposisi, $catatanAktif, $catatanPimpinan2) {
                $disposisi->update([
                    'status' => DisposisiSuratMasuk::STATUS_DISETUJUI_PIMPINAN_2,
                    'catatan' => $catatanAktif,
                    'catatan_pimpinan_2' => $catatanPimpinan2,
                    'approved_pimpinan_2_by_user_id' => Auth::id(),
                    'approved_pimpinan_2_at' => now(),
                    'approval_qr_token_pimpinan_2' => (string) Str::uuid(),
                    'approved_by_user_id' => null,
                    'approved_at' => null,
                    'approval_qr_token' => null,
                ]);
            });

            try {
                $disposisi->refresh();
                $newGeneratedFile = $this->documentService->generateFinalDocument($disposisi);
                $disposisi->update([
                    'file_disposisi_final' => $newGeneratedFile,
                ]);
            } catch (Throwable $exception) {
                $disposisi->update([
                    'file_disposisi_final' => null,
                ]);

                $warning = ' Persetujuan Pimpinan 2 tersimpan, tetapi file disposisi belum berhasil dibuat otomatis.';
            }

            if ($oldGeneratedFile && $oldGeneratedFile !== $newGeneratedFile) {
                $this->documentService->deleteGeneratedFile($oldGeneratedFile);
            }

            $message = $newGeneratedFile
                ? 'Disposisi disetujui Pimpinan 2 dan PDF disposisi dengan QR Pimpinan 2 berhasil dibuat.'
                : 'Disposisi disetujui Pimpinan 2 dan QR verifikasi Pimpinan 2 berhasil dibuat.';

            return back()->with('success', $message . $warning . ' Gunakan tombol Ajukan untuk meneruskan ke Pimpinan 1.');
        }

        if (! Auth::user()->isPimpinan1() && ! Auth::user()->roleMatches(User::ROLE_KEPALA_SEKOLAH, 'kepala_sekolah')) {
            abort(403, 'Anda tidak berwenang menyetujui disposisi ini.');
        }

        $oldGeneratedFile = $disposisi->file_disposisi_final;
        $newGeneratedFile = null;
        $warning = null;
        $catatan = $this->cleanNullableText($validated['catatan'] ?? null);
        $legacyPimpinan2Approval = $this->buildLegacyPimpinan2ApprovalSeed($disposisi);

        DB::transaction(function () use ($disposisi, $catatan, $legacyPimpinan2Approval) {
            $disposisi->update(array_merge([
                'status' => DisposisiSuratMasuk::STATUS_DISETUJUI_FINAL,
                'catatan' => $catatan,
                'catatan_pimpinan_1' => $catatan,
                'approved_by_user_id' => Auth::id(),
                'approved_at' => now(),
                'approval_qr_token' => (string) Str::uuid(),
            ], $legacyPimpinan2Approval));
        });

        try {
            $disposisi->refresh();
            $newGeneratedFile = $this->documentService->generateFinalDocument($disposisi);
            $disposisi->update([
                'file_disposisi_final' => $newGeneratedFile,
            ]);
        } catch (Throwable $exception) {
            $disposisi->update([
                'file_disposisi_final' => null,
            ]);

            $warning = ' Persetujuan tersimpan, tetapi file disposisi final belum berhasil dibuat otomatis.';
        }

        if ($oldGeneratedFile && $oldGeneratedFile !== $newGeneratedFile) {
            $this->documentService->deleteGeneratedFile($oldGeneratedFile);
        }

        $message = $newGeneratedFile
            ? 'Disposisi disetujui final dan file gabungan surat masuk + lembar disposisi berhasil dibuat.'
            : 'Disposisi disetujui final dan QR verifikasi berhasil dibuat.';

        return back()->with('success', $message . $warning);
    }

    public function ajukan(Request $request, $id_disposisi)
    {
        if (! Auth::user()->isPimpinan2()) {
            abort(403, 'Hanya Pimpinan 2 yang boleh mengajukan disposisi ke Pimpinan 1.');
        }

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiSuratMasuk::findOrFail($id_disposisi);
        $this->ensureAssignedToCurrentUser($disposisi);

        if (! $disposisi->canBeSubmittedToPimpinan1()) {
            return back()->with('error', 'Disposisi ini sudah tidak bisa diajukan lagi ke Pimpinan 1.');
        }

        $pimpinan1 = $this->findPimpinan1(Auth::user()->lembaga_id);

        if (! $pimpinan1) {
            return back()->with('error', 'Pimpinan 1 belum tersedia, jadi disposisi belum bisa diajukan.');
        }

        $catatanBaru = $this->cleanNullableText($validated['catatan'] ?? null);
        $catatanPimpinan2 = $catatanBaru ?? $disposisi->catatan_pimpinan_2;
        $catatanAktif = $catatanPimpinan2 ?? $disposisi->catatan;

        $disposisi->update([
            'ke_user_id' => $pimpinan1->id,
            'status' => DisposisiSuratMasuk::STATUS_DITERUSKAN_KE_PIMPINAN_1,
            'catatan' => $catatanAktif,
            'catatan_pimpinan_2' => $catatanPimpinan2,
        ]);

        return back()->with('success', 'Surat berhasil diajukan ke Pimpinan 1 dan tetap tersimpan di riwayat Pimpinan 2.');
    }

    public function revisi(Request $request, $id_disposisi)
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiSuratMasuk::findOrFail($id_disposisi);
        $this->ensureAssignedToCurrentUser($disposisi);

        if (! Auth::user()->isPimpinan2()) {
            abort(403, 'Revisi hanya bisa dilakukan oleh Pimpinan 2.');
        }

        $oldGeneratedFile = $disposisi->file_disposisi_final;
        $catatan = trim((string) $validated['catatan']);

        DB::transaction(function () use ($disposisi, $catatan) {
            $disposisi->update([
                'ke_user_id' => $disposisi->dari_user_id,
                'status' => DisposisiSuratMasuk::STATUS_DIREVISI_PIMPINAN_2,
                'catatan' => $catatan,
                'catatan_pimpinan_2' => $catatan,
                'approved_pimpinan_2_by_user_id' => null,
                'approved_pimpinan_2_at' => null,
                'approval_qr_token_pimpinan_2' => null,
                'approved_by_user_id' => null,
                'approved_at' => null,
                'approval_qr_token' => null,
                'file_disposisi_final' => null,
            ]);
        });

        $this->documentService->deleteGeneratedFile($oldGeneratedFile);

        return back()->with('success', 'Surat dikembalikan ke admin untuk revisi oleh Pimpinan 2.');
    }

    public function tolak(Request $request, $id_disposisi)
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiSuratMasuk::findOrFail($id_disposisi);
        $this->ensureAssignedToCurrentUser($disposisi);

        $oldGeneratedFile = $disposisi->file_disposisi_final;
        $catatan = trim((string) $validated['catatan']);

        DB::transaction(function () use ($disposisi, $catatan) {
            if (Auth::user()->isPimpinan2()) {
                $disposisi->update([
                    'status' => DisposisiSuratMasuk::STATUS_DITOLAK_PIMPINAN_2,
                    'catatan_pimpinan_2' => $catatan,
                ]);
            } else {
                $disposisi->update([
                    'status' => DisposisiSuratMasuk::STATUS_DITOLAK_PIMPINAN_1,
                    'catatan_pimpinan_1' => $catatan,
                ]);
            }

            $disposisi->update([
                'ke_user_id' => $disposisi->dari_user_id,
                'catatan' => $catatan,
                'approved_pimpinan_2_by_user_id' => null,
                'approved_pimpinan_2_at' => null,
                'approval_qr_token_pimpinan_2' => null,
                'approved_by_user_id' => null,
                'approved_at' => null,
                'approval_qr_token' => null,
                'file_disposisi_final' => null,
            ]);
        });

        $this->documentService->deleteGeneratedFile($oldGeneratedFile);

        return back()->with('success', 'Disposisi ditolak dan catatan sudah dikirim kembali ke admin.');
    }

    public function kirimUlang(Request $request, $id_sm)
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Hanya admin yang boleh mengajukan ulang disposisi surat masuk.');
        }

        $validated = $request->validate([
            'ke_user_id' => ['required', 'exists:users,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiSuratMasuk::where('surat_masuk_id', $id_sm)->first();
        if (! $disposisi) {
            return back()->with('error', 'Disposisi tidak ditemukan.');
        }

        if ((int) $disposisi->dari_user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berwenang mengirim ulang disposisi ini.');
        }

        $targetUser = $this->resolveTargetPimpinan((int) $validated['ke_user_id']);
        $oldGeneratedFile = $disposisi->file_disposisi_final;

        $disposisi->update($this->buildSubmissionPayload($targetUser, $validated['catatan'] ?? null));
        $this->documentService->deleteGeneratedFile($oldGeneratedFile);

        return back()->with('success', 'Disposisi surat masuk berhasil diajukan kembali.');
    }

    public function verifyApproval(string $token)
    {
        $disposisi = DisposisiSuratMasuk::with(['suratMasuk.lembaga', 'approvedBy', 'approvedByPimpinan2', 'dariUser'])
            ->where('approval_qr_token', $token)
            ->first();
        $approvalStage = 'pimpinan_1';

        if (! $disposisi) {
            $disposisi = DisposisiSuratMasuk::with(['suratMasuk.lembaga', 'approvedBy', 'approvedByPimpinan2', 'dariUser'])
                ->where('approval_qr_token_pimpinan_2', $token)
                ->firstOrFail();
            $approvalStage = 'pimpinan_2';
        }

        if ($approvalStage === 'pimpinan_1' && ! $disposisi->hasPimpinan1Approval()) {
            abort(404);
        }

        if ($approvalStage === 'pimpinan_2' && ! $disposisi->hasPimpinan2Approval()) {
            abort(404);
        }

        return view('DisposisiSM.verifikasi_disposisi', compact('disposisi', 'approvalStage'));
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

    private function buildSubmissionPayload(User $targetUser, ?string $catatan): array
    {
        $cleanNote = $this->cleanNullableText($catatan);
        $targetRole = $targetUser->isPimpinan2()
            ? User::ROLE_PIMPINAN_2
            : User::ROLE_PIMPINAN_1;

        return [
            'dari_user_id' => Auth::id(),
            'ke_user_id' => $targetUser->id,
            'tujuan_role' => $targetRole,
            'status' => $targetRole === User::ROLE_PIMPINAN_2
                ? DisposisiSuratMasuk::STATUS_DIKIRIM_KE_PIMPINAN_2
                : DisposisiSuratMasuk::STATUS_DIKIRIM_KE_PIMPINAN_1,
            'catatan' => $cleanNote,
            'catatan_admin' => $cleanNote,
            'catatan_pimpinan_2' => null,
            'catatan_pimpinan_1' => null,
            'approved_pimpinan_2_by_user_id' => null,
            'approved_pimpinan_2_at' => null,
            'approval_qr_token_pimpinan_2' => null,
            'approved_by_user_id' => null,
            'approved_at' => null,
            'approval_qr_token' => null,
            'file_disposisi_final' => null,
        ];
    }

    private function findPimpinan1(?int $lembagaId): ?User
    {
        if (! $lembagaId) {
            return null;
        }

        return User::query()
            ->where('lembaga_id', $lembagaId)
            ->get()
            ->first(fn (User $user) => $user->isPimpinan1() || $user->roleMatches(User::ROLE_KEPALA_SEKOLAH, 'kepala_sekolah'));
    }

    private function findPimpinan2(?int $lembagaId): ?User
    {
        if (! $lembagaId) {
            return null;
        }

        return User::query()
            ->where('lembaga_id', $lembagaId)
            ->get()
            ->first(fn (User $user) => $user->isPimpinan2());
    }

    private function buildLegacyPimpinan2ApprovalSeed(DisposisiSuratMasuk $disposisi): array
    {
        if ($disposisi->hasPimpinan2Approval() || $disposisi->status !== DisposisiSuratMasuk::STATUS_DITERUSKAN_KE_PIMPINAN_1) {
            return [];
        }

        $pimpinan2 = $this->findPimpinan2($disposisi->suratMasuk?->lembaga_id);
        if (! $pimpinan2) {
            return [];
        }

        return [
            'approved_pimpinan_2_by_user_id' => $pimpinan2->id,
            'approved_pimpinan_2_at' => $disposisi->updated_at ?: now(),
            'approval_qr_token_pimpinan_2' => (string) Str::uuid(),
        ];
    }

    private function ensureAssignedToCurrentUser(DisposisiSuratMasuk $disposisi): void
    {
        if ((int) $disposisi->ke_user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berwenang memproses disposisi ini.');
        }
    }

    private function cleanNullableText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
