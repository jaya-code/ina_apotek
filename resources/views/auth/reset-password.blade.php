<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password Baru | {{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Source+Sans+Pro:wght@400;600&display=swap"
        rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- AdminLTE 3 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <style>
        body {
            font-family: 'Source Sans Pro', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #064e3b 50%, #0f172a 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-box {
            width: 440px;
        }

        .card {
            border-radius: 16px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
            border: none;
            overflow: hidden;
        }

        .btn-emerald {
            background-color: #059669;
            border-color: #059669;
            color: #fff;
            font-weight: 600;
            border-radius: 8px;
            padding: 10px;
        }

        .btn-emerald:hover {
            background-color: #047857;
            color: #fff;
        }

        .form-control {
            border-radius: 8px;
            padding: 12px;
            height: auto;
        }
    </style>
</head>

<body class="hold-transition login-page">
    <div class="login-box">
        <div class="card card-outline card-success shadow-lg">
            <div class="card-header text-center bg-white py-4 border-0">
                <div class="mb-2">
                    <img src="{{ asset(\App\Models\Setting::get('pharmacy_logo', 'img/logo.png')) }}" alt="Logo Apotek"
                        class="img-fluid"
                        style="max-height: 80px; width: auto; object-fit: contain; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));">
                </div>
                <h3 class="font-weight-bold text-dark mb-0"
                    style="letter-spacing: -0.5px; font-family: 'Outfit', sans-serif;">
                    BUAT <span class="text-success">PASSWORD BARU</span>
                </h3>
                <p class="text-muted text-sm mb-0">
                    {{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}
                </p>
            </div>

            <div class="card-body login-card-body px-4 py-3">
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible text-sm py-2">
                        <i class="fas fa-exclamation-triangle mr-1"></i> {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('password.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="form-group mb-3">
                        <label class="text-sm font-weight-bold text-dark">Alamat Email Terdaftar:</label>
                        <div class="input-group">
                            <input type="email" name="email" class="form-control bg-light"
                                value="{{ old('email', $email) }}" required readonly>
                            <div class="input-group-append">
                                <div class="input-group-text bg-light"><span class="fas fa-envelope text-muted"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="text-sm font-weight-bold text-dark">Password Baru:</label>
                        <div class="input-group">
                            <input type="password" name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Minimal 6 karakter..." required autofocus>
                            <div class="input-group-append">
                                <div class="input-group-text bg-light"><span class="fas fa-lock text-muted"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="text-sm font-weight-bold text-dark">Konfirmasi Password Baru:</label>
                        <div class="input-group">
                            <input type="password" name="password_confirmation" class="form-control"
                                placeholder="Ulangi password baru..." required>
                            <div class="input-group-append">
                                <div class="input-group-text bg-light"><span
                                        class="fas fa-check-double text-muted"></span></div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-emerald btn-block shadow-sm font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Simpan Password Baru & Masuk
                    </button>
                </form>

                <div class="text-center mt-3 pt-3 border-top">
                    <a href="{{ route('login') }}" class="text-sm font-weight-bold text-muted">
                        <i class="fas fa-arrow-left mr-1"></i> Batal & Kembali ke Login
                    </a>
                </div>
            </div>

            <div class="card-footer bg-light text-center py-2 text-xs text-muted border-0">
                Apotek Management System &copy; {{ date('Y') }}
            </div>
        </div>
    </div>
</body>

</html>