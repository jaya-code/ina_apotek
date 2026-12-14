<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Masuk Sistem | {{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}</title>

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

        .login-logo {
            font-family: 'Outfit', sans-serif;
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

        .quick-role-btn {
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 8px;
            transition: all 0.2s;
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
                        style="max-height: 85px; width: auto; object-fit: contain; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));">
                </div>
                <h3 class="font-weight-bold text-dark mb-0 login-logo" style="letter-spacing: -0.5px;">
                    APOTEK <span class="text-success">SYSTEM</span>
                </h3>
                <p class="text-muted text-sm mb-0">
                    {{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}
                </p>
            </div>

            <div class="card-body login-card-body px-4 py-3">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible text-sm py-2">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible text-sm py-2">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible text-sm py-2">
                        <i class="fas fa-exclamation-triangle mr-1"></i> {{ $errors->first() }}
                    </div>
                @endif

                <p class="login-box-msg text-muted pb-2 text-sm">Pilih hak akses dan masuk ke akun Anda:</p>

                <form action="{{ route('login.post') }}" method="POST">
                    @csrf
                    <div class="input-group mb-3">
                        <input type="text" name="email" id="emailInput" class="form-control"
                            placeholder="Email / Username" value="{{ old('email') }}" required autofocus>
                        <div class="input-group-append">
                            <div class="input-group-text bg-light"><span class="fas fa-envelope text-muted"></span>
                            </div>
                        </div>
                    </div>

                    <div class="input-group mb-3">
                        <input type="password" name="password" id="passwordInput" class="form-control"
                            placeholder="Password" required>
                        <div class="input-group-append">
                            <div class="input-group-text bg-light"><span class="fas fa-lock text-muted"></span></div>
                        </div>
                    </div>

                    <div class="row align-items-center mb-3">
                        <div class="col-7">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="remember" name="remember"
                                    value="1">
                                <label class="custom-control-label text-sm text-muted font-weight-normal"
                                    for="remember">Ingat Saya</label>
                            </div>
                        </div>
                        <div class="col-5 text-right">
                            <a href="{{ route('password.request') }}" class="text-sm font-weight-bold text-success">
                                Lupa Password?
                            </a>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-emerald btn-block shadow-sm">
                        <i class="fas fa-sign-in-alt mr-1"></i> Masuk ke Sistem
                    </button>
                </form>

                <!-- <div class="border-top mt-4 pt-3 text-center">
                <span class="text-xs text-muted font-weight-bold text-uppercase d-block mb-2">⚡ Tombol Masuk Cepat (Akun Demo):</span>
                <div class="row">
                    <div class="col-6">
                        <button type="button" class="btn btn-outline-success btn-block quick-role-btn" onclick="fillCredentials('manager@apotek.com', 'password')">
                            <i class="fas fa-user-shield mr-1"></i> Manager
                        </button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="btn btn-outline-info btn-block quick-role-btn" onclick="fillCredentials('kasir@apotek.com', 'password')">
                            <i class="fas fa-cash-register mr-1"></i> Kasir
                        </button>
                    </div>
                </div>
            </div> -->
            </div>

            <div class="card-footer bg-light text-center py-2 text-xs text-muted border-0">
                Apotek Management System &copy; {{ date('Y') }}
            </div>
        </div>
    </div>

    <script>
        function fillCredentials(email, password) {
            document.getElementById('emailInput').value = email;
            document.getElementById('passwordInput').value = password;
        }
    </script>
</body>

</html>