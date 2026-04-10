<style>
    #templateSuratModal .modal-dialog.template-manager-modal {
        max-width: 1200px;
    }

    #templateSuratModal .modal-content {
        position: relative;
        border: 0;
        border-radius: 18px;
    }

    #templateSuratModal .modal-header {
        padding: 1.25rem 1.5rem;
    }

    #templateSuratModal .modal-body {
        padding: 1.5rem;
    }

    #templateSuratModal .template-panel-card .card-body {
        padding: 1.5rem;
    }

    #templateSuratModal .template-item {
        border-radius: 16px;
        padding: 1rem 1.1rem;
        background: #fff;
    }

    #templateSuratModal .template-note {
        font-size: 12px;
        color: #64748b;
    }

    #templateSuratModal .template-loading-overlay {
        position: absolute;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        background: rgba(255, 255, 255, 0.82);
        backdrop-filter: blur(2px);
        z-index: 20;
    }

    #templateSuratModal.is-loading .template-loading-overlay {
        display: flex;
    }

    #templateSuratModal .template-loading-card {
        min-width: 240px;
        max-width: 320px;
        text-align: center;
        border-radius: 18px;
        background: #ffffff;
        border: 1px solid rgba(13, 110, 253, 0.16);
        box-shadow: 0 18px 48px rgba(15, 23, 42, 0.14);
        padding: 1.25rem 1.1rem;
    }

    #templateSuratModal .template-loading-spinner {
        width: 2.5rem;
        height: 2.5rem;
        border-width: 0.22rem;
    }

    #templateSuratModal .template-submit-button .loading-label,
    #templateSuratModal .template-submit-button.is-loading .default-label {
        display: none;
    }

    #templateSuratModal .template-submit-button.is-loading .loading-label {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }
</style>
<div class="modal fade" id="templateSuratModal" tabindex="-1" aria-labelledby="templateSuratModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable template-manager-modal">
        <div class="modal-content">
            <div class="template-loading-overlay" aria-hidden="true">
                <div class="template-loading-card">
                    <div class="spinner-border text-primary template-loading-spinner mb-3" role="status" aria-hidden="true"></div>
                    <div class="fw-bold mb-1">Sedang memproses template</div>
                    <div class="text-muted small">Mohon tunggu sebentar, jangan tutup jendela ini dulu.</div>
                </div>
            </div>

            <div class="modal-header">
                <h5 class="modal-title" id="templateSuratModalLabel">Kelola Template Surat</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-lg-5">
                        <div class="card card-round shadow-none border template-panel-card h-100">
                            <div class="card-body">
                                <h5 class="fw-bold mb-3">Upload Template Baru</h5>
                                @php($templateErrorFields = ['nama_template', 'jenis_surat', 'deskripsi', 'template_file'])
                                @if ($errors->hasAny($templateErrorFields))
                                    <div class="alert alert-danger">
                                        <ul class="mb-0 pl-3">
                                            @foreach ($templateErrorFields as $field)
                                                @error($field)
                                                    <li>{{ $message }}</li>
                                                @enderror
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <form action="{{ route('SuratKeluar.template.store') }}" method="POST" enctype="multipart/form-data"
                                    data-template-loading-form data-no-loading data-loading-text="Menyimpan template...">
                                    @csrf
                                    <div class="form-group">
                                        <label>Nama Template</label>
                                        <input type="text" name="nama_template" class="form-control" value="{{ old('nama_template') }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Jenis Surat</label>
                                        <input type="text" name="jenis_surat" class="form-control"
                                            value="{{ old('jenis_surat') }}" placeholder="Contoh: Surat Undangan">
                                    </div>
                                    <div class="form-group">
                                        <label>Deskripsi</label>
                                        <textarea name="deskripsi" rows="3" class="form-control"
                                            placeholder="Keterangan singkat penggunaan template">{{ old('deskripsi') }}</textarea>
                                    </div>
                                    <div class="form-group">
                                        <label>File Template</label>
                                        <input type="file" name="template_file" class="form-control" accept=".docx,.html,.txt" required>
                                        <small class="text-muted d-block mt-2">
                                            Gunakan placeholder seperti `@{{tujuan}}`, `@{{tanggal_acara|date|Tanggal Acara}}`,
                                            `@{{isi_surat|textarea|Isi Surat}}`, dan `@{{ttd_qr}}`.
                                            Letakkan `@{{ttd_qr}}` tepat di area tanda tangan agar setelah surat disetujui QR langsung muncul di posisi tersebut.
                                        </small>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm template-submit-button">
                                        <span class="default-label">
                                            <i class="bi bi-cloud-upload mr-1"></i> Simpan Template
                                        </span>
                                        <span class="loading-label">
                                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                            Menyimpan...
                                        </span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card card-round shadow-none border template-panel-card h-100">
                            <div class="card-body">
                                <h5 class="fw-bold mb-3">Daftar Template</h5>
                                @forelse ($templates as $template)
                                    <div class="border template-item mb-3">
                                        <div class="d-flex justify-content-between align-items-start mb-2 gap-3">
                                            <div>
                                                <h6 class="mb-1">{{ $template->nama_template }}</h6>
                                                <div class="text-muted small">
                                                    {{ $template->jenis_surat ?: 'Tanpa kategori' }}
                                                    <span class="mx-1">•</span>
                                                    {{ strtoupper($template->file_extension) }}
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-danger btn-sm"
                                                aria-label="Hapus template" data-bs-toggle="modal"
                                                data-bs-target="#deleteTemplateConfirmModal{{ $template->id }}">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </div>

                                        @if ($template->deskripsi)
                                            <p class="mb-2 text-muted">{{ $template->deskripsi }}</p>
                                        @endif

                                        <div class="alert alert-light border py-2 px-3 small mb-3">
                                            QR tanda tangan akan mengikuti placeholder `{{ '{' }}{{ '{' }}ttd_qr{{ '}' }}{{ '}' }}` di template ini.
                                        </div>

                                        <div class="d-flex flex-wrap gap-2 mb-2">
                                            @forelse ($template->fields_schema ?? [] as $field)
                                                <span class="badge badge-info mr-1 mb-1">{{ $field['label'] ?? $field['key'] }}</span>
                                            @empty
                                                <span class="text-muted small">Belum ada field template.</span>
                                            @endforelse
                                        </div>

                                        <div class="template-note">
                                            Jika ingin memindahkan QR, edit file template lalu geser placeholder `{{ '{' }}{{ '{' }}ttd_qr{{ '}' }}{{ '}' }}` ke posisi tanda tangan yang diinginkan.
                                        </div>
                                    </div>
                                @empty
                                    <div class="alert alert-light border mb-0">
                                        Belum ada template surat. Upload template lebih dulu agar admin bisa membuat surat otomatis.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@foreach ($templates as $template)
    <div class="modal fade" id="deleteTemplateConfirmModal{{ $template->id }}" tabindex="-1"
        aria-labelledby="deleteTemplateConfirmModalLabel{{ $template->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="{{ route('SuratKeluar.template.destroy', $template->id) }}" method="POST"
                    data-template-loading-form data-no-loading data-loading-text="Menghapus template...">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h5 class="modal-title"
                            id="deleteTemplateConfirmModalLabel{{ $template->id }}">Hapus Template Surat</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">Template berikut akan dihapus:</p>
                        <div class="fw-bold">{{ $template->nama_template }}</div>
                        <p class="text-muted small mt-3 mb-0">
                            Template yang sudah dihapus tidak bisa dikembalikan. Pastikan template ini memang sudah tidak dipakai lagi.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm template-submit-button">
                            <span class="default-label">
                                <i class="bi bi-trash-fill mr-1"></i> Hapus Template
                            </span>
                            <span class="loading-label">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                Menghapus...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

@if ($errors->hasAny(['nama_template', 'jenis_surat', 'deskripsi', 'template_file']))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const templateModal = document.getElementById('templateSuratModal');
            if (templateModal) {
                bootstrap.Modal.getOrCreateInstance(templateModal).show();
            }
        });
    </script>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const templateModal = document.getElementById('templateSuratModal');
        if (!templateModal) {
            return;
        }

        const loadingOverlay = templateModal.querySelector('.template-loading-overlay');
        const loadingTitle = templateModal.querySelector('.template-loading-card .fw-bold');
        const closeButton = templateModal.querySelector('.btn-close');

        function setLoadingState(form) {
            if (templateModal.classList.contains('is-loading')) {
                return;
            }

            templateModal.classList.add('is-loading');

            if (closeButton) {
                closeButton.disabled = true;
            }

            if (loadingOverlay) {
                loadingOverlay.setAttribute('aria-hidden', 'false');
            }

            if (loadingTitle && form.dataset.loadingText) {
                loadingTitle.textContent = form.dataset.loadingText;
            }

            form.querySelectorAll('button[type="submit"]').forEach(function(button) {
                button.disabled = true;
            });

            const submitButton = form.querySelector('.template-submit-button');
            if (submitButton) {
                submitButton.classList.add('is-loading');
                submitButton.disabled = true;
            }
        }

        document.querySelectorAll('[data-template-loading-form]').forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (form.dataset.templateLoadingLocked === '1') {
                    event.preventDefault();
                    return;
                }

                form.dataset.templateLoadingLocked = '1';
                setLoadingState(form);
            });
        });
    });
</script>
