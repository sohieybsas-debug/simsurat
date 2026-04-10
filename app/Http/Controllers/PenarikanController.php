<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Penarikan;
use App\Support\IndonesianCurrencyFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class PenarikanController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $penarikan = Penarikan::query()
            ->with(['disposisiPenarikan.approvedBy', 'disposisiPenarikan.approvedByPimpinan2', 'disposisiPenarikan.keUser'])
            ->latest('id')
            ->get();

        $pimpinanUsers = User::where('lembaga_id', $user->lembaga_id)
            ->get()
            ->filter(fn (User $item) => $item->isPimpinan())
            ->sortBy(fn (User $item) => $item->dispositionPriority())
            ->values();

        return view('Penarikan.index', compact('penarikan', 'pimpinanUsers'));
    }

    public function store(Request $request): RedirectResponse
    {
        Penarikan::create($this->validatedPayload($request));

        return redirect()
            ->route('Penarikan.index')
            ->with('success', 'Data penarikan berhasil ditambahkan.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $penarikan = Penarikan::findOrFail($id);
        $hasDisposition = $penarikan->disposisiPenarikan()->exists();

        if ($hasDisposition && ! optional($penarikan->disposisiPenarikan)->isReturnedToAdmin()) {
            return redirect()
                ->route('Penarikan.index')
                ->with('error', 'Data penarikan yang sedang atau sudah diproses disposisi tidak bisa diedit.');
        }

        $oldProof = $penarikan->bukti_penarikan;
        $penarikan->update($this->validatedPayload($request, $penarikan));

        if ($request->hasFile('bukti_penarikan') && $oldProof && $oldProof !== $penarikan->bukti_penarikan) {
            $this->deleteBuktiPenarikanFile($oldProof);
        }

        return redirect()
            ->route('Penarikan.index')
            ->with('success', 'Data penarikan berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $penarikan = Penarikan::findOrFail($id);

        if ($penarikan->disposisiPenarikan()->exists()) {
            return redirect()
                ->route('Penarikan.index')
                ->with('error', 'Data penarikan yang sudah memiliki disposisi tidak bisa dihapus.');
        }

        $proof = $penarikan->bukti_penarikan;
        $penarikan->delete();
        $this->deleteBuktiPenarikanFile($proof);

        return redirect()
            ->route('Penarikan.index')
            ->with('success', 'Data penarikan berhasil dihapus.');
    }

    private function validatedPayload(Request $request, ?Penarikan $existing = null): array
    {
        $validated = $request->validate([
            'penarikan' => ['required', 'string', 'max:255'],
            'jenis_bank' => ['required', 'string', 'max:255'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'terhitung' => ['nullable', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'bukti_penarikan' => [$existing ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $validated['penarikan'] = trim($validated['penarikan']);
        $validated['jenis_bank'] = trim($validated['jenis_bank']);
        $validated['terhitung'] = IndonesianCurrencyFormatter::terbilangFromDecimal($validated['nominal']);

        if ($request->hasFile('bukti_penarikan')) {
            $validated['bukti_penarikan'] = $this->storeBuktiPenarikan($request->file('bukti_penarikan'));
        } elseif ($existing) {
            $validated['bukti_penarikan'] = $existing->bukti_penarikan;
        }

        return $validated;
    }

    private function storeBuktiPenarikan($file): string
    {
        $uploadPath = public_path('uploads/penarikan_bukti');

        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true) && ! is_dir($uploadPath)) {
            throw new RuntimeException('Folder upload bukti penarikan tidak dapat dibuat.');
        }

        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = strtolower($file->getClientOriginalExtension());
        $storedFileName = time() . '_' . Str::slug($originalName) . '.' . $extension;

        $file->move($uploadPath, $storedFileName);

        return $storedFileName;
    }

    private function deleteBuktiPenarikanFile(?string $fileName): void
    {
        if (! $fileName) {
            return;
        }

        $path = public_path('uploads/penarikan_bukti/' . $fileName);
        if (file_exists($path)) {
            @unlink($path);
        }
    }
}
