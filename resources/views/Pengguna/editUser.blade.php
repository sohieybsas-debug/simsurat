<!-- Modal Tambah Surat -->
<div class="modal fade" id="editModal{{ $user->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $user->id }}"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('User.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahUserModalLabel">Edit Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama</label>
                        <input type="text" name="name" class="form-control" value="{{ $user->name }}">
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="username" name="username" class="form-control" value="{{ $user->username }}">
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select name="role" class="form-control" required>
                            <option value="Admin" {{ $user->isAdmin() ? 'selected' : '' }}>
                                Admin
                            </option>
                            <option value="Pimpinan 1" {{ $user->isPimpinan1() || $user->roleMatches('Kepala Sekolah') ? 'selected' : '' }}>
                                Pimpinan 1
                            </option>
                            <option value="Pimpinan 2" {{ $user->isPimpinan2() ? 'selected' : '' }}>
                                Pimpinan 2
                            </option>
                            <option value="User" {{ $user->roleMatches('User', 'user') ? 'selected' : '' }}>
                                User
                            </option>
                        </select>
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
