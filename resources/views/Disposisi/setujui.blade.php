<div class="modal fade" id="setujuiModal{{ $item->id_disposisi }}" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <form action="{{ route('disposisiKeluar.setujui', $item->id_disposisi) }}" method="POST"
                data-loading-text="Menyetujui surat dan membuat QR digital...">
                @csrf
                @method('PATCH')

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Setujui</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <p>Yakin ingin Setujui surat keluar dengan nomor:</p>
                    <strong>{{ $item->suratKeluar->nomor_surat }}</strong> ?
                    <p class="text-muted mt-3 mb-0">
                        Setelah disetujui, sistem akan membuat tanda tangan digital QR otomatis untuk surat ini.
                    </p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Setujui</button>
                </div>

            </form>

        </div>
    </div>
</div>
