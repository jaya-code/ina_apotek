<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Verifikasi Lupa Password</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            color: #334155;
            margin: 0;
            padding: 20px;
        }
        .email-container {
            max-width: 550px;
            background-color: #ffffff;
            margin: 0 auto;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .header {
            background-color: #059669;
            padding: 25px 20px;
            text-align: center;
            color: #ffffff;
        }
        .header h2 {
            margin: 0;
            font-size: 22px;
            letter-spacing: -0.5px;
        }
        .content {
            padding: 30px 25px;
            line-height: 1.6;
        }
        .btn-reset {
            display: inline-block;
            background-color: #059669;
            color: #ffffff !important;
            padding: 12px 28px;
            font-size: 15px;
            font-weight: bold;
            text-decoration: none;
            border-radius: 8px;
            margin: 20px 0;
        }
        .footer {
            background-color: #f8fafc;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
        }
        .token-box {
            background-color: #f8fafc;
            border: 1px dashed #cbd5e1;
            padding: 12px;
            border-radius: 6px;
            font-family: monospace;
            word-break: break-all;
            margin: 15px 0;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h2>{{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}</h2>
            <p style="margin: 5px 0 0 0; font-size: 13px; opacity: 0.9;">Sistem Manajemen Apotek</p>
        </div>

        <div class="content">
            <h3 style="margin-top: 0; color: #0f172a;">Halo, {{ $user->name }}!</h3>
            <p>Kami menerima permintaan untuk mereset password akun sistem apotek Anda (Role: <b>{{ $user->role_label }}</b>).</p>
            <p>Klik tombol di bawah ini untuk melanjutkan pembuatan password baru Anda:</p>

            <div style="text-align: center;">
                <a href="{{ $resetUrl }}" class="btn-reset">
                    🔐 Reset Password Sekarang
                </a>
            </div>

            <p style="font-size: 13px; color: #64748b;">
                Tautan verifikasi reset password ini berlaku selama <b>60 menit</b>. Jika Anda tidak pernah meminta perubahan password, Anda dapat mengabaikan email ini dengan aman.
            </p>

            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">

            <p style="font-size: 12px; color: #64748b; margin-bottom: 5px;">Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:</p>
            <div class="token-box">
                {{ $resetUrl }}
            </div>
        </div>

        <div class="footer">
            &copy; {{ date('Y') }} {{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}. Seluruh hak cipta dilindungi.
        </div>
    </div>
</body>
</html>
