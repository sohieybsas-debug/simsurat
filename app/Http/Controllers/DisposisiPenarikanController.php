<?php

namespace App\Http\Controllers;

use App\Models\DisposisiPenarikan;
use App\Models\User;
use App\Support\PenarikanDispositionDocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class DisposisiPenarikanController extends Controller
{
    public function __construct(
        private readonly PenarikanDispositionDocumentService $documentService
    ) {
    }

    public function index()
    {
        $user = Auth::user();
        $query = DisposisiPenarikan::query()
            ->whereHas('penarikan')
            ->with([
                'penarikan',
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
                                ->whereHas('dariUser', function ($userQuery) use ($user) {
                                    $userQuery->where('lembaga_id', $user->lembaga_id);
                                });
                        });
                })
                ->latest('id')
                ->get();
        } elseif ($user->isPimpinan()) {
            $disposisi = $query
                ->where('ke_user_id', $user->id)
                ->latest('id')
                ->get();
        } else {
            $disposisi = $query
                ->where('dari_user_id', $user->id)
                ->latest('id')
                ->get();
        }

        return view('DisposisiPenarikan.index', compact('disposisi'));
    }

    public function store(Request $request)
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Hanya admin yang boleh mengirim disposisi penarikan.');
        }

        $validated = $request->validate([
            'penarikan_id' => ['required', 'exists:penarikan,id'],
            'ke_user_id' => ['required', 'exists:users,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $targetUser = $this->resolveTargetPimpinan((int) $validated['ke_user_id']);
        $oldGeneratedFile = DisposisiPenarikan::where('penarikan_id', $validated['penarikan_id'])->value('file_disposisi_final');

        DisposisiPenarikan::updateOrCreate(
            ['penarikan_id' => $validated['penarikan_id']],
            $this->buildSubmissionPayload($targetUser, $validated['catatan'] ?? null)
        );

        $this->documentService->deleteGeneratedFile($oldGeneratedFile);

        return redirect()->route('DisposisiPenarikan.index')->with('success', 'Penarikan berhasil dikirim ke pimpinan tujuan.');
    }

    public function setujui(Request $request, string $id)
    {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiPenarikan::with(['penarikan', 'approvedBy', 'approvedByPimpinan2'])->findOrFail($id);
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
                    'status' => DisposisiPenarikan::STATUS_DISETUJUI_PIMPINAN_2,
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
            } catch (Throwable) {
                $disposisi->update([
                    'file_disposisi_final' => null,
                ]);

                $warning = ' Persetujuan Pimpinan 2 tersimpan, tetapi file disposisi penarikan belum berhasil dibuat otomatis.';
            }

            if ($oldGeneratedFile && $oldGeneratedFile !== $newGeneratedFile) {
                $this->documentService->deleteGeneratedFile($oldGeneratedFile);
            }

            $message = $newGeneratedFile
                ? 'Disposisi penarikan disetujui Pimpinan 2 dan dokumen template dengan QR Pimpinan 2 berhasil dibuat.'
                : 'Disposisi penarikan disetujui Pimpinan 2 dan QR verifikasi berhasil dibuat.';

            return back()->with('success', $message . $warning . ' Gunakan tombol Ajukan untuk meneruskan ke Pimpinan 1.');
        }

        if (! Auth::user()->isPimpinan1() && ! Auth::user()->roleMatches(User::ROLE_KEPALA_SEKOLAH, 'kepala_sekolah')) {
            abort(403, 'Anda tidak berwenang menyetujui disposisi penarikan ini.');
        }

        $oldGeneratedFile = $disposisi->file_disposisi_final;
        $newGeneratedFile = null;
        $warning = null;
        $catatan = $this->cleanNullableText($validated['catatan'] ?? null);
        $legacyPimpinan2Approval = $this->buildLegacyPimpinan2ApprovalSeed($disposisi);

        DB::transaction(function () use ($disposisi, $catatan, $legacyPimpinan2Approval) {
            $disposisi->update(array_merge([
                'status' => DisposisiPenarikan::STATUS_DISETUJUI_FINAL,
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
        } catch (Throwable) {
            $disposisi->update([
                'file_disposisi_final' => null,
            ]);

            $warning = ' Persetujuan final tersimpan, tetapi file disposisi penarikan belum berhasil dibuat otomatis.';
        }

        if ($oldGeneratedFile && $oldGeneratedFile !== $newGeneratedFile) {
            $this->documentService->deleteGeneratedFile($oldGeneratedFile);
        }

        $message = $newGeneratedFile
            ? 'Disposisi penarikan disetujui final dan output sesuai template berhasil dibuat.'
            : 'Disposisi penarikan disetujui final dan QR verifikasi berhasil dibuat.';

        return back()->with('success', $message . $warning);
    }

    public function ajukan(Request $request, string $id)
    {
        if (! Auth::user()->isPimpinan2()) {
            abort(403, 'Hanya Pimpinan 2 yang boleh mengajukan disposisi penarikan ke Pimpinan 1.');
        }

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiPenarikan::findOrFail($id);
        $this->ensureAssignedToCurrentUser($disposisi);

        if (! $disposisi->canBeSubmittedToPimpinan1()) {
            return back()->with('error', 'Disposisi penarikan ini sudah tidak bisa diajukan lagi ke Pimpinan 1.');
        }

        $pimpinan1 = $this->findPimpinan1(Auth::user()->lembaga_id);
        if (! $pimpinan1) {
            return back()->with('error', 'Pimpinan 1 belum tersedia, jadi disposisi penarikan belum bisa diajukan.');
        }

        $catatanBaru = $this->cleanNullableText($validated['catatan'] ?? null);
        $catatanPimpinan2 = $catatanBaru ?? $disposisi->catatan_pimpinan_2;
        $catatanAktif = $catatanPimpinan2 ?? $disposisi->catatan;

        $disposisi->update([
            'ke_user_id' => $pimpinan1->id,
            'status' => DisposisiPenarikan::STATUS_DITERUSKAN_KE_PIMPINAN_1,
            'catatan' => $catatanAktif,
            'catatan_pimpinan_2' => $catatanPimpinan2,
        ]);

        return back()->with('success', 'Penarikan berhasil diajukan ke Pimpinan 1 dan tetap tersimpan di riwayat Pimpinan 2.');
    }

    public function revisi(Request $request, string $id)
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiPenarikan::findOrFail($id);
        $this->ensureAssignedToCurrentUser($disposisi);

        if (! Auth::user()->isPimpinan2()) {
            abort(403, 'Revisi hanya bisa dilakukan oleh Pimpinan 2.');
        }

        $oldGeneratedFile = $disposisi->file_disposisi_final;
        $catatan = trim((string) $validated['catatan']);

        DB::transaction(function () use ($disposisi, $catatan) {
            $disposisi->update([
                'ke_user_id' => $disposisi->dari_user_id,
                'status' => DisposisiPenarikan::STATUS_DIREVISI_PIMPINAN_2,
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

        return back()->with('success', 'Penarikan dikembalikan ke admin untuk revisi oleh Pimpinan 2.');
    }

    public function tolak(Request $request, string $id)
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiPenarikan::findOrFail($id);
        $this->ensureAssignedToCurrentUser($disposisi);

        $oldGeneratedFile = $disposisi->file_disposisi_final;
        $catatan = trim((string) $validated['catatan']);

        DB::transaction(function () use ($disposisi, $catatan) {
            if (Auth::user()->isPimpinan2()) {
                $disposisi->update([
                    'status' => DisposisiPenarikan::STATUS_DITOLAK_PIMPINAN_2,
                    'catatan_pimpinan_2' => $catatan,
                ]);
            } else {
                $disposisi->update([
                    'status' => DisposisiPenarikan::STATUS_DITOLAK_PIMPINAN_1,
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

        return back()->with('success', 'Disposisi penarikan ditolak dan catatan sudah dikirim kembali ke admin.');
    }

    public function kirimUlang(Request $request, string $penarikanId)
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Hanya admin yang boleh mengajukan ulang disposisi penarikan.');
        }

        $validated = $request->validate([
            'ke_user_id' => ['required', 'exists:users,id'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $disposisi = DisposisiPenarikan::where('penarikan_id', $penarikanId)->first();
        if (! $disposisi) {
            return back()->with('error', 'Disposisi penarikan tidak ditemukan.');
        }

        if ((int) $disposisi->dari_user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berwenang mengirim ulang disposisi penarikan ini.');
        }

        $targetUser = $this->resolveTargetPimpinan((int) $validated['ke_user_id']);
        $oldGeneratedFile = $disposisi->file_disposisi_final;

        $disposisi->update($this->buildSubmissionPayload($targetUser, $validated['catatan'] ?? null));
        $this->documentService->deleteGeneratedFile($oldGeneratedFile);

        return back()->with('success', 'Disposisi penarikan berhasil diajukan kembali.');
    }

    public function verifyApproval(string $token)
    {
        $disposisi = DisposisiPenarikan::with(['penarikan', 'approvedBy', 'approvedByPimpinan2', 'dariUser'])
            ->where('approval_qr_token', $token)
            ->first();
        $approvalStage = 'pimpinan_1';

        if (! $disposisi) {
            $disposisi = DisposisiPenarikan::with(['penarikan', 'approvedBy', 'approvedByPimpinan2', 'dariUser'])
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

        return view('DisposisiPenarikan.verifikasi', compact('disposisi', 'approvalStage'));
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
                ? DisposisiPenarikan::STATUS_DIKIRIM_KE_PIMPINAN_2
                : DisposisiPenarikan::STATUS_DIKIRIM_KE_PIMPINAN_1,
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

    private function buildLegacyPimpinan2ApprovalSeed(DisposisiPenarikan $disposisi): array
    {
        if ($disposisi->hasPimpinan2Approval() || $disposisi->status !== DisposisiPenarikan::STATUS_DITERUSKAN_KE_PIMPINAN_1) {
            return [];
        }

        $pimpinan2 = $this->findPimpinan2($disposisi->dariUser?->lembaga_id);
        if (! $pimpinan2) {
            return [];
        }

        return [
            'approved_pimpinan_2_by_user_id' => $pimpinan2->id,
            'approved_pimpinan_2_at' => $disposisi->updated_at ?: now(),
            'approval_qr_token_pimpinan_2' => (string) Str::uuid(),
        ];
    }

    private function ensureAssignedToCurrentUser(DisposisiPenarikan $disposisi): void
    {
        if ((int) $disposisi->ke_user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berwenang memproses disposisi penarikan ini.');
        }
    }

    private function cleanNullableText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
