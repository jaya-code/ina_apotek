<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Terjadi Kesalahan') | {{ \App\Models\Setting::get('pharmacy_name', 'Sistem Apotek') }}</title>

    <!-- Google Font: Outfit & Source Sans Pro -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Source+Sans+Pro:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- AdminLTE 3 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <style>
        :root {
            --primary-emerald: #059669;
            --primary-dark: #047857;
            --accent-teal: #0d9488;
        }

        body {
            font-family: 'Source Sans Pro', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
            color: #1e293b;
        }

        h1, h2, h3, h4, h5, h6, .brand-text {
            font-family: 'Outfit', sans-serif;
        }

        .error-container {
            max-width: 640px;
            width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: fadeIn 0.3s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .error-header-bar {
            background-color: #0f172a;
            padding: 16px 24px;
            border-bottom: 2px solid #059669;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .error-body {
            padding: 40px 32px 36px 32px;
            text-align: center;
        }

        .error-icon-wrapper {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 42px;
        }

        .error-code {
            font-size: 4.5rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -2px;
            margin-bottom: 10px;
        }

        .error-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 12px;
        }

        .error-message {
            font-size: 1rem;
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 28px;
            max-width: 480px;
            margin-left: auto;
            margin-right: auto;
        }

        .btn-emerald {
            background-color: #059669;
            border-color: #059669;
            color: #fff;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .btn-emerald:hover {
            background-color: #047857;
            border-color: #047857;
            color: #fff;
            transform: translateY(-1px);
        }

        .btn-back {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .btn-back:hover {
            background-color: #e2e8f0;
            border-color: #94a3b8;
            color: #0f172a;
            transform: translateY(-1px);
        }

        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
            align-items: center;
        }

        .error-footer {
            background-color: #f8fafc;
            padding: 14px 24px;
            border-top: 1px solid #e2e8f0;
            font-size: 0.82rem;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>

<body>
    <div class="error-container">
        <!-- Brand Header Bar -->
        <div class="error-header-bar">
            <div class="d-flex align-items-center">
                <i class="fas fa-prescription-bottle-alt text-success fa-lg mr-2"></i>
                <span class="font-weight-bold text-white" style="font-size: 1.1rem; letter-spacing: 0.5px;">
                    APOTEK <span class="text-success">SYSTEM</span>
                </span>
            </div>
            <span class="badge badge-secondary px-2 py-1 text-xs">Pemberitahuan Sistem</span>
        </div>

        <!-- Error Body Content -->
        <div class="error-body">
            @yield('content')

            @hasSection('actions')
                @yield('actions')
            @else
                <!-- Action Buttons with Prominent Back Button -->
                <div class="action-buttons mt-4">
                    <button type="button" class="btn btn-back btn-lg px-4 py-2" onclick="handleGoBack()" id="btnGoBack">
                        <i class="fas fa-arrow-left mr-2 text-secondary"></i> Kembali ke Halaman Sebelumnya
                    </button>

                    <a href="{{ url('/') }}" class="btn btn-emerald btn-lg px-4 py-2">
                        <i class="fas fa-home mr-2"></i> Ke Dashboard
                    </a>

                    @if(auth()->check())
                        <a href="{{ route('sales.create') }}" class="btn btn-outline-info btn-lg px-3 py-2" title="Buka Kasir POS">
                            <i class="fas fa-cash-register mr-1"></i> Kasir POS
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <!-- Error Footer -->
        <div class="error-footer">
            <span>&copy; {{ date('Y') }} {{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}</span>
            <span class="text-muted">Status Code: <b>@yield('code', 'Error')</b></span>
        </div>
    </div>

    <script>
        function handleGoBack(fallback) {
            const defaultUrl = fallback || (document.getElementById('btnGoBack') ? document.getElementById('btnGoBack').getAttribute('data-fallback') : null) || "{{ url('/') }}";
            if (window.history.length > 1 && document.referrer && document.referrer !== window.location.href) {
                window.history.back();
            } else {
                window.location.href = defaultUrl;
            }
        }
    </script>
</body>

</html>
