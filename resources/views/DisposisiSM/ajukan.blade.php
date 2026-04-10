<div class="modal fade" id="ajukanModal{{ $item->id_disposisi }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            @php
                $suratMasuk = $item->suratMasuk;
            @endphp

            <form action="{{ route('disposisiMasuk.ajukan', $item->id_disposisi) }}" method="POST">
                @csrf
                @method('PATCH')

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Ajukan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <p>Surat ini akan diajukan ke Pimpinan 1. Riwayatnya tetap tersimpan di daftar Pimpinan 2.</p>

                    <p class="mb-2">Nomor surat:</p>
                    <strong>{{ $suratMasuk?->nomor_surat ?? '-' }}</strong>

                    <div class="mt-3">
                        <label class="form-label">Catatan Pimpinan 2</label>
                        <textarea name="catatan" class="form-control" rows="3"
                            placeholder="Opsional">{{ $item->catatan_pimpinan_2 }}</textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Ajukan ke P1</button>
                </div>

            </form>

        </div>
    </div>
</div>
