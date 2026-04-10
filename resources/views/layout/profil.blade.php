@extends('layout.pusatView')
@section('title', 'Profil Pengguna')
@section('content')
    <div class="content">
        <div class="page-inner">
            <div class="row">

                <!-- Foto Profil -->
                <div class="col-md-4">
                    <div class="card text-center shadow-sm">
                        <div class="card-body">

                            <img src="{{ auth()->user()->gambar ? asset('profile_images/' . auth()->user()->gambar) : asset('assets/img/profile.jpg') }}"
                                class="rounded-circle mb-3" width="120" height="120">

                            <h5 class="mb-0">{{ auth()->user()->name }}</h5>
                            <small class="text-muted">{{ auth()->user()->role }}</small>

                            <hr>

                            <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-sm">
                                Edit Profil
                            </a>

                            <a href="{{ route('profile.password') }}" class="btn btn-warning btn-sm">
                                Ubah Password
                            </a>

                        </div>
                    </div>
                </div>

                <!-- Informasi Detail -->
                <div class="col-md-8">
                    <div class="card shadow-sm">
                        <div class="card-header">
                            <strong>Informasi Akun</strong>
                        </div>
                        <div class="card-body">

                            <div class="mb-3">
                                <label>Nama</label>
                                <input type="text" class="form-control" value="{{ auth()->user()->name }}" readonly>
                            </div>

                            <div class="mb-3">
                                <label>Username</label>
                                <input type="text" class="form-control" value="{{ auth()->user()->username }}" readonly>
                            </div>

                            <div class="mb-3">
                                <label>Role</label>
                                <input type="text" class="form-control" value="{{ auth()->user()->role }}" readonly>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
