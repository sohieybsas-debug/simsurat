@extends('layout.pusatView')
@section('title', 'Lembaga')


@section('content')
    <div class="content">
        <div class="page-inner">

            <div class="page-header">
                <h4 class="page-title">LEMBAGA</h4>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                data-bs-target="#tambahLembagaModal">
                                <i class="bi bi-plus-square-fill mr-2"></i><span>Tambah</span>
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="basic-datatables" class="display table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>NO</th>
                                            <th>Nama Lembaga</th>
                                            <th>Kode</th>
                                            <th>Jenjang</th>
                                            <th>Format Nomor Surat</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr>
                                            <th>NO</th>
                                            <th>Nama Lembaga</th>
                                            <th>Kode</th>
                                            <th>Jenjang</th>
                                            <th>Format Nomor Surat</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </tfoot>
                                    <tbody>
                                        @foreach ($lembagas as $index => $lembaga)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>{{ $lembaga->nama_lembaga }}</td>
                                                <td>{{ $lembaga->kode_lembaga ?: '-' }}</td>
                                                <td>{{ $lembaga->jenjang }}</td>
                                                <td>
                                                    <div>{{ $lembaga->nomor_surat_format ?: '-' }}</div>
                                                    <small class="text-muted">
                                                        Reset: {{ $lembaga->nomor_surat_reset ?: 'yearly' }},
                                                        digit: {{ $lembaga->nomor_surat_digit ?: 3 }}
                                                    </small>
                                                </td>
                                                <td>
                                                    @if ($lembaga->is_active)
                                                        <button class="btn btn-success btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#status{{ $lembaga->id_lembaga }}">
                                                            Aktif
                                                        </button>
                                                    @else
                                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#actifModal{{ $lembaga->id_lembaga }}">
                                                            Non Aktif
                                                        </button>
                                                       
                                                    @endif

                                                </td>


                                                <td>
                                                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal"
                                                        data-bs-target="#editModal{{ $lembaga->id_lembaga }}">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                                        data-bs-target="#hapusModal{{ $lembaga->id_lembaga }}">
                                                        <i class="bi bi-trash-fill"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            @include('Lembaga.acktif')
                                            @include('Lembaga.nonaktif')
                                            @include('Lembaga.deleteModal')
                                            @include('Lembaga.editLembaga')
                                          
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

    @include('Lembaga.TambahLembaga')
@endsection
