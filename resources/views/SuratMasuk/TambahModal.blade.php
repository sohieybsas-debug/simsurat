<!-- Modal Tambah Surat -->
<div class="modal fade" id="tambahSuratModal" tabindex="-1" aria-labelledby="tambahSuratModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('SuratMasuk.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahSuratModalLabel">Tambah Surat Masuk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nomor_surat" class="form-label">Nomor Surat</label>
                        <input type="text" name="nomor_surat" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="tanggal_surat" class="form-label">Tanggal Surat</label>
                        <input type="date" name="tanggal_surat" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="tanggal_diterima" class="form-label">Tanggal Diterima</label>
                        <input type="date" name="tanggal_diterima" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="pengirim" class="form-label">Pengirim</label>
                        <input type="text" name="pengirim" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="pengajuan" class="form-label">Pengajuan</label>
                        <input type="text" name="pengajuan" class="form-control"
                            placeholder="Opsional, diisi admin">
                    </div>

                    <div class="mb-3">
                        <label for="laporan" class="form-label">Laporan</label>
                        <input type="text" name="laporan" class="form-control"
                            placeholder="Opsional, diisi admin">
                    </div>

                    <div class="mb-3">
                        <label for="jenis_surat" class="form-label">Jenis Surat</label>
                        <input type="text" name="jenis_surat" class="form-control"
                            placeholder="Contoh: Surat Undangan">
                    </div>

                    <div class="mb-3">
                        <label for="tanggal_administrasi" class="form-label">Tanggal Pengajuan/Laporan/Surat</label>
                        <input type="date" name="tanggal_administrasi" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label for="nomor_arsip" class="form-label">Nomor Arsip</label>
                        <input type="text" name="nomor_arsip" class="form-control" placeholder="Opsional">
                    </div>

                    <div class="mb-3">
                        <label for="perihal" class="form-label">Perihal</label>
                        <input type="text" name="perihal" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="file_surat" class="form-label">Upload Surat (PDF/DOC/DOCX)</label>
                        <input type="file" name="file_surat" class="form-control" accept=".pdf,.doc,.docx">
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
