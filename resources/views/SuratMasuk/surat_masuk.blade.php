@extends('layout.pusatView')
@section('title', 'Surat Masuk')


@section('content')
    <div class="content">
        <div class="page-inner">

            <div class="page-header">
                <h4 class="page-title">SURAT MASUK</h4>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.75rem;">
                                @if (auth()->user()->isAdmin())
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                        data-bs-target="#tambahSuratModal">
                                        <i class="bi bi-plus-square-fill mr-2"></i><span>Tambah</span>
                                    </button>
                                @else
                                    <span></span>
                                @endif

                            </div>

                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="basic-datatables" class="display table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nomor Surat</th>
                                            <th>Pengirim</th>
                                            <th>Tanggal Surat</th>
                                            <th>Tanggal Terima</th>
                                            <th>Perihal</th>
                                            <th>File</th>
                                            <th>Output Disposisi</th>
                                            @if (auth()->user()->isAdmin())
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr>
                                            <th>No</th>
                                            <th>Nomor Surat</th>
                                            <th>Pengirim</th>
                                            <th>Tanggal Surat</th>
                                            <th>Tanggal Terima</th>
                                            <th>Perihal</th>
                                            <th>File</th>
                                            <th>Output Disposisi</th>
                                            @if (auth()->user()->isAdmin())
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </tfoot>
                                    <tbody>
                                        @foreach ($surat as $item)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $item->nomor_surat }}</td>
                                                <td>{{ $item->pengirim }}</td>
                                                <td>{{ $item->tanggal_surat_formatted }}</td>
                                                <td>{{ $item->tanggal_diterima_formatted }}</td>
                                                <td>{{ $item->perihal }}</td>
                                                <td>
                                                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal"
                                                        data-bs-target="#lihatModal{{ $item->id_sm }}"><i
                                                            class="bi bi-eye-fill"></i>
                                                    </button>
                                                </td>
                                                <td>
                                                    @if ($item->disposisi?->final_output_file_url)
                                                        <a href="{{ $item->disposisi->final_output_file_url }}" target="_blank"
                                                            class="btn btn-success btn-sm">
                                                            PDF Disposisi
                                                        </a>
                                                    @else
                                                        <span class="text-muted">Belum ada</span>
                                                    @endif
                                                </td>
                                                @if (auth()->user()->isAdmin())
                                                    <td>
                                                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#updateModal{{ $item->id_sm }}">
                                                            <i class="bi bi-pencil-square"></i>
                                                        </button>
                                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#hapusModal{{ $item->id_sm }}">
                                                            <i class="bi bi-trash-fill"></i>
                                                        </button>
                                                        @if ($item->disposisi == null)
                                                            <button class="btn btn-secondary btn-sm" data-bs-toggle="modal"
                                                                data-bs-target="#DisposisiModal{{ $item->id_sm }}">
                                                                <i class="bi bi-send-fill"></i>
                                                            </button>
                                                        @elseif ($item->disposisi->canBeResubmittedBy(auth()->user()))
                                                            <button class="btn btn-secondary btn-sm" data-bs-toggle="modal"
                                                                data-bs-target="#kirimUlangModal{{ $item->id_sm }}">
                                                                <i class="bi bi-send-fill"></i>
                                                            </button>
                                                        @endif
                                                    </td>
                                                @endif

                                            </tr>
                                            @include('SuratMasuk.disposisiModal')
                                            @include('SuratMasuk.editModel')
                                            @include('SuratMasuk.hapusModal')
                                            @include('SuratMasuk.kirimUlang')
                                            @include('SuratMasuk.lihatModal')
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

    @include('SuratMasuk.TambahModal')
@endsection
