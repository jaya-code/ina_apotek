@extends('errors.layout')

@section('title', '500 - Terjadi Kesalahan Server')
@section('code', '500')

@section('content')
    <div class="error-icon-wrapper" style="background-color: #fee2e2; color: #b91c1c;">
        <i class="fas fa-tools"></i>
    </div>

    <div class="error-code text-danger">500</div>
    <h2 class="error-title">Terjadi Kesalahan pada Server</h2>

    <p class="error-message">
        {{ $exception->getMessage() ?: 'Sistem sedang mengalami kendala teknis sementara saat memproses permintaan Anda. Silakan coba kembali beberapa saat lagi.' }}
    </p>
@endsection
