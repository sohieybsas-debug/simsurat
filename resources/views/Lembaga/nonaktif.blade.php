<div class="modal fade" id="status{{ $lembaga->id_lembaga }}" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <form action="{{ route('lembaga.nonaktif', $lembaga->id_lembaga) }}" method="POST">
                @csrf
                @method('PATCH')

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <p>Yakin ingin Menonaktifkan lembaga dengan nama:</p>
                    <strong>{{ $lembaga->nama_lembaga }}</strong> ?
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Nonaktifkan</button>
                </div>

            </form>

        </div>
    </div>
</div>