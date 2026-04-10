<div class="modal fade" id="tolakModal{{ $item->id_disposisi }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('disposisiMasuk.tolak', $item->id_disposisi) }}" method="POST">
                @csrf
                @method('PATCH')

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Tolak</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <p class="mb-3">Disposisi akan dikembalikan ke admin dengan catatan penolakan.</p>

                    <div class="mb-3">
                        <label class="form-label">Catatan Penolakan</label>
                        <textarea name="catatan" class="form-control" rows="3" required></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Tolak</button>
                </div>
            </form>
        </div>
    </div>
</div>
