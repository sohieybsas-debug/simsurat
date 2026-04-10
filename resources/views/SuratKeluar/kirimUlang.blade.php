@php
    $pimpinanUsers = collect($users ?? [])
        ->filter(fn ($user) => (int) $user->lembaga_id === (int) auth()->user()->lembaga_id && $user->isPimpinan())
        ->sortBy(fn ($user) => $user->dispositionPriority())
        ->values();
@endphp
<div class="modal fade" id="kirimUlangModal{{ $item->id_sk }}" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <form action="{{ route('disposisiKeluar.kirimUlang', $item->id_sk) }}" method="POST"
                data-loading-text="Mengirim ulang disposisi...">
                @csrf
                @method('PATCH')

                  <!-- ID surat masuk -->   
                <input type="hidden" name="surat_keluar_id" value="{{ $item->id_sk }}">

                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Kirim Ulang Disposisi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tujuan Disposisi</label>
                        <select name="ke_user_id" class="form-control" required>
                            <option value="">-- Pilih Pimpinan --</option>
                            @foreach ($pimpinanUsers as $pimpinanUser)
                                <option value="{{ $pimpinanUser->id }}"
                                    {{ (int) ($item->disposisi->ke_user_id ?? 0) === (int) $pimpinanUser->id ? 'selected' : '' }}>
                                    {{ $pimpinanUser->role }} - {{ $pimpinanUser->name }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-2">
                            Anda bisa mengirim ulang ke Pimpinan 1 atau Pimpinan 2.
                        </small>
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
