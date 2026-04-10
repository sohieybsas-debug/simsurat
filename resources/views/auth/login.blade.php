<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Halaman login SIMSURAT">
    <link rel="icon" href="{{ asset('assets/img/logo_simsurat.png') }}" type="image/png">
    <title>Login SIMSURAT</title>

    <script src="{{ asset('assets/js/plugin/webfont/webfont.min.js') }}"></script>
    <script>
        WebFont.load({
            google: {
                families: ['Lato:300,400,700,900']
            },
            custom: {
                families: ['Font Awesome 5 Solid', 'Font Awesome 5 Regular', 'Font Awesome 5 Brands',
                    'simple-line-icons'
                ],
                urls: ['{{ asset('assets/css/fonts.min.css') }}']
            },
            active: function() {
                sessionStorage.fonts = true;
            }
        });
    </script>

    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/atlantis.min.css') }}">

    <style>
        :root {
            --login-primary: #1572e8;
            --login-primary-soft: #48abf7;
            --login-surface: rgba(255, 255, 255, 0.94);
            --login-border: rgba(21, 114, 232, 0.12);
            --login-text: #1f2937;
            --login-muted: #6b7280;
            --login-shadow: 0 24px 60px rgba(17, 34, 68, 0.14);
        }

        body {
            min-height: 100vh;
            font-family: 'Lato', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(72, 171, 247, 0.22), transparent 34%),
                radial-gradient(circle at bottom right, rgba(21, 114, 232, 0.18), transparent 28%),
                linear-gradient(135deg, #f4f8ff 0%, #eef5ff 52%, #f9fbff 100%);
            color: var(--login-text);
        }

        .login-shell {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 18px;
            position: relative;
            overflow: hidden;
        }

        .login-shell::before,
        .login-shell::after {
            content: "";
            position: absolute;
            border-radius: 999px;
            background: linear-gradient(135deg, rgba(21, 114, 232, 0.18), rgba(72, 171, 247, 0.04));
            z-index: 0;
        }

        .login-shell::before {
            width: 320px;
            height: 320px;
            top: -110px;
            right: -90px;
        }

        .login-shell::after {
            width: 240px;
            height: 240px;
            bottom: -80px;
            left: -70px;
        }

        .login-card {
            width: 100%;
            max-width: 1040px;
            border: 0;
            border-radius: 28px;
            background: var(--login-surface);
            box-shadow: var(--login-shadow);
            overflow: hidden;
            position: relative;
            z-index: 1;
            backdrop-filter: blur(10px);
        }

        .login-brand {
            min-height: 100%;
            padding: 56px 48px;
            background: linear-gradient(160deg, #1572e8 0%, #1d7af3 45%, #48abf7 100%);
            color: #fff;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-brand::before {
            content: "";
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 20% 20%, rgba(255, 255, 255, 0.18), transparent 24%),
                radial-gradient(circle at 80% 75%, rgba(255, 255, 255, 0.12), transparent 20%);
        }

        .login-brand-content {
            position: relative;
            z-index: 1;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .brand-logo-wrap {
            width: 152px;
            height: 152px;
            border-radius: 32px;
            background: rgba(255, 255, 255, 0.14);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 22px;
            box-shadow:
                inset 0 0 0 1px rgba(255, 255, 255, 0.14),
                0 16px 34px rgba(10, 37, 89, 0.18);
        }

        .brand-logo-wrap img {
            width: 108px;
            height: auto;
            filter: none;
        }

        .brand-title {
            font-size: 2.9rem;
            font-weight: 900;
            letter-spacing: 0.12em;
            line-height: 1;
            margin-bottom: 0;
        }

        .login-form-wrap {
            padding: 56px 48px;
            background: rgba(255, 255, 255, 0.88);
        }

        .login-form-wrap h2 {
            font-size: 1.85rem;
            font-weight: 800;
            margin-bottom: 10px;
            color: var(--login-text);
        }

        .login-form-wrap .intro {
            color: var(--login-muted);
            margin-bottom: 28px;
            font-size: 14px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #4b5563;
            margin-bottom: 8px;
        }

        .input-clean {
            position: relative;
        }

        .input-clean i {
            position: absolute;
            top: 50%;
            left: 16px;
            transform: translateY(-50%);
            color: #93a3b8;
            font-size: 15px;
        }

        .input-clean .form-control {
            height: 54px;
            padding-left: 46px;
            padding-right: 46px;
            border-radius: 16px;
            border: 1px solid var(--login-border);
            background: #fff;
            color: var(--login-text);
            font-size: 14px;
            box-shadow: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }

        .input-clean .form-control:focus {
            border-color: rgba(21, 114, 232, 0.42);
            box-shadow: 0 0 0 4px rgba(21, 114, 232, 0.08);
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            color: #8b98ab;
            background: transparent;
            border: 0;
            padding: 4px;
            line-height: 1;
            cursor: pointer;
        }

        .login-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 4px;
            margin-bottom: 26px;
        }

        .custom-control-label {
            color: var(--login-muted);
            font-size: 13px;
            cursor: pointer;
        }

        .login-link {
            color: var(--login-primary);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        .login-link:hover {
            color: #1269db;
            text-decoration: none;
        }

        .btn-login {
            height: 54px;
            border: 0;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--login-primary) 0%, var(--login-primary-soft) 100%);
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 0.01em;
            box-shadow: 0 14px 30px rgba(21, 114, 232, 0.22);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-login:hover,
        .btn-login:focus {
            transform: translateY(-1px);
            box-shadow: 0 18px 34px rgba(21, 114, 232, 0.28);
        }

        .alert-soft {
            border: 0;
            border-radius: 16px;
            background: rgba(242, 89, 97, 0.12);
            color: #b4232a;
            font-size: 13px;
            padding: 14px 16px;
        }

        .field-error {
            color: #d63939;
            font-size: 12px;
            margin-top: 8px;
            display: block;
        }

        .login-footer {
            margin-top: 28px;
            color: #97a3b6;
            font-size: 12px;
            text-align: center;
        }

        .login-loading-overlay {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: rgba(244, 248, 255, 0.74);
            backdrop-filter: blur(3px);
            z-index: 3000;
        }

        body.is-submitting .login-loading-overlay {
            display: flex;
        }

        .login-loading-card {
            width: min(92vw, 320px);
            text-align: center;
            border-radius: 22px;
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid rgba(21, 114, 232, 0.14);
            box-shadow: 0 24px 60px rgba(17, 34, 68, 0.18);
            padding: 1.35rem 1.15rem;
        }

        .login-loading-card .spinner-border {
            width: 2.7rem;
            height: 2.7rem;
            border-width: 0.24rem;
        }

        .btn-login .loading-label,
        .btn-login.is-loading .default-label {
            display: none;
        }

        .btn-login.is-loading .loading-label {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
        }

        @media (max-width: 991.98px) {
            .login-brand,
            .login-form-wrap {
                padding: 40px 32px;
            }

            .brand-logo-wrap {
                width: 128px;
                height: 128px;
            }

            .brand-logo-wrap img {
                width: 92px;
            }

            .brand-title {
                font-size: 2.4rem;
            }
        }

        @media (max-width: 767.98px) {
            .login-shell {
                padding: 20px 14px;
            }

            .login-card {
                border-radius: 22px;
            }

            .login-brand,
            .login-form-wrap {
                padding: 32px 24px;
            }

            .login-brand h1 {
                font-size: 1.9rem;
            }

            .brand-logo-wrap {
                width: 110px;
                height: 110px;
                border-radius: 24px;
            }

            .brand-logo-wrap img {
                width: 78px;
            }

            .brand-title {
                font-size: 2rem;
            }

            .login-options {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>
    @php
        $loginError = $errors->first('loginError') ?: $errors->first('loginEror');
    @endphp

    <div class="login-loading-overlay" aria-hidden="true">
        <div class="login-loading-card">
            <div class="spinner-border text-primary mb-3" role="status" aria-hidden="true"></div>
            <div class="font-weight-bold mb-1">Sedang masuk ke sistem</div>
            <div class="text-muted small">Mohon tunggu sebentar, akun Anda sedang diverifikasi.</div>
        </div>
    </div>

    <div class="login-shell">
        <div class="card login-card">
            <div class="row no-gutters">
                <div class="col-lg-6">
                    <div class="login-brand h-100">
                        <div class="login-brand-content">
                            <div class="brand-logo-wrap">
                                <img src="{{ asset('assets/img/logo_simsurat.png') }}" alt="Logo SIMSURAT">
                            </div>
                            <div class="brand-title">SIMSURAT</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="login-form-wrap">
                        <h2>Masuk ke akun Anda</h2>
                        <p class="intro">Gunakan username dan password yang telah terdaftar untuk melanjutkan.</p>

                        @if ($loginError)
                            <div class="alert alert-soft d-flex align-items-center mb-4" role="alert">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <span>{{ $loginError }}</span>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" data-login-loading-form>
                            @csrf

                            <div class="form-group mb-3">
                                <label for="username" class="form-label">Username</label>
                                <div class="input-clean">
                                    <i class="fas fa-user"></i>
                                    <input type="text" class="form-control @error('username') is-invalid @enderror"
                                        id="username" name="username" placeholder="Masukkan username"
                                        value="{{ old('username') }}" required autofocus>
                                </div>
                                @error('username')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-group mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-clean">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                                        id="password" name="password" placeholder="Masukkan password" required>
                                    <button type="button" class="toggle-password" id="togglePassword"
                                        aria-label="Tampilkan password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <span class="field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="login-options">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="remember"
                                        name="remember" {{ old('remember') ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="remember">Ingat saya</label>
                                </div>
                                <a href="{{ route('password.request') }}" class="login-link">Lupa password?</a>
                            </div>

                            <button type="submit" class="btn btn-primary btn-block btn-login">
                                <span class="default-label">
                                    <i class="fas fa-sign-in-alt mr-2"></i>Masuk
                                </span>
                                <span class="loading-label">
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    Memproses...
                                </span>
                            </button>
                        </form>

                        <div class="login-footer">
                            SIMSURAT
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/js/core/jquery.3.2.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/bootstrap.min.js') }}"></script>
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');

        if (togglePassword && password) {
            togglePassword.addEventListener('click', function() {
                const isPassword = password.getAttribute('type') === 'password';
                password.setAttribute('type', isPassword ? 'text' : 'password');
                this.innerHTML = isPassword ?
                    '<i class="fas fa-eye-slash"></i>' :
                    '<i class="fas fa-eye"></i>';
            });
        }

        const loginForm = document.querySelector('[data-login-loading-form]');
        if (loginForm) {
            loginForm.addEventListener('submit', function(event) {
                if (loginForm.dataset.loadingLocked === '1') {
                    event.preventDefault();
                    return;
                }

                loginForm.dataset.loadingLocked = '1';
                document.body.classList.add('is-submitting');

                const overlay = document.querySelector('.login-loading-overlay');
                if (overlay) {
                    overlay.setAttribute('aria-hidden', 'false');
                }

                const submitButton = loginForm.querySelector('.btn-login');
                if (submitButton) {
                    submitButton.classList.add('is-loading');
                    submitButton.disabled = true;
                }
            });
        }
    </script>
</body>

</html>
