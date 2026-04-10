@extends('layout.pusatView')
@section('title', 'Profil Pengguna')
@section('content')
    <div class="content">
        <div class="page-inner">
            <div class="card shadow-sm">
                <div class="card-header">
                    <strong>Edit Profil</strong>
                </div>
                <div class="card-body">

                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label>Nama</label>
                            <input type="text" name="name" class="form-control" value="{{ auth()->user()->name }}"
                                required>
                        </div>

                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" value="{{ auth()->user()->username }}"
                                required>
                        </div>

                        <div class="mb-3">
                            <label>Foto Profil</label>
                            <input type="file" name="gambar" class="form-control">
                        </div>

                        <button type="submit" class="btn btn-primary">
                            Simpan Perubahan
                        </button>
                        <a href="{{ route('profile.index') }}" class="btn btn-secondary">
                            Kembali
                        </a>

                    </form>

                </div>
            </div>

        </div>
    </div>
@endsection
