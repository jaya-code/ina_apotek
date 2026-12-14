@extends(auth()->check() ? 'layouts.app' : 'errors.layout')

@section('title', '403 - Akses Ditolak')
@section('page_header', 'Akses Halaman Dibatasi')
@section('code', '403')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
    <li class="breadcrumb-item active">Akses Ditolak (403)</li>
@endsection

@section('content')
@if(auth()->check())
    <div class="row justify-content-center py-4">
        <div class="col-lg-8 col-md-10">
            <div class="card card-outline card-danger shadow-sm">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold text-dark mb-0">
                        <i class="fas fa-user-lock text-danger mr-2"></i> Akses Halaman Dibatasi
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-danger font-weight-bold px-2 py-1">Error 403</span>
                    </div>
                </div>
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                             style="width: 90px; height: 90px; background-color: #fee2e2; color: #dc2626; font-size: 38px;">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                    </div>

                    <h2 class="font-weight-bold text-dark mb-2" style="font-family: 'Outfit', sans-serif;">
                        Hak Akses Tidak Mencukupi
                    </h2>
                    
                    <p class="text-muted mx-auto mb-4" style="max-width: 520px; font-size: 1.05rem; line-height: 1.6;">
                        {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses yang mencukupi untuk membuka halaman atau modul ini. Fitur ini khusus dibatasi untuk Manager / Apoteker Pengelola.' }}
                    </p>

                    <div class="d-flex flex-wrap justify-content-center mt-4" style="gap: 12px;">
                        <button type="button" class="btn btn-secondary btn-lg px-4" onclick="handleGoBack()" id="btnGoBack" data-fallback="{{ route('dashboard') }}">
                            <i class="fas fa-arrow-left mr-2"></i> Kembali ke Halaman Sebelumnya
                        </button>

                        <a href="{{ route('sales.create') }}" class="btn btn-emerald btn-lg px-4" style="background-color: #059669; border-color: #059669; color: #fff;">
                            <i class="fas fa-cash-register mr-2"></i> Buka Kasir POS
                        </a>

                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-lg px-3">
                            <i class="fas fa-home mr-1"></i> Ke Dashboard
                        </a>
                    </div>
                </div>
                <div class="card-footer bg-light text-muted text-center text-sm py-2">
                    Akun Anda saat ini login sebagai: <strong>{{ auth()->user()->name }}</strong> (Role: <span class="badge badge-secondary">{{ strtoupper(auth()->user()->role) }}</span>).
                </div>
            </div>
        </div>
    </div>
@else
    <div class="error-icon-wrapper" style="background-color: #fee2e2; color: #dc2626;">
        <i class="fas fa-user-lock"></i>
    </div>

    <div class="error-code text-danger">403</div>
    <h2 class="error-title">Akses Halaman Dibatasi</h2>

    <p class="error-message">
        {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses yang mencukupi untuk membuka halaman atau modul ini. Silakan hubungi Apoteker Pengelola atau Manager sistem.' }}
    </p>
@endif
@endsection

@push('scripts')
<script>
    function handleGoBack(fallback) {
        const defaultUrl = fallback || (document.getElementById('btnGoBack') ? document.getElementById('btnGoBack').getAttribute('data-fallback') : null) || "{{ route('dashboard') }}";
        if (window.history.length > 1 && document.referrer && document.referrer !== window.location.href) {
            window.history.back();
        } else {
            window.location.href = defaultUrl;
        }
    }
</script>
@endpush
