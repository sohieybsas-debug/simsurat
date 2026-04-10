@extends('layout.pusatView')
@section('title', 'Profil Pengguna')
@section('content')
    <div class="content">
        <div class="page-inner">
            <div class="card shadow-sm">
                <div class="card-header">
                    <strong>Ubah Password</strong>
                </div>
                <div class="card-body">

                    <form method="POST" action="{{ route('profile.password.update') }}">
                        @csrf

                        <div class="mb-3">
                            <label>Password Lama</label>
                            <div class="input-group">
                                <input type="password" name="password_lama" class="form-control" id="password_lama" required>
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="togglePassword('password_lama', this)">
                                    👁
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>Password Baru</label>
                            <div class="input-group">
                                <input type="password" name="password_baru" class="form-control" id="password_baru"
                                    required>
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="togglePassword('password_baru', this)">
                                    👁
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>Konfirmasi Password Baru</label>
                            <div class="input-group">
                                <input type="password" name="password_baru_confirmation" class="form-control"
                                    id="password_baru_confirmation" required>
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="togglePassword('password_baru_confirmation', this)">
                                    👁
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning">
                            Ubah Password
                        </button>
                        <a href="{{ route('profile.index') }}" class="btn btn-secondary">
                            Kembali
                        </a>

                    </form>

                </div>
            </div>

        </div>
    </div>
    <script>
        function togglePassword(id, button) {
            let input = document.getElementById(id);

            if (input.type === "password") {
                input.type = "text";
                button.innerHTML = "🙈";
            } else {
                input.type = "password";
                button.innerHTML = "👁";
            }
        }
    </script>

@endsection
