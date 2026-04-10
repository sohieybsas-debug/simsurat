@extends('layout.pusatView')

@section('title', 'Pengguna')

@section('content')
    <div class="content">
        <div class="page-inner">

            <div class="page-header">
                <h4 class="page-title">PENGGUNA</h4>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.75rem;">
                                <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#tambahUserModal">
                                    <i class="bi bi-plus-square-fill mr-2"></i><span>Tambah</span>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="basic-datatables" class="display table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>NO</th>
                                            <th>Nama</th>
                                            <th>Username</th>
                                            <th>Status</th>
                                            <th>Role</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tfoot>
                                        <tr>
                                            <th>NO</th>
                                            <th>Nama</th>
                                            <th>Username</th>
                                            <th>Status</th>
                                            <th>Role</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </tfoot>
                                    <tbody>
                                        @foreach ($users as $index => $user)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>{{ $user->name }}</td>
                                                <td>{{ $user->username }}</td>
                                                <td>
                                                    @if ($user->is_active)
                                                        <button class="btn btn-success btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#status{{ $user->id }}">
                                                            Aktif
                                                        </button>
                                                    @else
                                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                                            data-bs-target="#actifModal{{ $user->id }}">
                                                            Non Aktif
                                                        </button>
                                                       
                                                    @endif
                                                </td>
                                                <td>{{ $user->role }}</td>
                                                <td>
                                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                                        data-bs-target="#editModal{{ $user->id }}">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    
                                                    <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                                        data-bs-target="#resetPassword{{ $user->id }}">
                                                        <i class="bi bi-key-fill"></i>
                                                    </button>
                                                    
                                                </td>
                                            </tr>
                                            @include('Pengguna.acktif')
                                            @include('Pengguna.nonaktif')
                                            @include('Pengguna.deleteUser')
                                            @include('Pengguna.resetPassword')
                                            @include('Pengguna.editUser')
                                            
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
    @include('Pengguna.tambahUser')
@endsection
