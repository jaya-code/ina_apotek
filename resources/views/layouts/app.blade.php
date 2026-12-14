<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Manajemen Apotek') |
        {{ \App\Models\Setting::get('pharmacy_name', 'INA MEDICA PHARMACY') }}
    </title>

    <!-- Favicon / Logo Icon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('img/logo.ico') }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('img/logo.ico') }}">

    <!-- Google Font: Source Sans Pro & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Source+Sans+Pro:ital,wght@0,300;0,400;0,600;0,700;1,400&display=swap"
        rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- AdminLTE 3 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- Select2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        :root {
            --primary-emerald: #059669;
            --primary-dark: #047857;
            --accent-teal: #0d9488;
            --accent-cyan: #0891b2;
            --bg-light: #f8fafc;
            --card-radius: 12px;
        }

        body {
            font-family: 'Source Sans Pro', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-light);
            color: #1e293b;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        .brand-text {
            font-family: 'Outfit', 'Source Sans Pro', sans-serif;
            letter-spacing: -0.01em;
        }

        .main-sidebar {
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }

        .sidebar-dark-emerald .nav-sidebar>.nav-item>.nav-link.active,
        .sidebar-light-emerald .nav-sidebar>.nav-item>.nav-link.active {
            background-color: #059669 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(5, 150, 105, 0.35);
            border-radius: 8px;
        }

        .nav-sidebar .nav-link {
            border-radius: 8px;
            margin: 2px 0;
            transition: all 0.2s ease;
        }

        .card {
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: var(--card-radius);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .card-primary.card-outline {
            border-top: 4px solid #059669;
        }

        .card-success.card-outline {
            border-top: 4px solid #10b981;
        }

        .card-info.card-outline {
            border-top: 4px solid #0ea5e9;
        }

        .card-warning.card-outline {
            border-top: 4px solid #f59e0b;
        }

        .small-box {
            border-radius: var(--card-radius);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            overflow: hidden;
            transition: transform 0.2s ease;
        }

        .small-box:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .bg-emerald {
            background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
            color: #fff !important;
        }

        .bg-gradient-teal {
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%) !important;
            color: #fff !important;
        }

        .bg-gradient-blue {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%) !important;
            color: #fff !important;
        }

        .bg-gradient-amber {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
            color: #fff !important;
        }

        .bg-gradient-purple {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%) !important;
            color: #fff !important;
        }

        .badge-soft-success {
            background-color: #d1fae5;
            color: #065f46;
            font-weight: 600;
        }

        .badge-soft-warning {
            background-color: #fef3c7;
            color: #92400e;
            font-weight: 600;
        }

        .badge-soft-danger {
            background-color: #fee2e2;
            color: #991b1b;
            font-weight: 600;
        }

        .badge-soft-info {
            background-color: #e0f2fe;
            color: #075985;
            font-weight: 600;
        }

        .btn-emerald {
            background-color: #059669;
            border-color: #059669;
            color: #fff;
            font-weight: 500;
            border-radius: 6px;
        }

        .btn-emerald:hover {
            background-color: #047857;
            border-color: #047857;
            color: #fff;
        }

        .table th {
            font-weight: 600;
            background-color: #f1f5f9;
            color: #334155;
            border-top: none;
        }

        .form-control,
        .custom-select {
            border-radius: 6px;
            border: 1px solid #cbd5e1;
        }

        .form-control:focus,
        .custom-select:focus {
            border-color: #059669;
            box-shadow: 0 0 0 0.2rem rgba(5, 150, 105, 0.2);
        }

        .metric-highlight {
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.92);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        /* POS Terminal Page: Fullscreen 100vh lock without window scrolling */
        body.kasir-mode.pos-active-page {
            overflow: hidden !important;
            height: 100vh;
            max-height: 100vh;
        }
        body.kasir-mode.pos-active-page .wrapper {
            height: 100vh;
            max-height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        body.kasir-mode.pos-active-page .content-wrapper {
            padding: 8px 12px 8px 12px !important;
            margin-top: 0 !important;
            height: 100vh;
            max-height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        body.kasir-mode.pos-active-page .content {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            padding: 0 !important;
            min-height: 0;
        }
        body.kasir-mode.pos-active-page .content > .container-fluid {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            padding: 0 !important;
            min-height: 0;
        }

        /* Other Kasir Pages (Riwayat, Shift, Stok Opname, Struk): Natural scroll and comfortable padding */
        body.kasir-mode:not(.pos-active-page) {
            overflow-y: auto !important;
            height: auto !important;
            min-height: 100vh;
        }
        body.kasir-mode:not(.pos-active-page) .wrapper {
            height: auto !important;
            min-height: 100vh;
            overflow: visible !important;
        }
        body.kasir-mode:not(.pos-active-page) .content-wrapper {
            padding: 20px 24px !important;
            margin-top: 0 !important;
            height: auto !important;
            min-height: 100vh;
            overflow-y: auto !important;
        }
        body.kasir-mode .main-sidebar {
            padding-top: 0;
        }
    </style>
    @stack('styles')
</head>

<body class="hold-transition sidebar-mini layout-fixed {{ (auth()->check() && auth()->user()->isKasir()) ? 'kasir-mode' : 'layout-navbar-fixed' }} @yield('body_class')">
    <div class="wrapper">

        <!-- Navbar (Hanya untuk non-kasir/manager) -->
        @if(!auth()->check() || !auth()->user()->isKasir())
            @include('layouts.navbar')
        @endif

        <!-- Main Sidebar Container -->
        @include('layouts.sidebar')

        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <!-- Content Header (Page header) - Disembunyikan untuk Kasir agar layar POS maksimal -->
            @if(!auth()->check() || !auth()->user()->isKasir())
            <section class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            <h1 class="m-0 text-dark font-weight-bold">@yield('page_header', 'Dashboard')</h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i
                                            class="fas fa-home mr-1"></i> Beranda</a></li>
                                @yield('breadcrumb')
                            </ol>
                        </div>
                    </div>
                </div>
            </section>
            @endif

            <!-- Main content -->
            <section class="content">
                <div class="container-fluid">
                    <!-- Alerts -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                            <i class="fas fa-exclamation-circle mr-2"></i> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                            <h6 class="font-weight-bold"><i class="fas fa-ban mr-1"></i> Terdapat Kesalahan Input:</h6>
                            <ul class="mb-0 pl-3">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </section>
        </div>

        <!-- Footer (Hanya untuk non-kasir) -->
        @if(!auth()->check() || !auth()->user()->isKasir())
            @include('layouts.footer')
        @endif
    </div>

    <!-- Global Fullscreen Loading Overlay saat Simpan / Proses Data -->
    <div id="globalLoadingOverlay"
        style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.72); backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); z-index: 999999; justify-content: center; align-items: center; flex-direction: column;">
        <div class="card shadow-lg border-0 text-center px-4 py-4"
            style="border-radius: 20px; max-width: 90%; width: 370px; background: #ffffff; animation: fadeInScale 0.25s ease-out; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);">
            <div class="mb-3 position-relative d-inline-block mx-auto">
                <div class="spinner-border" role="status"
                    style="width: 3.8rem; height: 3.8rem; border-width: 4px; color: #059669;">
                    <span class="sr-only">Loading...</span>
                </div>
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: #059669; font-size: 1.15rem;">
                    <i class="fas fa-pills"></i>
                </div>
            </div>
            <h5 class="font-weight-bold text-dark mb-1" id="globalLoadingTitle" style="font-size: 1.18rem; letter-spacing: -0.3px;">Menyimpan Data...</h5>
            <p class="text-muted text-sm mb-0" id="globalLoadingSub">Mohon tunggu sebentar, data sedang diproses ke sistem...</p>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <!-- Bootstrap 4 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- AdminLTE App -->
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

    <script>
        $(document).ready(function () {
            // Initialize Select2 elements
            $('.select2').select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            // Auto dismiss alerts after 5s
            setTimeout(function () {
                $('.alert-dismissible').fadeOut('slow');
            }, 5000);
        });

        // Helper for formatting currency in JS
        function formatRupiah(number) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
        }

        // Global helper untuk menampilkan visual loading overlay
        window.showLoadingOverlay = function (title, subtitle) {
            if (title) $('#globalLoadingTitle').text(title);
            if (subtitle) $('#globalLoadingSub').text(subtitle);
            $('#globalLoadingOverlay').css('display', 'flex').hide().fadeIn(150);
        };

        // Global helper untuk menyembunyikan visual loading overlay
        window.hideLoadingOverlay = function () {
            $('#globalLoadingOverlay').fadeOut(150);
        };

        // Global Anti-Double Submit / Double-Click Prevention Handler
        $(document).on('submit', 'form', function (e) {
            var $form = $(this);

            // Lewati jika form secara eksplisit tidak ingin dicegah
            if ($form.hasClass('no-prevent-double-submit') || $form.data('double-submit') === false) {
                return;
            }

            // Jika submit telah dibatalkan oleh handler validasi lain (misal SweetAlert atau posForm)
            if (e.isDefaultPrevented()) {
                return;
            }

            // Periksa validasi bawaan browser (HTML5 constraint validation: required, min, dll)
            if (this.checkValidity && !this.checkValidity()) {
                return;
            }

            // Jika form sedang dalam proses pengiriman, blokir submit susulan
            if ($form.data('submitting') === true) {
                e.preventDefault();
                e.stopImmediatePropagation();
                return false;
            }

            // Cari semua tombol submit di dalam form maupun yang terkait via atribut form=""
            var formId = $form.attr('id') || '';
            var $buttons = $form.find('button[type="submit"], input[type="submit"]');
            if (formId) {
                $buttons = $buttons.add('button[type="submit"][form="' + formId + '"], input[type="submit"][form="' + formId + '"]');
            }

            var buttonText = ($buttons.first().text() || $buttons.first().val() || '').trim().toLowerCase();
            var loadingTitle = 'Menyimpan Data...';
            var loadingSub = 'Mohon tunggu sebentar, data sedang diproses ke sistem...';
            var btnLoadingText = 'Menyimpan...';

            if (buttonText.includes('selesaikan') || buttonText.includes('bayar') || buttonText.includes('transaksi')) {
                loadingTitle = 'Memproses Transaksi...';
                loadingSub = 'Mencatat transaksi penjualan dan memvalidasi stok obat...';
                btnLoadingText = 'Memproses Transaksi...';
            } else if (buttonText.includes('tambah')) {
                loadingTitle = 'Menambahkan Data...';
                loadingSub = 'Mohon tunggu sebentar, data baru sedang ditambahkan...';
                btnLoadingText = 'Menambahkan...';
            } else if (buttonText.includes('hapus')) {
                loadingTitle = 'Menghapus Data...';
                loadingSub = 'Mohon tunggu sebentar, data sedang dihapus dari sistem...';
                btnLoadingText = 'Menghapus...';
            } else if (buttonText.includes('import') || buttonText.includes('unggah') || buttonText.includes('upload')) {
                loadingTitle = 'Mengimpor Data Katalog...';
                loadingSub = 'Mohon tunggu, proses validasi dan pembacaan file sedang berlangsung...';
                btnLoadingText = 'Mengimpor Data...';
            } else if (buttonText.includes('masuk') || buttonText.includes('login')) {
                loadingTitle = 'Memproses Masuk...';
                loadingSub = 'Memvalidasi kredensial akun Anda, mohon tunggu...';
                btnLoadingText = 'Memproses Masuk...';
            } else if (buttonText.includes('update') || buttonText.includes('perbarui') || buttonText.includes('ubah')) {
                loadingTitle = 'Memperbarui Data...';
                loadingSub = 'Mohon tunggu, perubahan data sedang disimpan...';
                btnLoadingText = 'Memperbarui...';
            } else if (buttonText.includes('tutup shift') || buttonText.includes('tutup')) {
                loadingTitle = 'Menutup Shift Kasir...';
                loadingSub = 'Merekapitulasi penjualan dan menghitung selisih kas fisik...';
                btnLoadingText = 'Menutup Shift...';
            } else if (buttonText.includes('cari') || buttonText.includes('filter')) {
                loadingTitle = 'Memuat Data...';
                loadingSub = 'Sedang mencari data sesuai filter...';
                btnLoadingText = 'Memuat...';
            }

            // Tampilkan Fullscreen Loading Overlay
            window.showLoadingOverlay(loadingTitle, loadingSub);

            // Jika form membuka tab baru (target="_blank"), reset tombol dan overlay setelah beberapa detik
            if ($form.attr('target') === '_blank') {
                $form.data('submitting', true);
                setTimeout(function () {
                    window.resetSubmitButtons($form);
                    window.hideLoadingOverlay();
                }, 2500);
                return;
            }

            // Tandai form sedang mengirim data
            $form.data('submitting', true);

            $buttons.each(function () {
                var $btn = $(this);

                // Simpan konten/teks asli tombol jika belum tersimpan
                if (typeof $btn.data('original-content') === 'undefined') {
                    $btn.data('original-content', $btn.is('input') ? $btn.val() : $btn.html());
                }

                // Cegah klik berulang seketika via CSS (double-click langsung mati)
                $btn.addClass('disabled').css({
                    'pointer-events': 'none',
                    'opacity': '0.75',
                    'cursor': 'not-allowed'
                });

                if ($btn.is('input')) {
                    $btn.val(btnLoadingText);
                } else {
                    $btn.html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + btnLoadingText);
                }

                // Nonaktifkan tombol via atribut setelah jeda singkat (agar browser sempat mengumpulkan payload tombol)
                setTimeout(function () {
                    $btn.prop('disabled', true);
                }, 20);
            });
        });

        // Global helper untuk mengembalikan status tombol submit dan overlay jika diperlukan
        window.resetSubmitButtons = function (formSelector) {
            window.hideLoadingOverlay();
            var $forms = formSelector ? $(formSelector) : $('form');
            $forms.each(function () {
                var $form = $(this);
                $form.removeData('submitting');
                var formId = $form.attr('id') || '';
                var $buttons = $form.find('button[type="submit"], input[type="submit"]');
                if (formId) {
                    $buttons = $buttons.add('button[type="submit"][form="' + formId + '"], input[type="submit"][form="' + formId + '"]');
                }
                $buttons.each(function () {
                    var $btn = $(this);
                    var orig = $btn.data('original-content');
                    if (typeof orig !== 'undefined') {
                        if ($btn.is('input')) {
                            $btn.val(orig);
                        } else {
                            $btn.html(orig);
                        }
                    }
                    $btn.removeClass('disabled').prop('disabled', false).css({
                        'pointer-events': '',
                        'opacity': '',
                        'cursor': ''
                    });
                });
            });
        };

        // Reset tombol dan overlay saat user kembali via tombol back browser (bfcache)
        window.addEventListener('pageshow', function () {
            window.resetSubmitButtons();
            window.hideLoadingOverlay();
        });
    </script>

    @stack('scripts')
</body>

</html>