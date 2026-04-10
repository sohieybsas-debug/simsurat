@once
    <style>
        .sm-detail-modal .modal-content {
            border: 0;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.18);
        }

        .sm-detail-modal .modal-header,
        .sm-detail-modal .modal-footer {
            border-color: #e5e7eb;
        }

        .sm-detail-hero {
            background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%);
            border: 1px solid #dbeafe;
            border-radius: 18px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
        }

        .sm-detail-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.35rem 0.8rem;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .sm-detail-badge-primary {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .sm-detail-badge-muted {
            background: #e5e7eb;
            color: #475569;
        }

        .sm-detail-section {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 18px;
            padding: 1.25rem;
            height: 100%;
        }

        .sm-detail-section-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 1rem;
        }

        .sm-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.9rem 1.1rem;
        }

        .sm-detail-item {
            min-width: 0;
        }

        .sm-detail-label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 0.3rem;
        }

        .sm-detail-value {
            color: #0f172a;
            font-weight: 600;
            line-height: 1.5;
            word-break: break-word;
        }

        .sm-detail-highlight {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1rem 1.1rem;
            margin-bottom: 1.25rem;
        }

        .sm-detail-file-frame {
            border: 1px solid #dbe4f0;
            border-radius: 18px;
            overflow: hidden;
            background: #f8fafc;
        }

        .sm-detail-file-frame iframe {
            display: block;
            width: 100%;
            height: 620px;
            border: 0;
            background: #fff;
        }

        @media (max-width: 767.98px) {
            .sm-detail-grid {
                grid-template-columns: 1fr;
            }

            .sm-detail-file-frame iframe {
                height: 420px;
            }
        }
    </style>
@endonce

{{-- Modal Lihat Surat --}}
<div class="modal fade sm-detail-modal" id="lihatModal{{ $item->id_sm }}" tabindex="-1"
    aria-labelledby="lihatModalLabel{{ $item->id_sm }}" aria-hidden="true">

    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            @php
                $fileSurat = 'uploads/' . $item->file_surat;
                $hasFileSurat = $item->file_surat && file_exists(public_path($fileSurat));
            @endphp

            <div class="modal-header px-4 py-3">
                <div>
                    <h5 class="modal-title mb-1" id="lihatModalLabel{{ $item->id_sm }}">
                        Detail Surat Masuk
                    </h5>
                    <div class="text-muted small">
                        Ringkasan surat, data administrasi, dan preview file dalam satu tampilan.
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="sm-detail-hero">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
                        <div>
                            <div class="text-muted small mb-2">Nomor Surat</div>
                            <div class="fs-5 fw-bold text-dark">{{ $item->nomor_surat ?: '-' }}</div>
                            <div class="mt-2 text-secondary">{{ $item->pengirim ?: '-' }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="sm-detail-badge sm-detail-badge-primary">
                                Diterima {{ $item->tanggal_diterima_formatted ?: '-' }}
                            </span>
                            <span class="sm-detail-badge sm-detail-badge-muted">
                                {{ $item->jenis_surat ?: 'Jenis belum diisi' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-lg-6">
                        <div class="sm-detail-section">
                            <div class="sm-detail-section-title">Informasi Utama</div>
                            <div class="sm-detail-grid">
                                <div class="sm-detail-item">
                                    <span class="sm-detail-label">Pengirim</span>
                                    <div class="sm-detail-value">{{ $item->pengirim ?: '-' }}</div>
                                </div>
                                <div class="sm-detail-item">
                                    <span class="sm-detail-label">Tanggal Surat</span>
                                    <div class="sm-detail-value">{{ $item->tanggal_surat_formatted ?: '-' }}</div>
                                </div>
                                <div class="sm-detail-item">
                                    <span class="sm-detail-label">Tanggal Diterima</span>
                                    <div class="sm-detail-value">{{ $item->tanggal_diterima_formatted ?: '-' }}</div>
                                </div>
                                <div class="sm-detail-item">
                                    <span class="sm-detail-label">Nomor Arsip</span>
                                    <div class="sm-detail-value">{{ $item->nomor_arsip ?: '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="sm-detail-section">
                            <div class="sm-detail-section-title">Administrasi</div>
                            <div class="sm-detail-grid">
                                <div class="sm-detail-item">
                                    <span class="sm-detail-label">Pengajuan</span>
                                    <div class="sm-detail-value">{{ $item->pengajuan ?: '-' }}</div>
                                </div>
                                <div class="sm-detail-item">
                                    <span class="sm-detail-label">Laporan</span>
                                    <div class="sm-detail-value">{{ $item->laporan ?: '-' }}</div>
                                </div>
                                <div class="sm-detail-item">
                                    <span class="sm-detail-label">Jenis Surat</span>
                                    <div class="sm-detail-value">{{ $item->jenis_surat ?: '-' }}</div>
                                </div>
                                <div class="sm-detail-item">
                                    <span class="sm-detail-label">Tanggal Administrasi</span>
                                    <div class="sm-detail-value">{{ $item->tanggal_administrasi_formatted ?: '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sm-detail-highlight">
                    <span class="sm-detail-label">Perihal</span>
                    <div class="sm-detail-value mb-0">{{ $item->perihal ?: '-' }}</div>
                </div>

                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                    <div>
                        <h6 class="fw-bold mb-1">File Surat</h6>
                        <div class="text-muted small">Preview dokumen sumber surat masuk yang telah diunggah.</div>
                    </div>
                    @if ($hasFileSurat)
                        <a href="{{ asset($fileSurat) }}" target="_blank" rel="noopener noreferrer"
                            class="btn btn-outline-primary btn-sm">
                            Buka File di Tab Baru
                        </a>
                    @endif
                </div>

                @if ($hasFileSurat)
                    <div class="sm-detail-file-frame">
                        <iframe src="{{ asset($fileSurat) }}"></iframe>
                    </div>
                @else
                    <div class="alert alert-warning mb-0">
                        File surat tidak tersedia atau belum diunggah.
                    </div>
                @endif

                @if ($item->disposisi)
                    @php($disposisi = $item->disposisi)
                    @include('DisposisiSM.partials.digitalSignature')
                @endif
            </div>

            <div class="modal-footer px-4 py-3">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
{{-- End Modal Lihat Surat --}}
