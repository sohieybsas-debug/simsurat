@extends('layout.pusatView')

@section('title', 'Disposisi Penarikan')

@section('content')
    <div class="content">
        <div class="page-inner">
            <div class="page-header">
                <h4 class="page-title">Disposisi Penarikan</h4>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header"></div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="basic-datatables" class="display table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Penarikan</th>
                                            <th>Jenis Bank</th>
                                            <th>Nominal</th>
                                            <th>Tanggal</th>
                                            <th>Admin</th>
                                            <th>Tujuan Awal</th>
                                            <th>Catatan</th>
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
                                            <th>Tanggal</th>
                                            <th>Admin</th>
                                            <th>Tujuan Awal</th>
                                            <th>Catatan</th>
                                            <th>Status</th>
                                            <th>Output</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </tfoot>
                                    <tbody>
                                        @foreach ($disposisi as $item)
                                            @php
                                                $penarikan = $item->penarikan;
                                            @endphp
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $penarikan?->penarikan ?? '-' }}</td>
                                                <td>{{ $penarikan?->jenis_bank ?? '-' }}</td>
                                                <td>{{ $penarikan?->nominal_formatted ?? '-' }}</td>
                                                <td>{{ $penarikan?->tanggal_formatted ?? '-' }}</td>
                                                <td>{{ $item->dariUser->name ?? '-' }}</td>
                                                <td>{{ $item->tujuan_role ?? '-' }}</td>
                                                <td>{{ $item->catatan ?: '-' }}</td>
                                                <td>
                                                    <span class="badge {{ $item->status_badge_class }}">
                                                        {{ $item->status_label }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @if ($item->final_output_file_url)
                                                        <a href="{{ $item->final_output_file_url }}" target="_blank"
                                                            class="btn btn-sm btn-success">
                                                            PDF Disposisi
                                                        </a>
                                                    @else
                                                        <span class="text-muted">Belum ada</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal"
                                                        data-bs-target="#lihatModal{{ $item->id }}">
                                                        Lihat
                                                    </button>

                                                    @if (auth()->user()->isPimpinan2() && ($item->isPendingPimpinan2() || $item->isApprovedByPimpinan2()))
                                                        @if ($item->isPendingPimpinan2())
                                                            <button type="button" class="btn btn-sm btn-success"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#setujuiModal{{ $item->id }}">
                                                                Setujui
                                                            </button>
                                                        @endif

                                                        <button type="button" class="btn btn-sm btn-primary"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#ajukanModal{{ $item->id }}">
                                                            Ajukan ke P1
                                                        </button>

                                                        <button type="button" class="btn btn-sm btn-warning"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#revisiModal{{ $item->id }}">
                                                            Revisi
                                                        </button>

                                                        <button type="button" class="btn btn-sm btn-danger"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#tolakModal{{ $item->id }}">
                                                            Tolak
                                                        </button>
                                                    @endif

                                                    @if ((auth()->user()->isPimpinan1() || auth()->user()->roleMatches(\App\Models\User::ROLE_KEPALA_SEKOLAH, 'kepala_sekolah')) && $item->isPendingPimpinan1())
                                                        <button type="button" class="btn btn-sm btn-success"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#setujuiModal{{ $item->id }}">
                                                            Setujui Final
                                                        </button>

                                                        <button type="button" class="btn btn-sm btn-danger"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#tolakModal{{ $item->id }}">
                                                            Tolak
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>

                                            <div class="modal fade" id="lihatModal{{ $item->id }}" tabindex="-1"
                                                aria-hidden="true">
                                                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Detail Disposisi Penarikan</h5>
                                                            <button type="button" class="btn-close"
                                                                data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p><strong>Penarikan :</strong> {{ $penarikan?->penarikan ?? '-' }}</p>
                                                            <p><strong>Jenis Bank :</strong> {{ $penarikan?->jenis_bank ?? '-' }}</p>
                                                            <p><strong>Nominal :</strong> {{ $penarikan?->nominal_formatted ?? '-' }}</p>
                                                            <p><strong>Terhitung :</strong> {{ $penarikan?->terhitung ?: '-' }}</p>
                                                            <p><strong>Tanggal :</strong> {{ $penarikan?->tanggal_formatted ?? '-' }}</p>
                                                            <p><strong>Bukti Penarikan :</strong>
                                                                @if ($penarikan?->bukti_penarikan_url)
                                                                    <a href="{{ $penarikan->bukti_penarikan_url }}" target="_blank">
                                                                        Lihat Bukti
                                                                    </a>
                                                                @else
                                                                    -
                                                                @endif
                                                            </p>
                                                            @if ($penarikan?->bukti_penarikan_url)
                                                                <div class="mt-3 mb-3">
                                                                    <div class="card border-0 shadow-sm">
                                                                        <div class="card-body p-3">
                                                                            <div class="small text-muted mb-2">Preview bukti penarikan</div>
                                                                            <img src="{{ $penarikan->bukti_penarikan_url }}"
                                                                                alt="Preview bukti penarikan"
                                                                                class="img-fluid rounded"
                                                                                style="max-height: 360px; object-fit: contain;">
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            <p><strong>Tujuan Awal :</strong> {{ $item->tujuan_role ?? '-' }}</p>
                                                            <p><strong>Penerima Saat Ini :</strong> {{ $item->keUser->name ?? '-' }}</p>
                                                            <p><strong>Status :</strong> {{ $item->status_label }}</p>
                                                            <p><strong>Catatan Admin :</strong> {{ $item->catatan_admin ?: '-' }}</p>
                                                            <p><strong>Catatan Pimpinan 2 :</strong> {{ $item->catatan_pimpinan_2 ?: '-' }}</p>
                                                            <p><strong>Catatan Pimpinan 1 :</strong> {{ $item->catatan_pimpinan_1 ?: '-' }}</p>

                                                            @if ($item->final_output_file_url)
                                                                <hr>
                                                                <a href="{{ $item->final_output_file_url }}" target="_blank"
                                                                    class="btn btn-success btn-sm">
                                                                    Buka PDF Disposisi
                                                                </a>

                                                                <iframe src="{{ $item->final_output_file_url }}" width="100%"
                                                                    height="600" style="border: none;" class="mt-3"></iframe>
                                                            @endif
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary btn-sm"
                                                                data-bs-dismiss="modal">
                                                                Kembali
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal fade" id="setujuiModal{{ $item->id }}" tabindex="-1"
                                                aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form action="{{ route('disposisiPenarikan.setujui', $item->id) }}"
                                                            method="POST">
                                                            @csrf
                                                            @method('PATCH')
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Konfirmasi Setujui</h5>
                                                                <button type="button" class="btn-close"
                                                                    data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                @if (auth()->user()->isPimpinan2())
                                                                    <p>Penarikan ini akan disetujui oleh Pimpinan 2. Setelah itu data bisa diajukan ke Pimpinan 1 tanpa menghapus riwayat Pimpinan 2.</p>
                                                                @else
                                                                    <p>Penarikan ini akan diputuskan final oleh Pimpinan 1.</p>
                                                                @endif

                                                                <p class="mb-2">Nama penarikan:</p>
                                                                <strong>{{ $penarikan?->penarikan ?? '-' }}</strong>

                                                                <div class="mt-3">
                                                                    <label class="form-label">Catatan Opsional</label>
                                                                    <textarea name="catatan" class="form-control" rows="3"
                                                                        placeholder="Isi jika ingin menambahkan catatan">{{ auth()->user()->isPimpinan2() ? $item->catatan_pimpinan_2 : $item->catatan_pimpinan_1 }}</textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary"
                                                                    data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-success">
                                                                    @if (auth()->user()->isPimpinan2())
                                                                        Setujui
                                                                    @else
                                                                        Setujui Final
                                                                    @endif
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal fade" id="ajukanModal{{ $item->id }}" tabindex="-1"
                                                aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form action="{{ route('disposisiPenarikan.ajukan', $item->id) }}"
                                                            method="POST">
                                                            @csrf
                                                            @method('PATCH')
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Ajukan ke Pimpinan 1</h5>
                                                                <button type="button" class="btn-close"
                                                                    data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p>Data ini akan diteruskan ke Pimpinan 1.</p>
                                                                <div class="mt-3">
                                                                    <label class="form-label">Catatan untuk Diteruskan</label>
                                                                    <textarea name="catatan" class="form-control" rows="3"
                                                                        placeholder="Opsional">{{ $item->catatan_pimpinan_2 }}</textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary"
                                                                    data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-primary">Ajukan</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal fade" id="revisiModal{{ $item->id }}" tabindex="-1"
                                                aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form action="{{ route('disposisiPenarikan.revisi', $item->id) }}"
                                                            method="POST">
                                                            @csrf
                                                            @method('PATCH')
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Revisi Penarikan</h5>
                                                                <button type="button" class="btn-close"
                                                                    data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <label class="form-label">Catatan Revisi</label>
                                                                <textarea name="catatan" class="form-control" rows="4" required
                                                                    placeholder="Tuliskan revisi yang diperlukan">{{ $item->catatan_pimpinan_2 }}</textarea>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary"
                                                                    data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-warning">Kirim Revisi</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal fade" id="tolakModal{{ $item->id }}" tabindex="-1"
                                                aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form action="{{ route('disposisiPenarikan.tolak', $item->id) }}"
                                                            method="POST">
                                                            @csrf
                                                            @method('PATCH')
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Tolak Disposisi Penarikan</h5>
                                                                <button type="button" class="btn-close"
                                                                    data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <label class="form-label">Catatan Penolakan</label>
                                                                <textarea name="catatan" class="form-control" rows="4" required
                                                                    placeholder="Tuliskan alasan penolakan">{{ auth()->user()->isPimpinan2() ? $item->catatan_pimpinan_2 : $item->catatan_pimpinan_1 }}</textarea>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary"
                                                                    data-bs-dismiss="modal">Batal</button>
                                                                <button type="submit" class="btn btn-danger">Tolak</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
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
@endsection
