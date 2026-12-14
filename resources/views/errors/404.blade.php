@php
    $rawMessage = $exception ? $exception->getMessage() : '';
    $prev = $exception ? $exception->getPrevious() : null;
    $path = request()->path();

    $isModelNotFound = false;
    $modelClass = null;
    $searchedId = null;

    if ($prev instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
        $isModelNotFound = true;
        $modelClass = $prev->getModel();
        $ids = $prev->getIds();
        $searchedId = !empty($ids) ? implode(', ', $ids) : null;
    } elseif ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
        $isModelNotFound = true;
        $modelClass = $exception->getModel();
        $ids = $exception->getIds();
        $searchedId = !empty($ids) ? implode(', ', $ids) : null;
    } elseif (str_contains($rawMessage, 'No query results for model')) {
        $isModelNotFound = true;
        if (preg_match('/\[([^\]]+)\]\s*(.*)/', $rawMessage, $matches)) {
            $modelClass = $matches[1] ?? null;
            $searchedId = trim($matches[2] ?? '');
        }
    }

    $isEditAttempt = str_contains($path, 'edit') || request()->is('*/edit') || request()->is('*/*/edit');

    $base = $modelClass ? class_basename($modelClass) : null;

    if ($base === 'Product' || request()->is('products*')) {
        $moduleLabel = 'Master Obat';
        $moduleIndexRoute = 'products.index';
        $moduleIcon = 'fas fa-pills';
        $itemLabel = 'Obat / Produk';
    } elseif ($base === 'Pbf' || request()->is('pbf*')) {
        $moduleLabel = 'PBF (Distributor)';
        $moduleIndexRoute = 'pbf.index';
        $moduleIcon = 'fas fa-truck-loading';
        $itemLabel = 'Distributor PBF';
    } elseif ($base === 'StockOpname' || request()->is('stock-opnames*')) {
        $moduleLabel = 'Stok Opname';
        $moduleIndexRoute = 'stock-opnames.index';
        $moduleIcon = 'fas fa-clipboard-check';
        $itemLabel = 'Sesi Stok Opname';
    } elseif ($base === 'Purchase' || request()->is('purchases*')) {
        $moduleLabel = 'Faktur Pembelian';
        $moduleIndexRoute = 'purchases.index';
        $moduleIcon = 'fas fa-file-invoice';
        $itemLabel = 'Faktur Pembelian';
    } elseif ($base === 'Sale' || request()->is('sales*')) {
        $moduleLabel = 'Penjualan / Kasir';
        $moduleIndexRoute = 'sales.index';
        $moduleIcon = 'fas fa-cash-register';
        $itemLabel = 'Transaksi Penjualan';
    } elseif ($base === 'Category' || request()->is('categories*')) {
        $moduleLabel = 'Kategori Obat';
        $moduleIndexRoute = 'categories.index';
        $moduleIcon = 'fas fa-tags';
        $itemLabel = 'Kategori Obat';
    } elseif ($base === 'Expense' || request()->is('expenses*')) {
        $moduleLabel = 'Biaya Pengeluaran';
        $moduleIndexRoute = 'expenses.index';
        $moduleIcon = 'fas fa-money-bill-wave';
        $itemLabel = 'Biaya Pengeluaran';
    } elseif ($base === 'User' || request()->is('users*')) {
        $moduleLabel = 'Manajemen User';
        $moduleIndexRoute = 'users.index';
        $moduleIcon = 'fas fa-users-cog';
        $itemLabel = 'User / Staf';
    } else {
        $itemLabel = 'Data';
        $moduleLabel = 'Data';
        $moduleIndexRoute = auth()->check() ? 'dashboard' : null;
        $moduleIcon = 'fas fa-table';
    }

    if (!$searchedId) {
        $segments = request()->segments();
        foreach ($segments as $seg) {
            if (is_numeric($seg)) {
                $searchedId = $seg;
                break;
            }
        }
    }

    $isDataNotFound = $isModelNotFound || ($searchedId !== null && $searchedId !== '');

    if ($isDataNotFound) {
        if ($isEditAttempt) {
            $pageTitle = 'Edit Data: ID Tidak Ditemukan';
            $pageHeader = 'Edit Data: ID Tidak Ditemukan';
            $cardTitle = 'Gagal Membuka Form Edit: Data Tidak Ditemukan';
            $headline = 'Data yang Ingin Diedit Tidak Ditemukan';
            $message = 'Sistem tidak dapat menemukan data ' . $itemLabel . ($searchedId ? ' dengan ID #' . $searchedId : '') . ' di dalam database apotek. Data tersebut mungkin telah dihapus, belum pernah dibuat, atau ID yang dimasukkan salah.';
        } else {
            $pageTitle = 'Data Tidak Ditemukan di Database';
            $pageHeader = 'Data Tidak Ditemukan';
            $cardTitle = 'Data Tidak Ditemukan di Database';
            $headline = 'Data ' . $itemLabel . ' Tidak Ditemukan';
            $message = 'Data ' . $itemLabel . ($searchedId ? ' dengan ID #' . $searchedId : '') . ' tidak tersedia di dalam database sistem apotek atau telah dihapus.';
        }
        $icon = 'fas fa-database';
        $detailInfo = 'ID yang dicari: <strong>' . ($searchedId ? '#' . e($searchedId) : 'Tidak diketahui') . '</strong> &bull; Modul: <strong>' . e($moduleLabel) . '</strong>';
    } else {
        $pageTitle = '404 - Halaman Tidak Ditemukan';
        $pageHeader = 'Halaman Tidak Ditemukan';
        $cardTitle = 'Halaman Tidak Ditemukan';
        $headline = 'Halaman Tidak Ditemukan';
        $message = 'Maaf, alamat URL atau tautan halaman yang Anda buka tidak ditemukan, telah dipindahkan, atau tidak lagi tersedia di sistem apotek.';
        $icon = 'fas fa-search-location';
        $detailInfo = null;
    }

    $fallbackUrl = ($moduleIndexRoute && \Illuminate\Support\Facades\Route::has($moduleIndexRoute)) ? route($moduleIndexRoute) : (auth()->check() ? route('dashboard') : url('/'));
@endphp

@extends(auth()->check() ? 'layouts.app' : 'errors.layout')

@section('title', $pageTitle)
@section('page_header', $pageHeader)
@section('code', '404')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
    <li class="breadcrumb-item active">{{ $pageTitle }}</li>
@endsection

@section('content')
@if(auth()->check())
    <div class="row justify-content-center py-4">
        <div class="col-lg-8 col-md-10">
            <div class="card card-outline card-warning shadow-sm">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold text-dark mb-0">
                        <i class="{{ $icon }} text-warning mr-2"></i> {{ $cardTitle }}
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-warning font-weight-bold px-2 py-1">Error 404</span>
                    </div>
                </div>
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                             style="width: 90px; height: 90px; background-color: #fef3c7; color: #d97706; font-size: 38px;">
                            <i class="{{ $icon }}"></i>
                        </div>
                    </div>

                    <h2 class="font-weight-bold text-dark mb-2" style="font-family: 'Outfit', sans-serif;">
                        {{ $headline }}
                    </h2>
                    
                    <p class="text-muted mx-auto mb-4" style="max-width: 520px; font-size: 1.05rem; line-height: 1.6;">
                        {{ $message }}
                    </p>

                    @if($detailInfo)
                        <div class="alert alert-light border text-left mx-auto mb-4 py-2 px-3 shadow-none" style="max-width: 520px; font-size: 0.9rem; background-color: #f8fafc;">
                            <i class="fas fa-info-circle text-info mr-1"></i> {!! $detailInfo !!}
                        </div>
                    @endif

                    <div class="d-flex flex-wrap justify-content-center mt-4" style="gap: 12px;">
                        <button type="button" class="btn btn-secondary btn-lg px-4" onclick="handleGoBack()" id="btnGoBack" data-fallback="{{ $fallbackUrl }}">
                            <i class="fas fa-arrow-left mr-2"></i> Kembali ke Halaman Sebelumnya
                        </button>

                        @if($moduleIndexRoute && \Illuminate\Support\Facades\Route::has($moduleIndexRoute) && $moduleIndexRoute !== 'dashboard')
                            <a href="{{ route($moduleIndexRoute) }}" class="btn btn-emerald btn-lg px-4" style="background-color: #059669; border-color: #059669; color: #fff;">
                                <i class="{{ $moduleIcon }} mr-2"></i> Ke {{ $moduleLabel }}
                            </a>
                        @endif

                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-lg px-3">
                            <i class="fas fa-home mr-1"></i> Ke Dashboard
                        </a>
                    </div>
                </div>
                <div class="card-footer bg-light text-muted text-center text-sm py-2">
                    Pastikan ID atau tautan yang Anda tuju sudah benar. Hubungi penanggung jawab sistem jika data ini seharusnya ada.
                </div>
            </div>
        </div>
    </div>
@else
    <div class="error-icon-wrapper bg-soft-warning" style="background-color: #fef3c7; color: #d97706;">
        <i class="{{ $icon }}"></i>
    </div>

    <div class="error-code text-warning">404</div>
    <h2 class="error-title">{{ $headline }}</h2>

    <p class="error-message">
        {{ $message }}
    </p>

    @if($detailInfo)
        <div class="alert alert-light border text-left mx-auto mb-3 py-2 px-3" style="max-width: 480px; font-size: 0.88rem; background-color: #f8fafc;">
            <i class="fas fa-info-circle text-info mr-1"></i> {!! $detailInfo !!}
        </div>
    @endif
@endif
@endsection

@if(!auth()->check())
@section('actions')
    <div class="action-buttons mt-4">
        <button type="button" class="btn btn-back btn-lg px-4 py-2" onclick="handleGoBack()" id="btnGoBack" data-fallback="{{ $fallbackUrl }}">
            <i class="fas fa-arrow-left mr-2 text-secondary"></i> Kembali ke Halaman Sebelumnya
        </button>

        @if($moduleIndexRoute && \Illuminate\Support\Facades\Route::has($moduleIndexRoute) && $moduleIndexRoute !== 'dashboard')
            <a href="{{ route($moduleIndexRoute) }}" class="btn btn-emerald btn-lg px-4 py-2">
                <i class="{{ $moduleIcon }} mr-2"></i> Ke {{ $moduleLabel }}
            </a>
        @endif

        <a href="{{ url('/') }}" class="btn btn-outline-secondary btn-lg px-4 py-2">
            <i class="fas fa-home mr-2"></i> Ke Dashboard
        </a>
    </div>
@endsection
@endif

@push('scripts')
<script>
    function handleGoBack(fallback) {
        const defaultUrl = fallback || (document.getElementById('btnGoBack') ? document.getElementById('btnGoBack').getAttribute('data-fallback') : null) || "{{ $fallbackUrl }}";
        if (window.history.length > 1 && document.referrer && document.referrer !== window.location.href) {
            window.history.back();
        } else {
            window.location.href = defaultUrl;
        }
    }
</script>
@endpush
