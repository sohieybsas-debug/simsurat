@extends('layout.pusatView')

@section('title', 'Disposisi Surat Masuk')

@section('content')
    <div class="content">
        <div class="page-inner">

            <div class="page-header">
                <h4 class="page-title">Disposisi Surat Masuk</h4>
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
                                            <th>Nomor Surat</th>
                                            <th>Perihal</th>
                                            <th>Admin</th>
                                            <th>Tujuan Awal</th>
                                            <th>Tanggal</th>
                                            <th>Catatan</th>
                                            <th>Status</th>
                                            <th>Output</th>
                                            @if (auth()->user()->isPimpinan())
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr>
                                            <th>No</th>
                                            <th>Nomor Surat</th>
                                            <th>Perihal</th>
                                            <th>Admin</th>
                                            <th>Tujuan Awal</th>
                                            <th>Tanggal</th>
                                            <th>Catatan</th>
                                            <th>Status</th>
                                            <th>Output</th>
                                            @if (auth()->user()->isPimpinan())
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </tfoot>
                                    <tbody>
                                        @foreach ($disposisi as $item)
                                            @php
                                                $suratMasuk = $item->suratMasuk;
                                            @endphp
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $suratMasuk?->nomor_surat ?? '-' }}</td>
                                                <td>{{ $suratMasuk?->perihal ?? '-' }}</td>
                                                <td>{{ $item->dariUser->name ?? '-' }}</td>
                                                <td>{{ $item->tujuan_role ?? '-' }}</td>
                                                <td>{{ $item->created_at?->format('d-m-Y') ?? '-' }}</td>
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
                                                @if (auth()->user()->isPimpinan())
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal"
                                                            data-bs-target="#lihatModal{{ $item->id_disposisi }}">
                                                            Lihat
                                                        </button>

                                                        @if (auth()->user()->isPimpinan2() && ($item->isPendingPimpinan2() || $item->isApprovedByPimpinan2()))
                                                            @if ($item->isPendingPimpinan2())
                                                                <button type="button" class="btn btn-sm btn-success"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#setujuiModal{{ $item->id_disposisi }}">
                                                                    Setujui
                                                                </button>
                                                            @endif

                                                            <button type="button" class="btn btn-sm btn-primary"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#ajukanModal{{ $item->id_disposisi }}">
                                                                Ajukan ke P1
                                                            </button>

                                                            <button type="button" class="btn btn-sm btn-warning"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#revisiModal{{ $item->id_disposisi }}">
                                                                Revisi
                                                            </button>

                                                            <button type="button" class="btn btn-sm btn-danger"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#tolakModal{{ $item->id_disposisi }}">
                                                                Tolak
                                                            </button>
                                                        @endif

                                                        @if ((auth()->user()->isPimpinan1() || auth()->user()->roleMatches(\App\Models\User::ROLE_KEPALA_SEKOLAH, 'kepala_sekolah')) && $item->isPendingPimpinan1())
                                                            <button type="button" class="btn btn-sm btn-success"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#setujuiModal{{ $item->id_disposisi }}">
                                                                Setujui Final
                                                            </button>

                                                            <button type="button" class="btn btn-sm btn-danger"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#tolakModal{{ $item->id_disposisi }}">
                                                                Tolak
                                                            </button>
                                                        @endif
                                                    </td>
                                                @endif

                                            </tr>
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

    @foreach ($disposisi as $item)
        @include('DisposisiSM.lihatModal')
        @include('DisposisiSM.setujui')
        @include('DisposisiSM.ajukan')
        @include('DisposisiSM.revisi')
        @include('DisposisiSM.tolak')
    @endforeach


@endsection
