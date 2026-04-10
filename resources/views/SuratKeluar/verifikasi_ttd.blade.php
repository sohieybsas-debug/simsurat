<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Tanda Tangan Surat Keluar</title>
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
        $approvedAtFormatted = $surat->approved_at
            ? $surat->approved_at->copy()->locale('id')->translatedFormat('d F Y H:i')
            : '-';
        $fileSurat = 'uploadsk/' . $surat->file_surat;
        $extension = strtolower(pathinfo($surat->file_surat ?? '', PATHINFO_EXTENSION));
    @endphp

    <div class="container verification-shell">
        <div class="card card-soft">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
                    <div>
                        <h2 class="mb-1">Verifikasi Tanda Tangan Digital</h2>
                        <p class="text-muted mb-0">Surat ini telah diverifikasi melalui QR tanda tangan digital pimpinan.</p>
                    </div>
                    <span class="badge bg-success mt-3 mt-md-0 px-3 py-2">Valid</span>
                </div>

                <div class="alert alert-success">
                    Surat keluar dengan nomor <strong>{{ $surat->nomor_surat }}</strong> tercatat sudah disetujui.
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="summary-label">Nomor Surat</div>
                        <div class="summary-value">{{ $surat->nomor_surat }}</div>

                        <div class="summary-label">Perihal</div>
                        <div class="summary-value">{{ $surat->perihal }}</div>

                        <div class="summary-label">Tujuan</div>
                        <div class="summary-value">{{ $surat->tujuan }}</div>

                        <div class="summary-label">Tanggal Surat</div>
                        <div class="summary-value">{{ $surat->tanggal_surat_formatted }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="summary-label">Disetujui Oleh</div>
                        <div class="summary-value">{{ $surat->approvedBy->name ?? 'Pimpinan' }}</div>

                        <div class="summary-label">Waktu Persetujuan</div>
                        <div class="summary-value">{{ $approvedAtFormatted }}</div>

                        <div class="summary-label">Link Verifikasi</div>
                        <div class="summary-value mb-3">
                            @if ($surat->approval_verification_url)
                                <div class="verification-link-card">
                                    <a href="{{ $surat->approval_verification_url }}" target="_blank" rel="noopener noreferrer"
                                        class="btn btn-success">
                                        Buka Halaman Verifikasi
                                    </a>
                                    <div class="verification-link-url">{{ $surat->approval_verification_url }}</div>
                                </div>
                            @else
                                -
                            @endif
                        </div>

                        <div class="summary-label">Token Verifikasi</div>
                        <div class="summary-value">{{ $surat->approval_qr_token }}</div>
                    </div>
                </div>

                @if ($surat->file_surat && file_exists(public_path($fileSurat)))
                    <hr class="my-4">
                    <h5 class="mb-3">Preview Surat</h5>

                    @if (in_array($extension, ['pdf', 'html']))
                        <iframe src="{{ asset($fileSurat) }}" width="100%" height="700" style="border: 1px solid #e5e7eb; border-radius: 16px;">
                        </iframe>
                    @else
                        <a href="{{ asset($fileSurat) }}" target="_blank" class="btn btn-primary">Buka File Surat</a>
                    @endif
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
