@php
    $approvalBlocks = [];

    if ($disposisi->hasPimpinan2Approval() && $disposisi->pimpinan_2_approval_verification_url) {
        $approvalBlocks[] = [
            'title' => 'Verifikasi Pimpinan 2',
            'status' => 'Disetujui Pimpinan 2',
            'approved_by' => $disposisi->approvedByPimpinan2->name ?? 'Pimpinan 2',
            'approved_at' => $disposisi->approved_pimpinan_2_at
                ? $disposisi->approved_pimpinan_2_at->copy()->locale('id')->translatedFormat('d F Y H:i')
                : '-',
            'verification_url' => $disposisi->pimpinan_2_approval_verification_url,
        ];
    }

    if ($disposisi->hasPimpinan1Approval() && $disposisi->pimpinan_1_approval_verification_url) {
        $approvalBlocks[] = [
            'title' => 'Verifikasi Pimpinan 1',
            'status' => 'Disetujui Final',
            'approved_by' => $disposisi->approvedBy->name ?? 'Pimpinan 1',
            'approved_at' => $disposisi->approved_at
                ? $disposisi->approved_at->copy()->locale('id')->translatedFormat('d F Y H:i')
                : '-',
            'verification_url' => $disposisi->pimpinan_1_approval_verification_url,
        ];
    }
@endphp

<div class="mt-4">
    <h6 class="fw-bold mb-3">Tanda Tangan Digital</h6>

    @if ($approvalBlocks !== [])
        @foreach ($approvalBlocks as $approvalBlock)
            <div class="border rounded p-3 bg-light {{ $loop->first ? '' : 'mt-3' }}">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <p class="mb-1"><strong>Status:</strong> {{ $approvalBlock['status'] }}</p>
                        <p class="mb-1"><strong>Disetujui oleh:</strong> {{ $approvalBlock['approved_by'] }}</p>
                        <p class="mb-1"><strong>Waktu persetujuan:</strong> {{ $approvalBlock['approved_at'] }}</p>
                        <p class="mb-2">
                            <strong>{{ $approvalBlock['title'] }}:</strong>
                            <a href="{{ $approvalBlock['verification_url'] }}" target="_blank" rel="noopener noreferrer"
                                class="btn btn-sm btn-outline-success ms-1" data-loading-link
                                data-loading-text="Membuka halaman verifikasi...">
                                Buka Verifikasi
                            </a>
                        </p>
                        <p class="text-muted small mb-2" style="word-break: break-all;">
                            {{ $approvalBlock['verification_url'] }}
                        </p>
                        <p class="text-muted mb-0">
                            Scan QR untuk membuka halaman verifikasi dan memastikan approval pada tahap ini benar-benar tercatat.
                        </p>
                    </div>
                    <div class="col-md-4 text-center mt-3 mt-md-0">
                        <div class="d-inline-block bg-white p-2 rounded border">
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(170)->margin(1)->generate($approvalBlock['verification_url']) !!}
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @else
        <div class="alert alert-secondary mb-0">
            QR tanda tangan digital akan muncul otomatis setelah disposisi surat masuk disetujui oleh pimpinan.
        </div>
    @endif
</div>
