<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Models\SuratKeluarTemplate;
use App\Models\User;
use App\Support\SuratApprovalStampService;
use App\Support\SuratNumberGenerator;
use App\Support\SuratTemplateRenderer;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SuratKeluarManagerController extends Controller
{
    public function __construct(
        private readonly SuratApprovalStampService $approvalStampService
    ) {
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $surat = SuratKeluar::with(['lembaga', 'template', 'disposisi', 'approvedBy'])
            ->where('lembaga_id', $user->lembaga_id)
            ->latest('id_sk')
            ->get();

        $users = User::all();
        $templates = SuratKeluarTemplate::where('lembaga_id', $user->lembaga_id)
            ->latest()
            ->get();
        $numberingConfig = null;

        if ($user->lembaga_id && $user->lembaga) {
            $numberingConfig = SuratNumberGenerator::preview($user->lembaga, now()->toDateString());
            $numberingConfig['supported_tokens'] = SuratNumberGenerator::supportedTokens();
        }

        return view('SuratKeluar.surat_keluar', compact('surat', 'users', 'templates', 'numberingConfig'));
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'input_mode' => 'required|in:upload,template',
            'nomor_surat_mode' => 'required|in:manual,auto',
            'nomor_surat' => 'nullable|string|required_if:nomor_surat_mode,manual',
            'nomor_surat_kode' => 'nullable|string|max:100',
            'tujuan' => 'required',
            'tanggal_surat' => 'required|date',
            'perihal' => 'required',
            'file_surat' => 'nullable|file|mimes:pdf,doc,docx',
            'surat_template_id' => 'nullable|exists:surat_keluar_templates,id',
            'template_payload' => 'nullable|array',
        ]);

        $fileName = null;
        $template = null;
        $templatePayload = [];
        $nomorSurat = trim((string) ($request->nomor_surat ?? ''));
        $nomorUrut = null;

        try {
            DB::transaction(function () use ($request, $validated, &$fileName, &$template, &$templatePayload, &$nomorSurat, &$nomorUrut) {
                if ($validated['nomor_surat_mode'] === 'auto') {
                    $lembaga = Auth::user()->lembaga;

                    if (! $lembaga) {
                        throw new RuntimeException('Akun Anda belum terhubung ke lembaga, jadi nomor surat otomatis belum bisa dipakai.');
                    }

                    $generatedNumber = SuratNumberGenerator::generate($lembaga, $request->tanggal_surat, $request->nomor_surat_kode);
                    $nomorSurat = $generatedNumber['nomor_surat'];
                    $nomorUrut = $generatedNumber['nomor_urut'];
                }

                if ($validated['input_mode'] === 'template') {
                    $template = SuratKeluarTemplate::where('id', $request->surat_template_id)
                        ->where('lembaga_id', Auth::user()->lembaga_id)
                        ->firstOrFail();

                    $templatePayload = collect($request->input('template_payload', []))
                        ->mapWithKeys(fn($value, $key) => [$key => is_string($value) ? trim($value) : $value])
                        ->toArray();

                    foreach (collect($template->fields_schema ?? [])->pluck('key') as $key) {
                        if (! array_key_exists($key, $templatePayload) || $templatePayload[$key] === '') {
                            throw new RuntimeException('Semua field template wajib diisi.');
                        }
                    }

                    $templatePath = public_path('surat_templates/' . $template->file_template);
                    if (! file_exists($templatePath)) {
                        throw new RuntimeException('File template tidak ditemukan.');
                    }

                    $fileName = SuratTemplateRenderer::renderTemplate(
                        $templatePath,
                        $template->file_extension,
                        $this->buildReplacementData($request, $templatePayload, $nomorSurat),
                        time() . '_template_' . Str::slug($nomorSurat)
                    );

                    $fileName = $this->convertWordToPdfIfNeeded($fileName);
                }

                if ($validated['input_mode'] === 'upload' && $request->hasFile('file_surat')) {
                    $fileName = $this->storeUploadedSurat($request->file('file_surat'));
                }

                if (! $fileName) {
                    throw new RuntimeException('Silakan upload file surat atau buat surat dari template.');
                }

                SuratKeluar::create([
                    'lembaga_id' => Auth::user()->lembaga_id,
                    'surat_template_id' => $template?->id,
                    'nomor_surat' => $nomorSurat,
                    'nomor_urut' => $nomorUrut,
                    'nomor_surat_kode' => $request->nomor_surat_kode ?: null,
                    'tujuan' => $request->tujuan,
                    'tanggal_surat' => $request->tanggal_surat,
                    'perihal' => $request->perihal,
                    'file_surat' => $fileName,
                    'template_data' => $templatePayload ?: null,
                ]);
            });
        } catch (Throwable $exception) {
            if ($fileName) {
                $storedFile = public_path('uploadsk/' . $fileName);
                if (file_exists($storedFile)) {
                    unlink($storedFile);
                }
            }

            return back()
                ->withErrors(['nomor_surat' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()->route('SuratKeluar.index')
            ->with('success', 'Surat keluar berhasil ditambahkan');
    }

    public function previewAutoNumber(Request $request)
    {
        $validated = $request->validate([
            'tanggal_surat' => 'nullable|date',
            'nomor_surat_kode' => 'nullable|string|max:100',
        ]);

        $lembaga = Auth::user()->lembaga;
        if (! $lembaga) {
            return response()->json([
                'message' => 'Akun belum terhubung ke lembaga.',
            ], 422);
        }

        return response()->json(
            SuratNumberGenerator::preview(
                $lembaga,
                $validated['tanggal_surat'] ?? now()->toDateString(),
                $validated['nomor_surat_kode'] ?? null
            )
        );
    }

    public function show(string $id)
    {
        //
    }

    public function verifySignature(string $token)
    {
        $surat = SuratKeluar::with(['approvedBy', 'lembaga', 'disposisi'])
            ->where('approval_qr_token', $token)
            ->firstOrFail();

        if ($surat->disposisi?->status !== 'disetujui' || ! $surat->approved_at || ! $surat->approved_by_user_id) {
            abort(404);
        }

        return view('SuratKeluar.verifikasi_ttd', compact('surat'));
    }

    public function edit(string $id)
    {
        //
    }

    public function update(Request $request, string $id_sk)
    {
        $surat = SuratKeluar::with(['template', 'disposisi'])->findOrFail($id_sk);
        $oldFileName = $surat->file_surat;
        $oldSignedFileName = $surat->file_surat_signed;
        $newFileName = null;
        $resetDisposisi = false;

        try {
            DB::transaction(function () use ($request, $surat, &$newFileName, &$resetDisposisi) {
                $nomorSurat = trim((string) $request->nomor_surat);
                $tujuan = trim((string) $request->tujuan);
                $perihal = trim((string) $request->perihal);
                $tanggalSurat = $request->tanggal_surat;

                if ($nomorSurat === '' || $tujuan === '' || $perihal === '' || ! $tanggalSurat) {
                    throw new RuntimeException('Nomor surat, tujuan, tanggal surat, dan perihal wajib diisi.');
                }

                $surat->nomor_surat = $nomorSurat;
                $surat->tujuan = $tujuan;
                $surat->tanggal_surat = $tanggalSurat;
                $surat->perihal = $perihal;

                if ($surat->template) {
                    $templatePayload = collect($request->input('template_payload', []))
                        ->mapWithKeys(fn ($value, $key) => [$key => is_string($value) ? trim($value) : $value])
                        ->toArray();

                    foreach (collect($surat->template->fields_schema ?? [])->pluck('key') as $key) {
                        if (! array_key_exists($key, $templatePayload) || $templatePayload[$key] === '') {
                            throw new RuntimeException('Semua field template wajib diisi sebelum surat disimpan.');
                        }
                    }

                    $templatePath = public_path('surat_templates/' . $surat->template->file_template);
                    if (! file_exists($templatePath)) {
                        throw new RuntimeException('File template surat tidak ditemukan.');
                    }

                    $newFileName = SuratTemplateRenderer::renderTemplate(
                        $templatePath,
                        $surat->template->file_extension,
                        $this->buildReplacementData($request, $templatePayload, $nomorSurat),
                        time() . '_template_edit_' . Str::slug($nomorSurat)
                    );

                    $newFileName = $this->convertWordToPdfIfNeeded($newFileName);
                    $surat->template_data = $templatePayload ?: null;
                    $surat->file_surat = $newFileName;
                } elseif ($request->hasFile('file_surat')) {
                    $newFileName = $this->storeUploadedSurat($request->file('file_surat'));
                    $surat->file_surat = $newFileName;
                }

                if (! $surat->file_surat) {
                    throw new RuntimeException('File surat tidak tersedia. Upload ulang file atau gunakan template yang valid.');
                }

                if ($surat->disposisi) {
                    $resetDisposisi = true;
                    $catatanDisposisi = $surat->disposisi->status === 'direvisi'
                        ? $surat->disposisi->catatan
                        : ($surat->disposisi->catatan ?: 'Surat diperbarui admin dan perlu dikirim ulang untuk persetujuan.');

                    $surat->approved_by_user_id = null;
                    $surat->approved_at = null;
                    $surat->approval_qr_token = null;
                    $surat->file_surat_signed = null;
                    $surat->save();

                    $surat->disposisi->update([
                        'status' => 'direvisi',
                        'catatan' => $catatanDisposisi,
                    ]);

                    return;
                }

                $surat->file_surat_signed = null;
                $surat->save();
            });
        } catch (Throwable $exception) {
            if ($newFileName && $newFileName !== $oldFileName) {
                $generatedFilePath = public_path('uploadsk/' . $newFileName);
                if (file_exists($generatedFilePath)) {
                    unlink($generatedFilePath);
                }
            }

            return back()
                ->with('error', 'Perubahan surat gagal disimpan. ' . $exception->getMessage())
                ->withInput();
        }

        if ($newFileName && $newFileName !== $oldFileName && $oldFileName) {
            $oldFilePath = public_path('uploadsk/' . $oldFileName);
            if (file_exists($oldFilePath)) {
                unlink($oldFilePath);
            }
        }

        if ($oldSignedFileName) {
            $this->approvalStampService->deleteSignedFile($oldSignedFileName);
        }

        $message = $resetDisposisi
            ? 'Surat keluar berhasil diedit. Disposisi direset dan perlu dikirim ulang untuk persetujuan.'
            : 'Surat keluar berhasil diedit!';

        return redirect()->route('SuratKeluar.index')->with('success', $message);
    }

    public function destroy(string $id)
    {
        $surat = SuratKeluar::findOrFail($id);

        if ($surat->file_surat) {
            $filePath = public_path('uploadsk/' . $surat->file_surat);
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $this->approvalStampService->deleteSignedFile($surat->file_surat_signed);

        $surat->delete();

        return back()->with('success', 'Data berhasil dihapus');
    }

    public function storeTemplate(Request $request)
    {
        $validated = $request->validate([
            'nama_template' => 'required|string|max:255',
            'jenis_surat' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
            'template_file' => 'required|file|mimes:docx,html,txt',
            'qr_pdf_page_mode' => 'nullable|in:first,last,custom',
            'qr_pdf_page_number' => 'nullable|integer|min:1',
            'qr_pdf_x' => 'nullable|numeric|min:0',
            'qr_pdf_y' => 'nullable|numeric|min:0',
            'qr_pdf_width' => 'nullable|numeric|min:5',
            'qr_pdf_height' => 'nullable|numeric|min:5',
            'qr_pdf_page_width' => 'nullable|numeric|min:100|max:500',
            'qr_pdf_page_height' => 'nullable|numeric|min:100|max:500',
        ]);

        if (! Auth::user()->lembaga_id) {
            return back()
                ->withErrors(['template_file' => 'Akun Anda belum terhubung ke lembaga, jadi template tidak dapat disimpan.'])
                ->withInput();
        }

        $file = $request->file('template_file');

        try {
            $schema = SuratTemplateRenderer::parseUploadedTemplate($file);
        } catch (Throwable $exception) {
            return back()
                ->withErrors(['template_file' => 'File template tidak dapat diproses. ' . $exception->getMessage()])
                ->withInput();
        }

        if (count($schema) === 0) {
            return back()
                ->withErrors([
                    'template_file' => 'Template belum memiliki placeholder. Gunakan format seperti {{tujuan}}, {{ isi_surat | textarea | Isi Surat }}, atau {{ttd_qr}}.',
                ])
                ->withInput();
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $storedName = now()->format('YmdHis') . '_' . Str::lower((string) Str::ulid()) . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $extension;
        $targetPath = public_path('surat_templates');
        $storedFilePath = $targetPath . DIRECTORY_SEPARATOR . $storedName;

        try {
            $qrPdfSettings = $this->normalizeTemplateQrSettings($request);

            if (! is_dir($targetPath) && ! mkdir($targetPath, 0755, true) && ! is_dir($targetPath)) {
                throw new RuntimeException('Folder penyimpanan template tidak dapat dibuat.');
            }

            $sourcePath = $file->getRealPath();
            if (! is_string($sourcePath) || $sourcePath === '' || ! file_exists($sourcePath)) {
                throw new RuntimeException('File upload template tidak ditemukan di penyimpanan sementara.');
            }

            if (! @copy($sourcePath, $storedFilePath)) {
                throw new RuntimeException('File template tidak dapat disalin ke folder penyimpanan.');
            }

            DB::transaction(function () use ($validated, $extension, $storedName, $schema, $qrPdfSettings) {
                SuratKeluarTemplate::create([
                    'lembaga_id' => Auth::user()->lembaga_id,
                    'nama_template' => $validated['nama_template'],
                    'jenis_surat' => $validated['jenis_surat'] ?? null,
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'file_template' => $storedName,
                    'file_extension' => $extension,
                    'fields_schema' => $schema,
                    'qr_pdf_page_mode' => $qrPdfSettings['qr_pdf_page_mode'],
                    'qr_pdf_page_number' => $qrPdfSettings['qr_pdf_page_number'],
                    'qr_pdf_x' => $qrPdfSettings['qr_pdf_x'],
                    'qr_pdf_y' => $qrPdfSettings['qr_pdf_y'],
                    'qr_pdf_width' => $qrPdfSettings['qr_pdf_width'],
                    'qr_pdf_height' => $qrPdfSettings['qr_pdf_height'],
                    'qr_pdf_page_width' => $qrPdfSettings['qr_pdf_page_width'],
                    'qr_pdf_page_height' => $qrPdfSettings['qr_pdf_page_height'],
                ]);
            });
        } catch (Throwable $exception) {
            if (file_exists($storedFilePath)) {
                unlink($storedFilePath);
            }

            return back()
                ->withErrors(['template_file' => 'Template gagal disimpan. ' . $exception->getMessage()])
                ->withInput();
        }

        return redirect()->route('SuratKeluar.index')->with('success', 'Template surat berhasil ditambahkan.');
    }

    public function updateTemplate(Request $request, string $id)
    {
        $template = SuratKeluarTemplate::where('id', $id)
            ->where('lembaga_id', Auth::user()->lembaga_id)
            ->firstOrFail();

        $request->validate([
            'qr_pdf_page_mode' => 'nullable|in:first,last,custom',
            'qr_pdf_page_number' => 'nullable|integer|min:1',
            'qr_pdf_x' => 'nullable|numeric|min:0',
            'qr_pdf_y' => 'nullable|numeric|min:0',
            'qr_pdf_width' => 'nullable|numeric|min:5',
            'qr_pdf_height' => 'nullable|numeric|min:5',
            'qr_pdf_page_width' => 'nullable|numeric|min:100|max:500',
            'qr_pdf_page_height' => 'nullable|numeric|min:100|max:500',
        ]);

        try {
            $qrPdfSettings = $this->normalizeTemplateQrSettings($request);
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['qr_pdf_x' => $exception->getMessage()])
                ->withInput();
        }

        $template->update([
            'qr_pdf_page_mode' => $qrPdfSettings['qr_pdf_page_mode'],
            'qr_pdf_page_number' => $qrPdfSettings['qr_pdf_page_number'],
            'qr_pdf_x' => $qrPdfSettings['qr_pdf_x'],
            'qr_pdf_y' => $qrPdfSettings['qr_pdf_y'],
            'qr_pdf_width' => $qrPdfSettings['qr_pdf_width'],
            'qr_pdf_height' => $qrPdfSettings['qr_pdf_height'],
            'qr_pdf_page_width' => $qrPdfSettings['qr_pdf_page_width'],
            'qr_pdf_page_height' => $qrPdfSettings['qr_pdf_page_height'],
        ]);

        return redirect()->route('SuratKeluar.index')->with('success', 'Posisi QR template berhasil diperbarui.');
    }

    public function destroyTemplate(string $id)
    {
        $template = SuratKeluarTemplate::where('id', $id)
            ->where('lembaga_id', Auth::user()->lembaga_id)
            ->firstOrFail();

        $filePath = public_path('surat_templates/' . $template->file_template);
        try {
            DB::transaction(function () use ($template, $filePath) {
                SuratKeluar::where('surat_template_id', $template->id)
                    ->update(['surat_template_id' => null]);

                if (file_exists($filePath) && ! @unlink($filePath)) {
                    throw new RuntimeException('File template sedang dipakai sistem atau terkunci, jadi belum bisa dihapus.');
                }

                $template->delete();
            });
        } catch (Throwable $exception) {
            return redirect()
                ->route('SuratKeluar.index')
                ->with('error', 'Template surat gagal dihapus. ' . $exception->getMessage());
        }

        return redirect()->route('SuratKeluar.index')->with('success', 'Template surat berhasil dihapus.');
    }

    private function buildReplacementData(Request $request, array $templatePayload, string $nomorSurat): array
    {
        return array_merge([
            'nomor_surat' => $nomorSurat,
            'tujuan' => $request->tujuan,
            'tanggal_surat' => Carbon::parse($request->tanggal_surat)->locale('id')->translatedFormat('d F Y'),
            'perihal' => $request->perihal,
        ], $templatePayload);
    }

    private function storeUploadedSurat($file): string
    {
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = strtolower($file->getClientOriginalExtension());
        $uploadPath = public_path('uploadsk');

        if (! file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $baseFileName = time() . '_' . Str::slug($originalName);
        $originalFilePath = $uploadPath . DIRECTORY_SEPARATOR . $baseFileName . '.' . $extension;
        $file->move($uploadPath, $baseFileName . '.' . $extension);

        if (in_array($extension, ['doc', 'docx'], true)) {
            $soffice = '"C:\Program Files\LibreOffice\program\soffice.exe"';
            $command = $soffice
                . ' --headless --convert-to pdf'
                . ' --outdir ' . escapeshellarg($uploadPath)
                . ' ' . escapeshellarg($originalFilePath);

            exec($command, $output, $returnCode);
            $pdfPath = $uploadPath . DIRECTORY_SEPARATOR . $baseFileName . '.pdf';

            if ($returnCode === 0 && file_exists($pdfPath)) {
                unlink($originalFilePath);
                return $baseFileName . '.pdf';
            }
        }

        return $baseFileName . '.' . $extension;
    }

    private function convertWordToPdfIfNeeded(string $fileName): string
    {
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (! in_array($extension, ['doc', 'docx'], true)) {
            return $fileName;
        }

        $uploadPath = public_path('uploadsk');
        $originalFilePath = $uploadPath . DIRECTORY_SEPARATOR . $fileName;
        $baseFileName = pathinfo($fileName, PATHINFO_FILENAME);
        $pdfPath = $uploadPath . DIRECTORY_SEPARATOR . $baseFileName . '.pdf';
        $soffice = '"C:\Program Files\LibreOffice\program\soffice.exe"';

        $command = $soffice
            . ' --headless --convert-to pdf'
            . ' --outdir ' . escapeshellarg($uploadPath)
            . ' ' . escapeshellarg($originalFilePath);

        exec($command, $output, $returnCode);

        if ($returnCode === 0 && file_exists($pdfPath)) {
            unlink($originalFilePath);
            return $baseFileName . '.pdf';
        }

        return $fileName;
    }

    private function normalizeTemplateQrSettings(Request $request): array
    {
        $rawValues = [
            'qr_pdf_x' => $request->input('qr_pdf_x'),
            'qr_pdf_y' => $request->input('qr_pdf_y'),
            'qr_pdf_width' => $request->input('qr_pdf_width'),
            'qr_pdf_height' => $request->input('qr_pdf_height'),
        ];
        $pageWidth = $request->input('qr_pdf_page_width');
        $pageHeight = $request->input('qr_pdf_page_height');
        $normalizedPageWidth = $pageWidth !== null && trim((string) $pageWidth) !== '' ? round((float) $pageWidth, 2) : 210.0;
        $normalizedPageHeight = $pageHeight !== null && trim((string) $pageHeight) !== '' ? round((float) $pageHeight, 2) : 297.0;

        $hasAnyCoordinate = collect($rawValues)
            ->contains(fn ($value) => $value !== null && trim((string) $value) !== '');

        if (! $hasAnyCoordinate) {
            return [
                'qr_pdf_page_mode' => null,
                'qr_pdf_page_number' => null,
                'qr_pdf_x' => null,
                'qr_pdf_y' => null,
                'qr_pdf_width' => null,
                'qr_pdf_height' => null,
                'qr_pdf_page_width' => $normalizedPageWidth,
                'qr_pdf_page_height' => $normalizedPageHeight,
            ];
        }

        foreach ($rawValues as $key => $value) {
            if ($value === null || trim((string) $value) === '') {
                throw new RuntimeException('Jika posisi QR PDF diisi, maka X, Y, lebar, dan tinggi wajib diisi semua.');
            }
        }

        $pageMode = $request->input('qr_pdf_page_mode', 'last') ?: 'last';
        $pageNumber = $request->input('qr_pdf_page_number');

        if ($pageMode === 'custom' && ($pageNumber === null || trim((string) $pageNumber) === '')) {
            throw new RuntimeException('Nomor halaman wajib diisi jika mode halaman QR PDF dipilih manual.');
        }

        return [
            'qr_pdf_page_mode' => $pageMode,
            'qr_pdf_page_number' => $pageMode === 'custom' ? (int) $pageNumber : null,
            'qr_pdf_x' => round((float) $request->input('qr_pdf_x'), 2),
            'qr_pdf_y' => round((float) $request->input('qr_pdf_y'), 2),
            'qr_pdf_width' => round((float) $request->input('qr_pdf_width'), 2),
            'qr_pdf_height' => round((float) $request->input('qr_pdf_height'), 2),
            'qr_pdf_page_width' => $normalizedPageWidth,
            'qr_pdf_page_height' => $normalizedPageHeight,
        ];
    }
}
