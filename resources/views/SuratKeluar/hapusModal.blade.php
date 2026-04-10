<div class="modal fade" id="hapusModal{{ $item->id_sk }}" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <form action="{{ route('SuratKeluar.destroy', $item->id_sk) }}" method="POST"
                data-loading-text="Menghapus surat keluar...">
                @csrf
                @method('DELETE')

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <p>Yakin ingin menghapus surat keluar dengan nomor:</p>
                    <strong>{{ $item->nomor_surat }}</strong> ?
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>

            </form>

        </div>
    </div>
</div>
