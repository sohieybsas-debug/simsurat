@extends('layout.pusatView')
@section('title', 'Penarikan')

@section('content')
    <div class="content">
        <div class="page-inner">
            <div class="page-header">
                <h4 class="page-title">PENARIKAN</h4>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Data belum tersimpan.</strong>
                    <ul class="mb-0 mt-2 pl-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                data-bs-target="#tambahPenarikanModal">
                                <i class="bi bi-plus-square-fill mr-2"></i><span>Tambah</span>
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="basic-datatables" class="display table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Penarikan</th>
                                            <th>Jenis Bank</th>
                                            <th>Nominal</th>
                                            <th>Terhitung</th>
                                            <th>Tanggal</th>
                                            <th>Bukti</th>
                                            <th>Status</th>
                                            <th>Output</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr>
                                            <th>No</th>
                                            <th>Penarikan</th>
                                            <th>Jenis Bank</th>
                                            <th>Nominal</th>
                                            <th>Terhitung</th>
                                            <th>Tanggal</th>
                                            <th>Bukti</th>
                                            <th>Status</th>
                                            <th>Output</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </tfoot>
                                    <tbody>
                                        @foreach ($penarikan as $item)
                                            @php
                                                $disposisi = $item->disposisiPenarikan;
                                                $canDelete = ! $disposisi;
                                            @endphp
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $item->penarikan }}</td>
                                                <td>{{ $item->jenis_bank }}</td>
                                                <td>{{ $item->nominal_formatted }}</td>
                                                <td>{{ $item->terhitung ?: '-' }}</td>
                                                <td>{{ $item->tanggal_formatted }}</td>
                                                <td>
                                                    @if ($item->bukti_penarikan_url)
                                                        <a href="{{ $item->bukti_penarikan_url }}" target="_blank"
                                                            class="btn btn-info btn-sm">
                                                            Lihat Bukti
                                                        </a>
                                                    @else
                                                        <span class="text-muted">Belum ada</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($disposisi)
                                                        <span class="badge {{ $disposisi->status_badge_class }}">
                                                            {{ $disposisi->status_label }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">Belum dikirim</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($disposisi?->final_output_file_url)
                                                        <a href="{{ $disposisi->final_output_file_url }}" target="_blank"
                                                            class="btn btn-success btn-sm">
                                                            PDF Disposisi
                                                        </a>
                                                    @else
                                                        <span class="text-muted">Belum ada</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                                        data-bs-target="#editPenarikanModal{{ $item->id }}">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    @if ($canDelete)
                                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#hapusPenarikanModal{{ $item->id }}">
                                                            <i class="bi bi-trash-fill"></i>
                                                        </button>
                                                    @else
                                                        <button class="btn btn-danger btn-sm" type="button" disabled
                                                            title="Tidak bisa dihapus karena sudah memiliki disposisi">
                                                            <i class="bi bi-trash-fill"></i>
                                                        </button>
                                                    @endif
                                                    @if (! $disposisi)
                                                        <button class="btn btn-secondary btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#disposisiPenarikanModal{{ $item->id }}">
                                                            <i class="bi bi-send-fill"></i>
                                                        </button>
                                                    @elseif ($disposisi->canBeResubmittedBy(auth()->user()))
                                                        <button class="btn btn-secondary btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#kirimUlangPenarikanModal{{ $item->id }}">
                                                            <i class="bi bi-send-fill"></i>
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>

                                            <div class="modal fade" id="editPenarikanModal{{ $item->id }}" tabindex="-1"
                                                aria-hidden="true">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <form action="{{ route('Penarikan.update', $item->id) }}"
                                                            method="POST" enctype="multipart/form-data">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Edit Penarikan</h5>
                                                                <button type="button" class="close" data-bs-dismiss="modal"
                                                                    aria-label="Close">
                                                                    <span aria-hidden="true">&times;</span>
                                                                </button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="row">
                                                                    <div class="col-md-6 mb-3">
                                                                        <label class="form-label">Penarikan</label>
                                                                        <input type="text" name="penarikan"
                                                                            class="form-control"
                                                                            value="{{ old('penarikan', $item->penarikan) }}"
                                                                            required>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label class="form-label">Jenis Bank</label>
                                                                        <input type="text" name="jenis_bank"
                                                                            class="form-control"
                                                                            value="{{ old('jenis_bank', $item->jenis_bank) }}"
                                                                            required>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label class="form-label">Nominal</label>
                                                                        <div class="input-group">
                                                                            <div class="input-group-prepend">
                                                                                <span class="input-group-text">Rp</span>
                                                                            </div>
                                                                            <input type="number" name="nominal"
                                                                                class="form-control js-nominal-input"
                                                                                value="{{ old('nominal', (float) $item->nominal) }}"
                                                                                min="0" step="0.01" required>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <label class="form-label">Tanggal</label>
                                                                        <input type="date" name="tanggal"
                                                                            class="form-control"
                                                                            value="{{ old('tanggal', optional($item->tanggal)->format('Y-m-d')) }}"
                                                                            required>
                                                                    </div>
                                                                    <div class="col-md-12 mb-3">
                                                                        <label class="form-label">Terhitung</label>
                                                                        <textarea name="terhitung"
                                                                            class="form-control js-terhitung-input"
                                                                            rows="3" readonly>{{ old('terhitung', $item->terhitung ?: $item->terhitung_auto) }}</textarea>
                                                                    </div>
                                                                    <div class="col-md-12 mb-3">
                                                                        <label class="form-label">Foto Bukti Penarikan</label>
                                                                        <input type="file" name="bukti_penarikan"
                                                                            class="form-control js-bukti-input" accept=".jpg,.jpeg,.png">
                                                                        <small class="text-muted d-block mt-2">
                                                                            Kosongkan jika tidak ingin mengganti file.
                                                                        </small>
                                                                        <div class="mt-3">
                                                                            <div class="card border-0 shadow-sm">
                                                                                <div class="card-body p-3">
                                                                                    <div class="small text-muted mb-2">Preview bukti penarikan</div>
                                                                                    <img src="{{ $item->bukti_penarikan_url ?: '' }}"
                                                                                        alt="Preview bukti penarikan"
                                                                                        class="img-fluid rounded js-bukti-preview {{ $item->bukti_penarikan_url ? '' : 'd-none' }}"
                                                                                        style="max-height: 280px; object-fit: contain;">
                                                                                    <div class="text-muted small js-bukti-empty {{ $item->bukti_penarikan_url ? 'd-none' : '' }}">
                                                                                        Belum ada gambar bukti yang dipilih.
                                                                                    </div>
                                                                                    @if ($item->bukti_penarikan_url)
                                                                                        <a href="{{ $item->bukti_penarikan_url }}"
                                                                                            target="_blank" class="btn btn-info btn-sm mt-3">
                                                                                            Buka Bukti Saat Ini
                                                                                        </a>
                                                                                    @endif
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary"
                                                                    data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit"
                                                                    class="btn btn-primary">Simpan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal fade" id="hapusPenarikanModal{{ $item->id }}" tabindex="-1"
                                                aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form action="{{ route('Penarikan.destroy', $item->id) }}"
                                                            method="POST">
                                                            @csrf
                                                            @method('DELETE')
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Hapus Penarikan</h5>
                                                                <button type="button" class="close" data-bs-dismiss="modal"
                                                                    aria-label="Close">
                                                                    <span aria-hidden="true">&times;</span>
                                                                </button>
                                                            </div>
                                                            <div class="modal-body">
                                                                Yakin ingin menghapus data penarikan
                                                                <strong>{{ $item->penarikan }}</strong>?
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary"
                                                                    data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit"
                                                                    class="btn btn-danger">Hapus</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal fade" id="disposisiPenarikanModal{{ $item->id }}" tabindex="-1"
                                                aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form action="{{ route('DisposisiPenarikan.store') }}"
                                                            method="POST">
                                                            @csrf
                                                            <input type="hidden" name="penarikan_id"
                                                                value="{{ $item->id }}">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Kirim Disposisi Penarikan</h5>
                                                                <button type="button" class="close" data-bs-dismiss="modal"
                                                                    aria-label="Close">
                                                                    <span aria-hidden="true">&times;</span>
                                                                </button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p class="mb-2"><strong>Penarikan:</strong> {{ $item->penarikan }}</p>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Tujuan Pimpinan</label>
                                                                    <select name="ke_user_id" class="form-control" required>
                                                                        <option value="">Pilih tujuan</option>
                                                                        @foreach ($pimpinanUsers as $pimpinanUser)
                                                                            <option value="{{ $pimpinanUser->id }}">
                                                                                {{ $pimpinanUser->name }} - {{ $pimpinanUser->role }}
                                                                            </option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                <div class="mb-0">
                                                                    <label class="form-label">Catatan Admin</label>
                                                                    <textarea name="catatan" class="form-control" rows="4"
                                                                        placeholder="Opsional"></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary"
                                                                    data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Kirim</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            @if ($disposisi)
                                                <div class="modal fade" id="kirimUlangPenarikanModal{{ $item->id }}" tabindex="-1"
                                                    aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <form action="{{ route('disposisiPenarikan.kirimUlang', $item->id) }}"
                                                                method="POST">
                                                                @csrf
                                                                @method('PATCH')
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Kirim Ulang Disposisi Penarikan</h5>
                                                                    <button type="button" class="close" data-bs-dismiss="modal"
                                                                        aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span>
                                                                    </button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p class="mb-2"><strong>Penarikan:</strong> {{ $item->penarikan }}</p>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Tujuan Pimpinan</label>
                                                                        <select name="ke_user_id" class="form-control" required>
                                                                            <option value="">Pilih tujuan</option>
                                                                            @foreach ($pimpinanUsers as $pimpinanUser)
                                                                                <option value="{{ $pimpinanUser->id }}"
                                                                                    @selected((int) $disposisi->ke_user_id === (int) $pimpinanUser->id)>
                                                                                    {{ $pimpinanUser->name }} - {{ $pimpinanUser->role }}
                                                                                </option>
                                                                            @endforeach
                                                                        </select>
                                                                    </div>
                                                                    <div class="mb-0">
                                                                        <label class="form-label">Catatan Admin</label>
                                                                        <textarea name="catatan" class="form-control" rows="4"
                                                                            placeholder="Opsional">{{ $disposisi->catatan_admin }}</textarea>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary"
                                                                        data-bs-dismiss="modal">Batal</button>
                                                                    <button type="submit" class="btn btn-primary">Kirim Ulang</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="tambahPenarikanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="{{ route('Penarikan.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Penarikan</h5>
                        <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Penarikan</label>
                                <input type="text" name="penarikan" class="form-control"
                                    value="{{ old('penarikan') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis Bank</label>
                                <input type="text" name="jenis_bank" class="form-control"
                                    value="{{ old('jenis_bank') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nominal</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="number" name="nominal" class="form-control js-nominal-input"
                                        value="{{ old('nominal') }}" min="0" step="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal</label>
                                <input type="date" name="tanggal" class="form-control"
                                    value="{{ old('tanggal') }}" required>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Terhitung</label>
                                <textarea name="terhitung" class="form-control js-terhitung-input" rows="3" readonly>{{ old('terhitung') }}</textarea>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Foto Bukti Penarikan</label>
                                <input type="file" name="bukti_penarikan" class="form-control js-bukti-input"
                                    accept=".jpg,.jpeg,.png" required>
                                <small class="text-muted d-block mt-2">
                                    Upload foto bukti penarikan format JPG, JPEG, atau PNG.
                                </small>
                                <div class="mt-3">
                                    <div class="card border-0 shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="small text-muted mb-2">Preview bukti penarikan</div>
                                            <img src="" alt="Preview bukti penarikan"
                                                class="img-fluid rounded js-bukti-preview d-none"
                                                style="max-height: 280px; object-fit: contain;">
                                            <div class="text-muted small js-bukti-empty">
                                                Belum ada gambar bukti yang dipilih.
                                            </div>
                                        </div>
                                    </div>
                                </div>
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
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

                function spell(value) {
                    value = Math.abs(parseInt(value || 0, 10));

                    if (value < 12) return ' ' + words[value];
                    if (value < 20) return spell(value - 10) + ' belas';
                    if (value < 100) return spell(Math.floor(value / 10)) + ' puluh' + spell(value % 10);
                    if (value < 200) return ' seratus' + spell(value - 100);
                    if (value < 1000) return spell(Math.floor(value / 100)) + ' ratus' + spell(value % 100);
                    if (value < 2000) return ' seribu' + spell(value - 1000);
                    if (value < 1000000) return spell(Math.floor(value / 1000)) + ' ribu' + spell(value % 1000);
                    if (value < 1000000000) return spell(Math.floor(value / 1000000)) + ' juta' + spell(value % 1000000);
                    if (value < 1000000000000) return spell(Math.floor(value / 1000000000)) + ' miliar' + spell(value % 1000000000);

                    return spell(Math.floor(value / 1000000000000)) + ' triliun' + spell(value % 1000000000000);
                }

                function toTerbilang(rawValue) {
                    const parsed = Number(rawValue || 0);
                    const normalized = Number.isFinite(parsed) ? parsed : 0;
                    const rupiah = Math.floor(normalized);
                    const sen = Math.round((normalized - rupiah) * 100);
                    let result = (spell(rupiah).trim() || 'nol');

                    result = result.charAt(0).toUpperCase() + result.slice(1) + ' rupiah';

                    if (sen > 0) {
                        result += ' ' + spell(sen).trim() + ' sen';
                    }

                    return result;
                }

                document.querySelectorAll('.modal-content').forEach(function(modalContent) {
                    const nominalInput = modalContent.querySelector('.js-nominal-input');
                    const terhitungInput = modalContent.querySelector('.js-terhitung-input');
                    const buktiInput = modalContent.querySelector('.js-bukti-input');
                    const buktiPreview = modalContent.querySelector('.js-bukti-preview');
                    const buktiEmpty = modalContent.querySelector('.js-bukti-empty');

                    if (nominalInput && terhitungInput) {
                        function syncTerhitung() {
                            terhitungInput.value = toTerbilang(nominalInput.value);
                        }

                        nominalInput.addEventListener('input', syncTerhitung);
                        syncTerhitung();
                    }

                    if (buktiInput && buktiPreview && buktiEmpty) {
                        buktiInput.addEventListener('change', function(event) {
                            const file = event.target.files && event.target.files[0];

                            if (!file) {
                                if (!buktiPreview.getAttribute('src')) {
                                    buktiPreview.classList.add('d-none');
                                    buktiEmpty.classList.remove('d-none');
                                }
                                return;
                            }

                            const objectUrl = URL.createObjectURL(file);
                            buktiPreview.src = objectUrl;
                            buktiPreview.classList.remove('d-none');
                            buktiEmpty.classList.add('d-none');
                        });
                    }
                });
            });
        </script>
    @endpush
@endsection
