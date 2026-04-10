@extends('layout.pusatView')
@section('title', 'Surat Keluar')


@section('content')
    <div class="content">
        <div class="page-inner">

            <div class="page-header">
                <h4 class="page-title">SURAT KELUAR</h4>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.75rem;">
                                <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                                    @if (auth()->user()->isAdmin())
                                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#tambahSuratModal">
                                            <i class="bi bi-plus-square-fill mr-2"></i><span>Tambah</span>
                                        </button>
                                        <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#templateSuratModal">
                                            <i class="bi bi-file-earmark-richtext-fill mr-2"></i><span>Template Surat</span>
                                        </button>
                                    @endif
                                </div>

                            </div>

                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="basic-datatables" class="display table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nomor Surat</th>
                                            <th>Tujuan</th>
                                            <th>Tanggal Surat</th>
                                            <th>Perihal</th>
                                            <th>File</th>
                                            @if (auth()->user()->isAdmin())
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr>
                                            <th>No</th>
                                            <th>Nomor Surat</th>
                                            <th>Tujuan</th>
                                            <th>Tanggal Surat</th>
                                            <th>Perihal</th>
                                            <th>File</th>
                                            @if (auth()->user()->isAdmin())
                                                <th>Aksi</th>
                                            @endif

                                        </tr>
                                    </tfoot>
                                    <tbody>
                                        @foreach ($surat as $item)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $item->nomor_surat }}</td>
                                                <td>{{ $item->tujuan }}</td>
                                                <td>{{ $item->tanggal_surat_formatted }}</td>
                                                <td>
                                                    <div>{{ $item->perihal }}</div>
                                                    @if ($item->template)
                                                        <span class="badge badge-info mt-1">{{ $item->template->nama_template }}</span>
                                                    @endif
                                                    @if ($item->disposisi?->status === 'disetujui')
                                                        <span class="badge badge-success mt-1">Tanda tangan QR aktif</span>
                                                        @if ($item->file_surat_signed)
                                                            <span class="badge badge-primary mt-1">Siap print</span>
                                                        @endif
                                                    @elseif ($item->disposisi?->status === 'dikirim')
                                                        <span class="badge badge-warning mt-1">Menunggu persetujuan pimpinan</span>
                                                    @elseif ($item->disposisi?->status === 'direvisi')
                                                        <span class="badge badge-danger mt-1">Perlu revisi</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal"
                                                        data-bs-target="#lihatModal{{ $item->id_sk }}"><i
                                                            class="bi bi-eye-fill"></i>
                                                    </button>
                                                </td>
                                                @if (auth()->user()->isAdmin())
                                                    <td>
                                                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#updateModal{{ $item->id_sk }}">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#hapusModal{{ $item->id_sk }}">
                                                            <i class="bi bi-trash-fill"></i>
                                                        </button>
                                                        @if ($item->disposisi == null)
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal"
                                                                data-bs-target="#DisposisiModal{{ $item->id_sk }}">
                                                                <i class="bi bi-send-fill"></i>
                                                            </button>
                                                        @elseif ($item->disposisi->status == 'direvisi')
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal"
                                                                data-bs-target="#kirimUlangModal{{ $item->id_sk }}">
                                                                <i class="bi bi-send-fill"></i>
                                                            </button>
                                                        @endif

                                                    </td>
                                                @endif

                                            </tr>
                                        @endforeach

                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach ($surat as $item)
        @include('SuratKeluar.disposisiModal')
        @include('SuratKeluar.editModel')
        @include('SuratKeluar.hapusModal')
        @include('SuratKeluar.kirimUlang')
        @include('SuratKeluar.lihatModal')
    @endforeach

    @include('SuratKeluar.TambahModal')
    @include('SuratKeluar.templateModal')
@endsection

@push('scripts')
    <script>
        (function() {
            const tambahSuratModal = document.getElementById('tambahSuratModal');
            const tambahSuratForm = document.getElementById('tambahSuratForm');
            const uploadMode = document.getElementById('modeUpload');
            const templateMode = document.getElementById('modeTemplate');
            const uploadSection = document.getElementById('uploadFileSection');
            const templateSection = document.getElementById('templateSection');
            const templateSelect = document.getElementById('suratTemplateSelect');
            const dynamicFields = document.getElementById('dynamicTemplateFields');
            const templateInfoBox = document.getElementById('templateInfoBox');
            const fileInput = document.getElementById('fileSuratInput');
            const nomorManual = document.getElementById('nomorSuratManual');
            const nomorAuto = document.getElementById('nomorSuratAuto');
            const nomorInput = document.getElementById('nomorSuratInput');
            const nomorKodeInput = document.getElementById('nomorSuratKodeInput');
            const tanggalSuratInput = document.getElementById('tanggalSuratInput');
            const autoNumberFields = document.getElementById('autoNumberFields');
            const autoNumberPreviewBox = document.getElementById('autoNumberPreviewBox');
            const previewUrl = tambahSuratModal ? tambahSuratModal.dataset.previewUrl : null;
            const oldTemplatePayload = @json(old('template_payload', []));
            let previewRequestController = null;
            const autoNumberLoadingHtml =
                '<span class="auto-number-preview-loading"><span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span><span>Menyusun preview nomor surat otomatis...</span></span>';

            function collectCurrentTemplateValues() {
                const values = {};

                if (!dynamicFields) {
                    return values;
                }

                dynamicFields.querySelectorAll('[name^="template_payload["]').forEach(function(input) {
                    const match = input.name.match(/^template_payload\[(.+)\]$/);
                    if (match) {
                        values[match[1]] = input.value;
                    }
                });

                return values;
            }

            function renderTemplateFields() {
                if (!templateSelect) {
                    return;
                }

                const selected = templateSelect.options[templateSelect.selectedIndex];
                const fields = selected && selected.dataset.fields ? JSON.parse(selected.dataset.fields) : [];
                const currentTemplateValues = collectCurrentTemplateValues();

                dynamicFields.innerHTML = '';

                if (!selected || !selected.value) {
                    templateInfoBox.classList.add('d-none');
                    templateInfoBox.textContent = '';

                    if (templateSelect) {
                        templateSelect.setCustomValidity('');
                    }

                    return;
                }

                templateInfoBox.classList.remove('d-none');
                templateInfoBox.textContent = 'Template terpilih: ' + (selected.dataset.name || selected.text);

                fields.forEach(function(field) {
                    const wrapper = document.createElement('div');
                    wrapper.className = field.type === 'textarea' ? 'col-12 mb-3' : 'col-lg-6 mb-3';

                    const label = document.createElement('label');
                    label.className = 'form-label';
                    label.textContent = field.label || field.key;

                    let input;
                    if (field.type === 'textarea') {
                        input = document.createElement('textarea');
                        input.rows = 4;
                    } else {
                        input = document.createElement('input');
                        input.type = field.type === 'date' || field.type === 'number' ? field.type : 'text';
                    }

                    input.className = 'form-control';
                    input.name = 'template_payload[' + field.key + ']';
                    input.required = true;
                    input.placeholder = 'Isi ' + (field.label || field.key);

                    if (Object.prototype.hasOwnProperty.call(currentTemplateValues, field.key)) {
                        input.value = currentTemplateValues[field.key] ?? '';
                    } else if (Object.prototype.hasOwnProperty.call(oldTemplatePayload, field.key)) {
                        input.value = oldTemplatePayload[field.key] ?? '';
                    }

                    wrapper.appendChild(label);
                    wrapper.appendChild(input);
                    dynamicFields.appendChild(wrapper);
                });
            }

            function syncInputMode() {
                const useTemplate = templateMode && templateMode.checked;

                uploadSection.classList.toggle('d-none', useTemplate);
                templateSection.classList.toggle('d-none', !useTemplate);

                if (fileInput) {
                    fileInput.required = !useTemplate;
                    fileInput.disabled = useTemplate;
                }

                if (templateSelect) {
                    templateSelect.required = !!useTemplate;
                    templateSelect.disabled = !useTemplate;
                    templateSelect.setCustomValidity('');
                }

                if (nomorInput) {
                    nomorInput.setCustomValidity('');
                }

                if (!useTemplate) {
                    if (templateSelect) {
                        templateSelect.value = '';
                    }

                    if (dynamicFields) {
                        dynamicFields.innerHTML = '';
                    }

                    if (templateInfoBox) {
                        templateInfoBox.classList.add('d-none');
                        templateInfoBox.textContent = '';
                    }
                } else {
                    renderTemplateFields();
                }
            }

            async function refreshAutoNumberPreview() {
                if (!nomorAuto || !nomorAuto.checked || !previewUrl || !tanggalSuratInput || !autoNumberPreviewBox) {
                    return;
                }

                if (!tanggalSuratInput.value) {
                    autoNumberPreviewBox.textContent = 'Pilih tanggal surat dulu untuk melihat preview nomor otomatis.';
                    return;
                }

                if (previewRequestController) {
                    previewRequestController.abort();
                }

                previewRequestController = new AbortController();
                autoNumberPreviewBox.innerHTML = autoNumberLoadingHtml;

                const params = new URLSearchParams({
                    tanggal_surat: tanggalSuratInput.value,
                    nomor_surat_kode: nomorKodeInput ? nomorKodeInput.value : ''
                });

                try {
                    const response = await fetch(previewUrl + '?' + params.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        signal: previewRequestController.signal
                    });
                    const payload = await response.json();

                    if (!response.ok) {
                        throw new Error(payload.message || 'Preview nomor surat tidak tersedia.');
                    }

                    autoNumberPreviewBox.textContent = 'Preview nomor surat: ' + payload.nomor_surat;
                    if (nomorInput) {
                        nomorInput.value = payload.nomor_surat;
                    }
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }

                    autoNumberPreviewBox.textContent = error.message || 'Preview nomor surat tidak tersedia.';
                }
            }

            function syncNomorSuratMode() {
                const useAutoNumber = nomorAuto && nomorAuto.checked;

                if (!nomorInput) {
                    return;
                }

                nomorInput.readOnly = !!useAutoNumber;
                nomorInput.required = !useAutoNumber;
                nomorInput.placeholder = useAutoNumber ? 'Nomor surat akan dibuat otomatis' : '';
                nomorInput.setCustomValidity('');

                if (autoNumberFields) {
                    autoNumberFields.classList.toggle('d-none', !useAutoNumber);
                }

                if (nomorKodeInput) {
                    nomorKodeInput.disabled = !useAutoNumber;
                }

                if (!useAutoNumber) {
                    if (autoNumberPreviewBox) {
                        autoNumberPreviewBox.textContent = 'Preview nomor surat otomatis akan muncul di sini.';
                    }
                    return;
                }

                refreshAutoNumberPreview();
            }

            if (uploadMode && templateMode) {
                uploadMode.addEventListener('change', syncInputMode);
                templateMode.addEventListener('change', syncInputMode);
            }

            if (templateSelect) {
                templateSelect.addEventListener('change', renderTemplateFields);
                templateSelect.addEventListener('change', function() {
                    templateSelect.setCustomValidity('');
                });
            }

            if (nomorManual && nomorAuto) {
                nomorManual.addEventListener('change', syncNomorSuratMode);
                nomorAuto.addEventListener('change', syncNomorSuratMode);
            }

            if (tanggalSuratInput) {
                tanggalSuratInput.addEventListener('change', refreshAutoNumberPreview);
            }

            if (nomorKodeInput) {
                nomorKodeInput.addEventListener('input', refreshAutoNumberPreview);
            }

            if (nomorInput) {
                nomorInput.addEventListener('input', function() {
                    nomorInput.setCustomValidity('');
                });
            }

            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    fileInput.setCustomValidity('');
                });
            }

            if (tambahSuratForm) {
                tambahSuratForm.addEventListener('submit', function(event) {
                    syncInputMode();
                    syncNomorSuratMode();

                    const useTemplate = templateMode && templateMode.checked;
                    const useAutoNumber = nomorAuto && nomorAuto.checked;

                    if (useTemplate && templateSelect && !templateSelect.value) {
                        templateSelect.setCustomValidity('Pilih template surat terlebih dulu.');
                        templateSelect.reportValidity();
                        event.preventDefault();
                        return;
                    }

                    if (!useTemplate && fileInput && !fileInput.files.length) {
                        fileInput.setCustomValidity('Silakan pilih file surat.');
                        fileInput.reportValidity();
                        event.preventDefault();
                        return;
                    }

                    if (!useAutoNumber && nomorInput && !nomorInput.value.trim()) {
                        nomorInput.setCustomValidity('Nomor surat wajib diisi.');
                        nomorInput.reportValidity();
                        event.preventDefault();
                        return;
                    }

                    if (templateSelect) {
                        templateSelect.setCustomValidity('');
                    }

                    if (fileInput) {
                        fileInput.setCustomValidity('');
                    }

                    if (nomorInput) {
                        nomorInput.setCustomValidity('');
                    }
                });
            }

            syncInputMode();
            syncNomorSuratMode();

            @if ($errors->hasAny(['nomor_surat_mode', 'nomor_surat', 'nomor_surat_kode', 'tujuan', 'tanggal_surat', 'perihal', 'file_surat', 'surat_template_id', 'template_payload']))
                if (tambahSuratModal) {
                    bootstrap.Modal.getOrCreateInstance(tambahSuratModal).show();
                }
            @endif
        })();
    </script>
@endpush
