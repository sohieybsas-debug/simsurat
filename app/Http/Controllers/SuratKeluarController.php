<?php

namespace App\Http\Controllers;
use App\Models\SuratKeluar;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SuratKeluarController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user();
        $surat = SuratKeluar::where('lembaga_id', $user->lembaga_id)->get();

        $users = User::all();

        return view('SuratKeluar.surat_keluar', compact('surat', 'users')); //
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
        $request->validate([
            'nomor_surat'   => 'required',
            'tujuan'      => 'required',
            'tanggal_surat' => 'required|date',
            'perihal'       => 'required',
            'file_surat'    => 'nullable|file|mimes:pdf,doc,docx',
        ]);

        if ($request->hasFile('file_surat')) {

            $file = $request->file('file_surat');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension    = strtolower($file->getClientOriginalExtension());

            $uploadPath = public_path('uploadsk');

            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            $baseFileName = time() . '_' . Str::slug($originalName);

            $originalFilePath = $uploadPath . DIRECTORY_SEPARATOR . $baseFileName . '.' . $extension;
            $file->move($uploadPath, $baseFileName . '.' . $extension);

            if (in_array($extension, ['doc', 'docx'])) {

                $soffice = '"C:\Program Files\LibreOffice\program\soffice.exe"';

                $command = $soffice
                    . ' --headless --convert-to pdf'
                    . ' --outdir ' . escapeshellarg($uploadPath)
                    . ' ' . escapeshellarg($originalFilePath);

                exec($command, $output, $returnCode);

                $pdfPath = $uploadPath . DIRECTORY_SEPARATOR . $baseFileName . '.pdf';

                if ($returnCode === 0 && file_exists($pdfPath)) {

                    unlink($originalFilePath);
                    $fileName = $baseFileName . '.pdf';
                } else {
                    // gagal convert → simpan file asli
                    $fileName = $baseFileName . '.' . $extension;

                    // DEBUG WAJIB kalau gagal
                    // dd($command, $output, $returnCode);
                }
            } else {
                $fileName = $baseFileName . '.' . $extension;
            }

            $data['file_surat'] = $fileName;
        }



        SuratKeluar::create([
            'lembaga_id'  => Auth::user()->lembaga_id,
            'nomor_surat' => $request->nomor_surat,
            'tujuan'    => $request->tujuan,
            'tanggal_surat' => $request->tanggal_surat,
            'perihal'     => $request->perihal,
            'file_surat'  => $fileName,
        ]);

        return redirect()->route('SuratKeluar.index')
            ->with('success', 'Surat keluar berhasil ditambahkan');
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
    public function update(Request $request, string $id_sk)
    {
        $surat = SuratKeluar::findOrFail($id_sk);


        $surat->tujuan = $request->tujuan;
        $surat->nomor_surat = $request->nomor_surat;
        $surat->tanggal_surat = $request->tanggal_surat;
        $surat->perihal = $request->perihal;


        if ($request->hasFile('file_surat')) {
            $file = $request->file('file_surat');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploadsk'), $filename);
            $surat->file_surat = $filename;
        }

        $surat->save();
        return redirect()->route('SuratKeluar.index')->with('success', 'Surat keluar berhasil diedit!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $surat = SuratKeluar::findOrFail($id);

        // Hapus file surat jika ada

        if ($surat->file_surat) {
            $filePath = public_path('uploadsk/' . $surat->file_surat);
            if (file_exists($filePath)) {
                unlink($filePath); // Hapus file fisik dari folder uploads
            }
        }

        $surat->delete();

        return back()->with('success', 'Data berhasil dihapus');
    }

    

    
}
