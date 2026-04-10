<div class="modal fade" id="kirimUlangModal{{ $item->id_sm }}" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <form action="{{ route('disposisiMasuk.kirimUlang', $item->id_sm) }}" method="POST">
                @csrf
                @method('PATCH')

                  <!-- ID surat masuk -->   
                <input type="hidden" name="surat_masuk_id" value="{{ $item->id_sm }}">

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Kirim Ulang Disposisi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tujuan Disposisi</label>
                        <select name="ke_user_id" class="form-control" required>
                            <option value="">Pilih tujuan</option>
                            @foreach ($pimpinanUsers as $pimpinan)
                                <option value="{{ $pimpinan->id }}"
                                    @selected((int) $item->disposisi?->ke_user_id === (int) $pimpinan->id)>
                                    {{ $pimpinan->role }} - {{ $pimpinan->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Admin</label>
                        <textarea name="catatan" class="form-control" rows="3"
                            placeholder="Opsional">{{ $item->disposisi?->catatan_admin }}</textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Disposisi</button>
                </div>

            </form>

        </div>
    </div>
</div>
