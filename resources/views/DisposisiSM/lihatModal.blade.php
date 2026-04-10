{{-- Modal Lihat Surat --}}
<div class="modal fade" id="lihatModal{{ $item->id_disposisi }}" tabindex="-1"
    aria-labelledby="lihatModalLabel{{ $item->id_disposisi }}" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            {{-- Header --}}
            <div class="modal-header">
                <h5 class="modal-title" id="lihatModalLabel{{ $item->id_disposisi }}">
                    Detail Surat Masuk
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- Body --}}
            <div class="modal-body">
                @php
                    $suratMasuk = $item->suratMasuk;
                    $fileSurat = $suratMasuk?->file_surat ? 'uploads/' . $suratMasuk->file_surat : null;
                @endphp

                {{-- Informasi Surat --}}
                <div class="mb-3">
                    <p><strong>Nomor Surat :</strong> {{ $suratMasuk?->nomor_surat ?? '-' }}</p>
                    <p><strong>Pengirim :</strong> {{ $suratMasuk?->pengirim ?? '-' }}</p>
                    <p><strong>Tanggal Surat :</strong> {{ $suratMasuk?->tanggal_surat_formatted ?? '-' }}</p>
                    <p><strong>Tanggal Diterima :</strong> {{ $suratMasuk?->tanggal_diterima_formatted ?? '-' }}</p>
                    <p><strong>Pengajuan :</strong> {{ $suratMasuk?->pengajuan ?: '-' }}</p>
                    <p><strong>Laporan :</strong> {{ $suratMasuk?->laporan ?: '-' }}</p>
                    <p><strong>Jenis Surat :</strong> {{ $suratMasuk?->jenis_surat ?: '-' }}</p>
                    <p><strong>Tanggal Pengajuan/Laporan/Surat :</strong> {{ $suratMasuk?->tanggal_administrasi_formatted ?: '-' }}</p>
                    <p><strong>Nomor Arsip :</strong> {{ $suratMasuk?->nomor_arsip ?: '-' }}</p>
                    <p><strong>Perihal :</strong> {{ $suratMasuk?->perihal ?? '-' }}</p>
                    <p><strong>Tujuan Awal :</strong> {{ $item->tujuan_role ?? '-' }}</p>
                    <p><strong>Penerima Saat Ini :</strong> {{ $item->keUser->name ?? '-' }}</p>
                    <p><strong>Status :</strong> {{ $item->status_label }}</p>
                    <p><strong>Catatan Admin :</strong> {{ $item->catatan_admin ?: '-' }}</p>
                    <p><strong>Catatan Pimpinan 2 :</strong> {{ $item->catatan_pimpinan_2 ?: '-' }}</p>
                    <p><strong>Catatan Pimpinan 1 :</strong> {{ $item->catatan_pimpinan_1 ?: '-' }}</p>
                </div>

                <hr>

                {{-- File Surat --}}
                <h6 class="fw-bold mb-2">File Surat</h6>

                @if ($fileSurat && file_exists(public_path($fileSurat)))
                    <iframe src="{{ asset($fileSurat) }}" width="100%" height="600" style="border: none;">
                    </iframe>
                @else
                    <p class="text-danger fst-italic">
                        File tidak tersedia atau belum diunggah.
                    </p>
                @endif

                @if ($item->final_output_file_url)
                    <hr>
                    <h6 class="fw-bold mb-2">File Disposisi</h6>
                    <a href="{{ $item->final_output_file_url }}" target="_blank" class="btn btn-success btn-sm">
                        Buka PDF Disposisi
                    </a>
                @endif

                @php($disposisi = $item)
                @include('DisposisiSM.partials.digitalSignature')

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
