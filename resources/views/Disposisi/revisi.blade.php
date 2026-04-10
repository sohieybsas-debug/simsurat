<div class="modal fade" id="revisiModal{{ $item->id_disposisi }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <form action="{{ route('disposisiKeluar.revisi', $item->id_disposisi) }}" method="POST"
                data-loading-text="Mengirim revisi surat keluar...">
                @csrf
                @method('PATCH')

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Revisi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="catatanRevisi{{ $item->id_disposisi }}" class="form-label">Catatan Revisi</label>
                        <textarea id="catatanRevisi{{ $item->id_disposisi }}" name="catatan" class="form-control" rows="4" required>{{ old('catatan') }}</textarea>
                    </div>
                </div>


                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Kirim Revisi</button>
                </div>

            </form>

        </div>
    </div>
</div>
