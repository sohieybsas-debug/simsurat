{{-- Modal Revisi --}}
<div class="modal fade" id="revisiModal{{ $item->id }}">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('disposisi.revisi', $item->id) }}">
            @csrf @method('PATCH')
            <div class="modal-content">
                <div class="modal-header">
                    <h5>Minta Revisi</h5>
                </div>
                <div class="modal-body">
                    <textarea name="catatan" class="form-control" placeholder="Catatan revisi..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-warning">Kirim Revisi</button>
                </div>
            </div>
        </form>
    </div>
</div>
