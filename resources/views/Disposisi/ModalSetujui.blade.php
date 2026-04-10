{{-- Modal Setujui --}}
<div class="modal fade" id="approveModal{{ $item->id }}">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('disposisi.setujui', $item->id) }}">
            @csrf @method('PATCH')
            <div class="modal-content">
                <div class="modal-header">
                    <h5>Setujui Surat</h5>
                </div>
                <div class="modal-body">
                    Yakin menyetujui surat ini?
                </div>
                <div class="modal-footer">
                    <button class="btn btn-success">Ya, Setujui</button>
                </div>
            </div>
        </form>
    </div>
</div>
