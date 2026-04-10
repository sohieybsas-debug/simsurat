<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Tanda Tangan Disposisi Surat Masuk</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <style>
        body {
            background: #f4f7fb;
        }

        .verification-shell {
            max-width: 980px;
            margin: 48px auto;
        }

        .card-soft {
            border: 0;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }

        .summary-label {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .summary-value {
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .verification-link-card {
            background: #f8fafc;
            border: 1px solid #dbe4f0;
            border-radius: 16px;
            padding: 1rem 1.125rem;
        }

        .verification-link-url {
            color: #64748b;
            font-size: 0.92rem;
            margin-top: 0.75rem;
            word-break: break-all;
        }
    </style>
</head>

<body>
    @php
        $suratMasuk = $disposisi->suratMasuk;
        $approvalStage = $approvalStage ?? 'pimpinan_1';
        $isPimpinan2 = $approvalStage === 'pimpinan_2';
        $approvedAtFormatted = $isPimpinan2
            ? ($disposisi->approved_pimpinan_2_at ? $disposisi->approved_pimpinan_2_at->copy()->locale('id')->translatedFormat('d F Y H:i') : '-')
            : ($disposisi->approved_at ? $disposisi->approved_at->copy()->locale('id')->translatedFormat('d F Y H:i') : '-');
        $verificationUrl = $isPimpinan2
            ? $disposisi->pimpinan_2_approval_verification_url
            : $disposisi->pimpinan_1_approval_verification_url;
        $approvedBy = $isPimpinan2
            ? ($disposisi->approvedByPimpinan2->name ?? 'Pimpinan 2')
            : ($disposisi->approvedBy->name ?? 'Pimpinan 1');
        $stageLabel = $isPimpinan2 ? 'Pimpinan 2' : 'Pimpinan 1';
        $statusLabel = $isPimpinan2 ? 'Disetujui Pimpinan 2' : 'Disetujui Final';
        $tokenLabel = $isPimpinan2 ? $disposisi->approval_qr_token_pimpinan_2 : $disposisi->approval_qr_token;
        $fileFinal = $disposisi->file_disposisi_final ? 'uploads/' . $disposisi->file_disposisi_final : null;
    @endphp

    <div class="container verification-shell">
        <div class="card card-soft">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
                    <div>
                        <h2 class="mb-1">Verifikasi Tanda Tangan Digital</h2>
                        <p class="text-muted mb-0">Disposisi surat masuk ini telah diverifikasi melalui QR tanda tangan digital {{ strtolower($stageLabel) }}.</p>
                    </div>
                    <span class="badge bg-success mt-3 mt-md-0 px-3 py-2">Valid</span>
                </div>

                <div class="alert alert-success">
                    Surat masuk dengan nomor <strong>{{ $suratMasuk?->nomor_surat ?? '-' }}</strong> telah tercatat pada tahap
                    <strong>{{ $statusLabel }}</strong>.
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="summary-label">Nomor Surat</div>
                        <div class="summary-value">{{ $suratMasuk?->nomor_surat ?? '-' }}</div>

                        <div class="summary-label">Pengirim</div>
                        <div class="summary-value">{{ $suratMasuk?->pengirim ?? '-' }}</div>

                        <div class="summary-label">Perihal</div>
                        <div class="summary-value">{{ $suratMasuk?->perihal ?? '-' }}</div>

                        <div class="summary-label">Tujuan Awal</div>
                        <div class="summary-value">{{ $disposisi->tujuan_role ?? '-' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="summary-label">Tahap Approval</div>
                        <div class="summary-value">{{ $statusLabel }}</div>

                        <div class="summary-label">Disetujui Oleh</div>
                        <div class="summary-value">{{ $approvedBy }}</div>

                        <div class="summary-label">Waktu Persetujuan</div>
                        <div class="summary-value">{{ $approvedAtFormatted }}</div>

                        <div class="summary-label">Link Verifikasi</div>
                        <div class="summary-value mb-3">
                            @if ($verificationUrl)
                                <div class="verification-link-card">
                                    <a href="{{ $verificationUrl }}" target="_blank" rel="noopener noreferrer"
                                        class="btn btn-success">
                                        Buka Halaman Verifikasi
                                    </a>
                                    <div class="verification-link-url">{{ $verificationUrl }}</div>
                                </div>
                            @else
                                -
                            @endif
                        </div>

                        <div class="summary-label">Token Verifikasi</div>
                        <div class="summary-value">{{ $tokenLabel }}</div>
                    </div>
                </div>

                @if ($fileFinal && file_exists(public_path($fileFinal)))
                    <hr class="my-4">
                    <h5 class="mb-3">Preview Dokumen Disposisi</h5>
                    <iframe src="{{ asset($fileFinal) }}" width="100%" height="700"
                        style="border: 1px solid #e5e7eb; border-radius: 16px;"></iframe>
                @endif
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('a[target="_blank"]').forEach(function(link) {
                link.addEventListener('click', function() {
                    link.classList.add('disabled');
                    window.setTimeout(function() {
                        link.classList.remove('disabled');
                    }, 1200);
                });
            });
        });
    </script>
</body>

</html>
