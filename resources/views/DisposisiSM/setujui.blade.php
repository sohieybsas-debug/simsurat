<div class="modal fade" id="setujuiModal{{ $item->id_disposisi }}" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            @php
                $suratMasuk = $item->suratMasuk;
            @endphp

            <form action="{{ route('disposisiMasuk.setujui', $item->id_disposisi) }}" method="POST">
                @csrf
                @method('PATCH')

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Setujui</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    @if (auth()->user()->isPimpinan2())
                        <p>Surat ini akan disetujui oleh Pimpinan 2. Setelah itu surat bisa diajukan ke Pimpinan 1 tanpa menghapus riwayat di Pimpinan 2.</p>
                    @else
                        <p>Surat ini akan diputuskan final oleh Pimpinan 1.</p>
                    @endif

                    <p class="mb-2">Nomor surat:</p>
                    <strong>{{ $suratMasuk?->nomor_surat ?? '-' }}</strong>

                    <div class="mt-3">
                        <label class="form-label">Catatan Opsional</label>
                        <textarea name="catatan" class="form-control" rows="3"
                            placeholder="Isi jika ingin menambahkan catatan">{{ auth()->user()->isPimpinan2() ? $item->catatan_pimpinan_2 : $item->catatan_pimpinan_1 }}</textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        @if (auth()->user()->isPimpinan2())
                            Setujui
                        @else
                            Setujui Final
                        @endif
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>
