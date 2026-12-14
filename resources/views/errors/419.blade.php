@extends('errors.layout')

@section('title', '419 - Sesi Halaman Berakhir')
@section('code', '419')

@section('content')
    <div class="error-icon-wrapper" style="background-color: #fef3c7; color: #d97706;">
        <i class="fas fa-hourglass-end"></i>
    </div>

    <div class="error-code text-warning">419</div>
    <h2 class="error-title">Sesi Halaman Telah Berakhir</h2>

    <p class="error-message">
        {{ $exception->getMessage() ?: 'Halaman telah tidak aktif dalam waktu lama demi keamanan transaksi apotek. Silakan kembali ke halaman sebelumnya atau muat ulang halaman untuk melanjutkan.' }}
    </p>
@endsection
