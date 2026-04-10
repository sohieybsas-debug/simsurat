@php
    $approvedAtFormatted = $surat->approved_at
        ? $surat->approved_at->copy()->locale('id')->translatedFormat('d F Y H:i')
        : null;
    $verificationUrl = $surat->approval_verification_url;
@endphp

<div class="mt-4">
    <h6 class="fw-bold mb-3">Tanda Tangan Digital</h6>

    @if ($surat->disposisi?->status === 'disetujui' && $verificationUrl)
        <div class="border rounded p-3 bg-light">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <p class="mb-1"><strong>Status:</strong> Disetujui Pimpinan</p>
                    <p class="mb-1"><strong>Disetujui oleh:</strong> {{ $surat->approvedBy->name ?? 'Pimpinan' }}</p>
                    <p class="mb-1"><strong>Waktu persetujuan:</strong> {{ $approvedAtFormatted }}</p>
                    <p class="mb-2"><strong>Verifikasi:</strong> <a href="{{ $verificationUrl }}" target="_blank"
                            data-loading-link data-loading-text="Membuka halaman verifikasi...">{{ $verificationUrl }}</a></p>
                    <p class="text-muted mb-0">
                        Scan QR untuk membuka halaman verifikasi dan memastikan surat ini benar-benar sudah disetujui.
                    </p>
                </div>
                <div class="col-md-4 text-center mt-3 mt-md-0">
                    <div class="d-inline-block bg-white p-2 rounded border">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(170)->margin(1)->generate($verificationUrl) !!}
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-secondary mb-0">
            QR tanda tangan digital akan muncul otomatis setelah surat keluar disetujui oleh pimpinan.
        </div>
    @endif
</div>
