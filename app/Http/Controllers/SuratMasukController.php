<?php

namespace App\Http\Controllers;

use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SuratMasukController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $surat = SuratMasuk::with(['lembaga', 'disposisi.approvedBy', 'disposisi.approvedByPimpinan2'])
            ->where('lembaga_id', $user->lembaga_id)
            ->latest('id_sm')
            ->get();

        $pimpinanUsers = User::where('lembaga_id', $user->lembaga_id)
            ->get()
            ->filter(fn (User $item) => $item->isPimpinan())
            ->sortBy(fn (User $item) => $item->dispositionPriority())
            ->values();

        return view('SuratMasuk.surat_masuk', compact('surat', 'pimpinanUsers')); //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /*************  ✨ Windsurf Command 🌟  *************/
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'nomor_surat'   => 'required',
            'pengirim'      => 'required',
            'tanggal_surat' => 'required|date',
            'tanggal_diterima' => 'required|date',
            'pengajuan' => 'nullable|string|max:255',
            'laporan' => 'nullable|string|max:255',
            'jenis_surat' => 'nullable|string|max:255',
            'tanggal_administrasi' => 'nullable|date',
            'nomor_arsip' => 'nullable|string|max:255',
            'perihal'       => 'required',
            'file_surat'    => 'required|file|mimes:pdf,doc,docx|max:2048',
        ]);

        $fileName = $this->storeUploadedSuratMasuk($request->file('file_surat'));

        SuratMasuk::create([
            'lembaga_id'  => Auth::user()->lembaga_id,
            'nomor_surat' => $request->nomor_surat,
            'pengirim'    => $request->pengirim,
            'tanggal_surat' => $request->tanggal_surat,
            'tanggal_diterima' => $request->tanggal_diterima,
            'pengajuan' => $this->nullableTrimmedText($request->pengajuan),
            'laporan' => $this->nullableTrimmedText($request->laporan),
            'jenis_surat' => $this->nullableTrimmedText($request->jenis_surat),
            'tanggal_administrasi' => $request->tanggal_administrasi ?: $request->tanggal_surat,
            'nomor_arsip' => $this->nullableTrimmedText($request->nomor_arsip),
            'perihal'     => $request->perihal,
            'file_surat'  => $fileName,
        ]);

        return redirect()->route('SuratMasuk.index')
            ->with('success', 'Surat masuk berhasil ditambahkan');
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
    public function update(Request $request, string $id_sm)
    {
        $surat = SuratMasuk::findOrFail($id_sm);

        $request->validate([
            'nomor_surat' => 'required',
            'pengirim' => 'required',
            'tanggal_surat' => 'required|date',
            'tanggal_diterima' => 'required|date',
            'pengajuan' => 'nullable|string|max:255',
            'laporan' => 'nullable|string|max:255',
            'jenis_surat' => 'nullable|string|max:255',
            'tanggal_administrasi' => 'nullable|date',
            'nomor_arsip' => 'nullable|string|max:255',
            'perihal' => 'required',
            'file_surat' => 'nullable|file|mimes:pdf,doc,docx|max:2048',
        ]);

        $surat->pengirim = $request->pengirim;
        $surat->nomor_surat = $request->nomor_surat;
        $surat->tanggal_surat = $request->tanggal_surat;
        $surat->tanggal_diterima = $request->tanggal_diterima;
        $surat->pengajuan = $this->nullableTrimmedText($request->pengajuan);
        $surat->laporan = $this->nullableTrimmedText($request->laporan);
        $surat->jenis_surat = $this->nullableTrimmedText($request->jenis_surat);
        $surat->tanggal_administrasi = $request->tanggal_administrasi ?: $request->tanggal_surat;
        $surat->nomor_arsip = $this->nullableTrimmedText($request->nomor_arsip);
        $surat->perihal = $request->perihal;


        if ($request->hasFile('file_surat')) {
            $oldFile = $surat->file_surat;
            $surat->file_surat = $this->storeUploadedSuratMasuk($request->file('file_surat'));

            if ($oldFile) {
                $oldPath = public_path('uploads/' . $oldFile);
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }
        }

        $surat->save();
        return redirect()->route('SuratMasuk.index')->with('success', 'Surat masuk berhasil diedit!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $surat = SuratMasuk::with('disposisi')->findOrFail($id);
        $filesToDelete = array_filter([
            $surat->file_surat ? public_path('uploads/' . $surat->file_surat) : null,
            $surat->disposisi?->file_disposisi_final
                ? public_path('uploads/' . $surat->disposisi->file_disposisi_final)
                : null,
        ]);

        DB::transaction(function () use ($surat) {
            $surat->disposisi()->delete();
            $surat->delete();
        });

        foreach ($filesToDelete as $filePath) {
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        return back()->with('success', 'Data berhasil dihapus');
    }

    private function storeUploadedSuratMasuk($file): string
    {
        $uploadPath = public_path('uploads');

        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true) && ! is_dir($uploadPath)) {
            throw new RuntimeException('Folder upload surat masuk tidak dapat dibuat.');
        }

        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = strtolower($file->getClientOriginalExtension());
        $baseFileName = time() . '_' . Str::slug($originalName);
        $storedFileName = $baseFileName . '.' . $extension;
        $storedFilePath = $uploadPath . DIRECTORY_SEPARATOR . $storedFileName;

        $file->move($uploadPath, $storedFileName);

        if (! in_array($extension, ['doc', 'docx'], true)) {
            return $storedFileName;
        }

        $soffice = '"C:\Program Files\LibreOffice\program\soffice.exe"';
        $command = $soffice
            . ' --headless --convert-to pdf'
            . ' --outdir ' . escapeshellarg($uploadPath)
            . ' ' . escapeshellarg($storedFilePath);

        exec($command, $output, $returnCode);

        $pdfPath = $uploadPath . DIRECTORY_SEPARATOR . $baseFileName . '.pdf';
        if ($returnCode === 0 && file_exists($pdfPath)) {
            if (file_exists($storedFilePath)) {
                unlink($storedFilePath);
            }

            return $baseFileName . '.pdf';
        }

        return $storedFileName;
    }

    private function nullableTrimmedText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
