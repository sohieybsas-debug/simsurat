<!-- Modal Tambah Surat -->
<div class="modal fade" id="editModal{{ $lembaga->id_lembaga }}" tabindex="-1" aria-labelledby="editModalLabel{{ $lembaga->id_lembaga }}" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('lembaga.update', $lembaga->id_lembaga) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel{{ $lembaga->id_lembaga }}">Edit Lembaga</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nama_lembaga" class="form-label">Nama Lembaga</label>
                        <input type="text" name="nama_lembaga" class="form-control"  value="{{ $lembaga->nama_lembaga }}">
                    </div>
                    <div class="mb-3">
                        <label for="kode_lembaga" class="form-label">Kode Lembaga</label>
                        <input type="text" name="kode_lembaga" class="form-control"
                            value="{{ $lembaga->kode_lembaga }}">
                    </div>
                    <select name="jenjang" id="jenjang" class="form-control">
                        <option value="{{ $lembaga->jenjang }}">{{ $lembaga->jenjang }}</option>
                        <option value="Madrasah Ibtidaiyah (MI)">Madrasah Ibtidaiyah (MI)</option>
                        <option value="Madrasah Tsanawiyah (MTs)">Madrasah Tsanawiyah (MTs)</option>
                        <option value="Sekolah Menengah Atas (SMA)">Sekolah Menengah Atas (SMA)</option>
                    </select>
                    <div class="mt-3">
                        <label for="nomor_surat_format" class="form-label">Format Nomor Surat</label>
                        <input type="text" name="nomor_surat_format" class="form-control"
                            value="{{ $lembaga->nomor_surat_format ?: \App\Support\SuratNumberGenerator::DEFAULT_FORMAT }}">
                        <small class="text-muted d-block mt-2">
                            Token: `{nomor}`, `{nomor_pad}`, `{kode_lembaga}`, `{kode_surat}`, `{bulan}`,
                            `{bulan_pad}`, `{bulan_romawi}`, `{tahun}`, `{tahun_short}`, `{lembaga}`, `{jenjang}`.
                        </small>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <label for="nomor_surat_reset" class="form-label">Reset Nomor</label>
                            <select name="nomor_surat_reset" class="form-control" required>
                                <option value="yearly" {{ ($lembaga->nomor_surat_reset ?? 'yearly') === 'yearly' ? 'selected' : '' }}>Tahunan</option>
                                <option value="monthly" {{ ($lembaga->nomor_surat_reset ?? 'yearly') === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                                <option value="never" {{ ($lembaga->nomor_surat_reset ?? 'yearly') === 'never' ? 'selected' : '' }}>Tidak Reset</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="nomor_surat_digit" class="form-label">Digit Nomor Urut</label>
                            <input type="number" name="nomor_surat_digit" class="form-control" min="1" max="10"
                                value="{{ $lembaga->nomor_surat_digit ?? 3 }}" required>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- End Modal Tambah Surat -->
