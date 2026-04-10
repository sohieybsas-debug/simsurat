<!-- Modal Tambah Surat -->
<style>
    #tambahSuratModal .modal-dialog.surat-modal-wide {
        max-width: 1180px;
    }

    #tambahSuratModal .modal-content {
        border: 0;
        border-radius: 18px;
    }

    #tambahSuratModal .modal-header,
    #tambahSuratModal .modal-footer {
        padding: 1.25rem 1.5rem;
    }

    #tambahSuratModal .modal-body {
        padding: 1.5rem;
    }

    #tambahSuratModal .input-mode-box {
        border-radius: 16px;
        padding: 1rem 1.25rem;
    }

    #tambahSuratModal .template-fields-panel {
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 16px;
        padding: 1.25rem;
        background: #fafcff;
    }

    #tambahSuratModal .auto-number-preview-loading {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        font-weight: 600;
    }

    #tambahSuratModal .auto-number-preview-loading .spinner-border {
        width: 1rem;
        height: 1rem;
        border-width: 0.16rem;
    }
</style>
<div class="modal fade" id="tambahSuratModal" tabindex="-1" aria-labelledby="tambahSuratModalLabel" aria-hidden="true"
    data-preview-url="{{ route('SuratKeluar.numbering.preview') }}">
    <div class="modal-dialog modal-xl modal-dialog-scrollable surat-modal-wide">
        <div class="modal-content">
            <form id="tambahSuratForm" action="{{ route('SuratKeluar.store') }}" method="POST" enctype="multipart/form-data"
                data-loading-text="Menyimpan surat keluar...">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahSuratModalLabel">Tambah Surat Keluar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    @php($suratFormErrorFields = ['nomor_surat_mode', 'nomor_surat', 'nomor_surat_kode', 'tujuan', 'tanggal_surat', 'perihal', 'file_surat', 'surat_template_id', 'template_payload'])
                    @if ($errors->hasAny($suratFormErrorFields))
                        <div class="alert alert-danger">
                            <ul class="mb-0 pl-3">
                                @foreach ($suratFormErrorFields as $field)
                                    @error($field)
                                        <li>{{ $message }}</li>
                                    @enderror
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="alert alert-light border input-mode-box mb-4">
                        <div class="form-group mb-0">
                            <label class="mb-2 d-block">Mode Input</label>
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check mr-3">
                                    <input class="form-check-input surat-mode-radio" type="radio" name="input_mode"
                                        id="modeUpload" value="upload"
                                        {{ old('input_mode', 'upload') === 'upload' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="modeUpload">
                                        Upload file surat jadi
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input surat-mode-radio" type="radio" name="input_mode"
                                        id="modeTemplate" value="template"
                                        {{ old('input_mode') === 'template' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="modeTemplate">
                                        Buat otomatis dari template
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="mb-3">
                                <label class="mb-2 d-block">Mode Nomor Surat</label>
                                <div class="d-flex flex-wrap gap-3 mb-3">
                                    <div class="form-check mr-3">
                                        <input class="form-check-input" type="radio" name="nomor_surat_mode"
                                            id="nomorSuratManual" value="manual"
                                            {{ old('nomor_surat_mode', 'manual') === 'manual' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="nomorSuratManual">Manual</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="nomor_surat_mode"
                                            id="nomorSuratAuto" value="auto"
                                            {{ old('nomor_surat_mode') === 'auto' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="nomorSuratAuto">Otomatis</label>
                                    </div>
                                </div>
                                <label for="nomor_surat" class="form-label">Nomor Surat</label>
                                <input type="text" name="nomor_surat" id="nomorSuratInput" class="form-control"
                                    value="{{ old('nomor_surat') }}">
                                <div id="autoNumberFields" class="mt-3 d-none">
                                    <label for="nomor_surat_kode" class="form-label">Kode Surat</label>
                                    <input type="text" name="nomor_surat_kode" id="nomorSuratKodeInput" class="form-control"
                                        value="{{ old('nomor_surat_kode') }}" placeholder="Opsional, dipakai jika format butuh {kode_surat}">
                                    <small class="text-muted d-block mt-2">
                                        Format aktif:
                                        `{{ $numberingConfig['format'] ?? \App\Support\SuratNumberGenerator::DEFAULT_FORMAT }}`
                                    </small>
                                    <div class="alert alert-info mt-3 mb-0" id="autoNumberPreviewBox">
                                        Preview nomor surat otomatis akan muncul di sini.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="mb-3">
                                <label for="tanggal_surat" class="form-label">Tanggal Surat</label>
                                <input type="date" name="tanggal_surat" id="tanggalSuratInput" class="form-control"
                                    value="{{ old('tanggal_surat') }}" required>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="mb-3">
                                <label for="tujuan" class="form-label">Tujuan</label>
                                <input type="text" name="tujuan" class="form-control" value="{{ old('tujuan') }}" required>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="mb-3">
                                <label for="perihal" class="form-label">Perihal</label>
                                <input type="text" name="perihal" class="form-control" value="{{ old('perihal') }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3" id="uploadFileSection">
                        <label for="file_surat" class="form-label">Upload Surat</label>
                        <input type="file" name="file_surat" id="fileSuratInput" class="form-control">
                    </div>

                    <div id="templateSection" class="d-none">
                        <div class="template-fields-panel">
                            <div class="mb-3">
                                <label for="suratTemplateSelect" class="form-label">Pilih Template Surat</label>
                                <select name="surat_template_id" id="suratTemplateSelect" class="form-control">
                                    <option value="">-- Pilih Template --</option>
                                    @foreach ($templates as $template)
                                        <option value="{{ $template->id }}"
                                            data-fields='@json($template->fields_schema ?? [])'
                                            {{ (string) old('surat_template_id') === (string) $template->id ? 'selected' : '' }}
                                            data-name="{{ $template->nama_template }}">
                                            {{ $template->nama_template }}{{ $template->jenis_surat ? ' - ' . $template->jenis_surat : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-2">
                                    Template akan memunculkan field otomatis sesuai placeholder yang tersimpan.
                                </small>
                            </div>

                            <div class="alert alert-info d-none" id="templateInfoBox"></div>

                            <div id="dynamicTemplateFields" class="row"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- End Modal Tambah Surat -->
