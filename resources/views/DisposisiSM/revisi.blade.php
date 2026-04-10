<div class="modal fade" id="revisiModal{{ $item->id_disposisi }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <form action="{{ route('disposisiMasuk.revisi', $item->id_disposisi) }}" method="POST">
                @csrf
                @method('PATCH')

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Revisi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <p class="mb-3">Surat akan dikembalikan ke admin untuk diperbaiki lalu diajukan ulang.</p>

                    <div class="mb-3">
                        <label for="catatan" class="form-label">Catatan Revisi</label>
                        <textarea name="catatan" class="form-control" rows="3" required></textarea>
                    </div>
                </div>


                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Revisi</button>
                </div>

            </form>

        </div>
    </div>
</div>
