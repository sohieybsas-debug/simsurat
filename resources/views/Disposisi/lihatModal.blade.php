{{-- Modal Lihat Surat --}}
<div class="modal fade" id="lihatModal{{ $item->id_disposisi }}" tabindex="-1"
    aria-labelledby="lihatModalLabel{{ $item->id_disposisi }}" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            {{-- Header --}}
            <div class="modal-header">
                <h5 class="modal-title" id="lihatModalLabel{{ $item->id_disposisi }}">
                    Detail Surat Keluar
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- Body --}}
            <div class="modal-body">

                {{-- Informasi Surat --}}
                <div class="mb-3">
                    <p><strong>Nomor Surat :</strong> {{ $item->suratKeluar->nomor_surat }}</p>
                    <p><strong>Tujuan :</strong> {{ $item->suratKeluar->tujuan }}</p>
                    <p><strong>Tanggal Surat :</strong> {{ $item->suratKeluar->tanggal_surat_formatted }}</p>
                    <p><strong>Perihal :</strong> {{ $item->suratKeluar->perihal }}</p>
                </div>

                <hr>

                {{-- File Surat --}}
                <h6 class="fw-bold mb-2">File Surat</h6>

                @php
                    $printableFileName = $item->suratKeluar->printable_file_name;
                    $fileSurat = 'uploadsk/' . $printableFileName;
                    $extension = strtolower(pathinfo($printableFileName ?? '', PATHINFO_EXTENSION));
                @endphp

                @if ($item->suratKeluar->file_surat_signed)
                    <div class="alert alert-success">
                        File final bertanda tangan digital sudah siap diprint.
                    </div>
                @endif

                @if ($printableFileName && file_exists(public_path($fileSurat)))
                    @if (in_array($extension, ['pdf', 'html']))
                        <iframe src="{{ asset($fileSurat) }}" width="100%" height="600" style="border: none;">
                        </iframe>
                    @else
                        <div class="alert alert-info mb-0">
                            File surat tersedia, tetapi preview langsung tidak didukung untuk format ini.
                            <a href="{{ asset($fileSurat) }}" target="_blank" class="btn btn-primary btn-sm ml-2"
                                data-loading-link data-loading-text="Membuka file surat...">
                                Buka File
                            </a>
                        </div>
                    @endif
                @else
                    <p class="text-danger fst-italic">
                        File tidak tersedia atau belum diunggah.
                    </p>
                @endif

                @php($surat = $item->suratKeluar)
                @include('SuratKeluar.partials.digitalSignature')

            </div>

            {{-- Footer --}}
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    Kembali
                </button>
            </div>

        </div>
    </div>
</div>
{{-- End Modal Lihat Surat --}}
