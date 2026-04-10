@extends('layout.pusatView')

@section('title', 'Disposisi Surat Keluar')

@section('content')
    <div class="content">
        <div class="page-inner">

            <div class="page-header">
                <h4 class="page-title">Disposisi Surat Keluar</h4>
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
                                            <th>Pengirim</th>
                                            <th>Tujuan</th>
                                            <th>Tanggal</th>
                                            <th>Catatan</th>
                                            <th>Status</th>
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
                                            <th>Pengirim</th>
                                            <th>Tujuan</th>
                                            <th>Tanggal</th>
                                            <th>Catatan</th>
                                            <th>Status</th>
                                            @if (auth()->user()->isPimpinan())
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </tfoot>
                                    <tbody>
                                        @foreach ($disposisi as $item)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $item->suratKeluar->nomor_surat ?? '-' }}</td>
                                                <td>{{ $item->suratKeluar->perihal ?? '-' }}</td>
                                                <td>{{ $item->dariUser->name ?? '-' }}</td>
                                                <td>
                                                    @if ($item->keUser)
                                                        {{ $item->keUser->role }} - {{ $item->keUser->name }}
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>{{ $item->created_at->format('d-m-Y') }}</td>
                                                <td>{{ $item->catatan ?? '-' }}</td>
                                                <td>
                                                    @if ($item->status === 'dikirim')
                                                        <span class="badge bg-warning">Dikirim</span>
                                                    @elseif ($item->status === 'disetujui')
                                                        <span class="badge bg-success">Disetujui</span>
                                                    @elseif ($item->status === 'direvisi')
                                                        <span class="badge bg-danger">Direvisi</span>
                                                    @else
                                                        <span class="badge bg-secondary">{{ $item->status }}</span>
                                                    @endif
                                                </td>
                                                @if (auth()->user()->isPimpinan())
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal"
                                                            data-bs-target="#lihatModal{{ $item->id_disposisi }}">
                                                            Lihat
                                                        </button>

                                                        @if ($item->status === 'dikirim')
                                                            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal"
                                                                data-bs-target="#setujuiModal{{ $item->id_disposisi }}">
                                                                Setujui
                                                            </button>

                                                            <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                                                                data-bs-target="#revisiModal{{ $item->id_disposisi }}">
                                                                Revisi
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
        @include('Disposisi.lihatModal')
        @include('Disposisi.setujui')
        @include('Disposisi.revisi')
    @endforeach


@endsection
