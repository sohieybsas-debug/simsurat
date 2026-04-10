<?php

namespace App\Http\Controllers;

use App\Models\Lembaga;
use App\Support\SuratNumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LembagaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $lembagas = Lembaga::all();
        return view('Lembaga.Lembaga', compact('lembagas'));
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
            'nama_lembaga' => 'required|string|max:100',
            'kode_lembaga' => 'nullable|string|max:50',
            'jenjang' => 'required|string|max:50',
            'nomor_surat_format' => 'nullable|string|max:255',
            'nomor_surat_reset' => 'required|in:never,yearly,monthly',
            'nomor_surat_digit' => 'required|integer|min:1|max:10',
        ]);

        $this->validateNumberFormat($validated['nomor_surat_format'] ?? null);

        Lembaga::create([
            'nama_lembaga' => $validated['nama_lembaga'],
            'kode_lembaga' => $validated['kode_lembaga'] ?? null,
            'jenjang' => $validated['jenjang'],
            'is_active' => true,
            'nomor_surat_format' => $validated['nomor_surat_format'] ?: SuratNumberGenerator::DEFAULT_FORMAT,
            'nomor_surat_reset' => $validated['nomor_surat_reset'],
            'nomor_surat_digit' => $validated['nomor_surat_digit'],
        ]);

        return redirect()->route('lembaga.index')->with('success', 'Lembaga berhasil ditambahkan.');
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
        $lembaga = Lembaga::findOrFail($id);

        $validated = $request->validate([
            'nama_lembaga' => 'required|string|max:100',
            'kode_lembaga' => 'nullable|string|max:50',
            'jenjang' => 'required|string|max:50',
            'nomor_surat_format' => 'nullable|string|max:255',
            'nomor_surat_reset' => 'required|in:never,yearly,monthly',
            'nomor_surat_digit' => 'required|integer|min:1|max:10',
        ]);

        $this->validateNumberFormat($validated['nomor_surat_format'] ?? null);

        $lembaga->update([
            'nama_lembaga' => $validated['nama_lembaga'],
            'kode_lembaga' => $validated['kode_lembaga'] ?? null,
            'jenjang' => $validated['jenjang'],
            'nomor_surat_format' => $validated['nomor_surat_format'] ?: SuratNumberGenerator::DEFAULT_FORMAT,
            'nomor_surat_reset' => $validated['nomor_surat_reset'],
            'nomor_surat_digit' => $validated['nomor_surat_digit'],
        ]);

        return redirect()->route('lembaga.index')->with('success', 'Lembaga berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $lembaga = Lembaga::findOrFail($id);
        $lembaga->delete();
        return redirect()->route('lembaga.index')->with('success', 'Lembaga berhasil dihapus.');
    }

    public function nonaktif($id)
    {
        Lembaga::findOrFail($id)->update(['is_active' => false]);
        return back()->with('success', 'Lembaga dinonaktifkan');
    }

    public function aktif($id)
    {
        Lembaga::findOrFail($id)->update(['is_active' => true]);
        return back()->with('success', 'Lembaga diaktifkan');
    }

    private function validateNumberFormat(?string $format): void
    {
        $format = trim((string) ($format ?: SuratNumberGenerator::DEFAULT_FORMAT));

        if (! str_contains($format, '{nomor}') && ! str_contains($format, '{nomor_pad}')) {
            throw ValidationException::withMessages([
                'nomor_surat_format' => 'Format nomor surat wajib mengandung token {nomor} atau {nomor_pad}.',
            ]);
        }
    }
}
