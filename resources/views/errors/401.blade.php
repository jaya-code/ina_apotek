@extends('errors.layout')

@section('title', '401 - Belum Masuk Sistem')
@section('code', '401')

@section('content')
    <div class="error-icon-wrapper" style="background-color: #e0f2fe; color: #0284c7;">
        <i class="fas fa-sign-in-alt"></i>
    </div>

    <div class="error-code text-info">401</div>
    <h2 class="error-title">Autentikasi Diperlukan</h2>

    <p class="error-message">
        {{ $exception->getMessage() ?: 'Anda belum masuk ke dalam akun sistem apotek. Silakan login terlebih dahulu untuk mengakses menu ini.' }}
    </p>
@endsection
