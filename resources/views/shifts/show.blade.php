@extends('layouts.app')

@section('title', 'Detail Rekap Shift #' . $shift->id)
@section('page_header', 'Detail & Rekapitulasi Shift Kasir #' . $shift->id)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('shifts.index') }}">Shift Kasir</a></li>
    <li class="breadcrumb-item active">Shift #{{ $shift->id }}</li>
@endsection

@section('content')
    <div class="row">
        <!-- Kolom Kiri: Informasi Shift & Status -->
        <div class="col-lg-4">
            <!-- Status Card -->
            <div
                class="card card-outline {{ $shift->status === 'open' ? 'card-success' : 'card-secondary' }} shadow-sm mb-3">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold text-dark mb-0">
                        <i class="fas fa-info-circle text-success mr-1"></i> Status Shift
                    </h3>
                    <span
                        class="badge {{ $shift->status === 'open' ? 'badge-success' : 'badge-secondary' }} p-2 font-weight-bold">
                        {{ strtoupper($shift->status) }}
                    </span>
                </div>
                <div class="card-body box-profile">
                    <ul class="list-group list-group-unbordered mb-3">
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Petugas Kasir:</b>
                            <span class="font-weight-bold text-dark">{{ $shift->user?->name }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Waktu Buka Shift:</b>
                            <span>{{ $shift->start_time->format('d/m/Y H:i') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Waktu Tutup Shift:</b>
                            <span>{{ $shift->end_time ? $shift->end_time->format('d/m/Y H:i') : 'Masih Berjalan' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Modal Kas Awal:</b>
                            <span class="font-weight-bold text-dark">Rp
                                {{ number_format($shift->starting_cash, 0, ',', '.') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Penjualan Tunai:</b>
                            @if($shift->status === 'closed')
                                <span class="font-weight-bold text-success">Rp
                                    {{ number_format($shift->cash_sales, 0, ',', '.') }}</span>
                            @else
                                <span class="badge badge-secondary p-1"><i class="fas fa-eye-slash mr-1"></i> Disembunyikan Saat
                                    Shift Aktif</span>
                            @endif
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Penjualan Non-Tunai:</b>
                            <span class="font-weight-bold text-info">Rp
                                {{ number_format($shift->non_cash_sales, 0, ',', '.') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Total Penjualan:</b>
                            @if($shift->status === 'closed')
                                <span class="font-weight-bold text-dark" style="font-size: 1.05rem;">Rp
                                    {{ number_format($shift->total_sales, 0, ',', '.') }}</span>
                            @else
                                <span class="badge badge-secondary p-1"><i class="fas fa-lock mr-1"></i> Muncul Setelah Shift
                                    Ditutup</span>
                            @endif
                        </li>
                        <li class="list-group-item d-flex justify-content-between bg-light">
                            <b>Kas Seharusnya di Laci:</b>
                            @if($shift->status === 'closed')
                                <span class="font-weight-bold text-dark" style="font-size: 1.1rem;">Rp
                                    {{ number_format($shift->expected_cash, 0, ',', '.') }}</span>
                            @else
                                <span class="badge badge-secondary p-1"><i class="fas fa-eye-slash mr-1"></i> Disembunyikan
                                    (Blind Closing)</span>
                            @endif
                        </li>
                        @if($shift->status === 'closed')
                            <li class="list-group-item d-flex justify-content-between">
                                <b>Kas Fisik Aktual:</b>
                                <span class="font-weight-bold text-primary" style="font-size: 1.1rem;">Rp
                                    {{ number_format($shift->actual_cash, 0, ',', '.') }}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <b>Selisih Kas:</b>
                                @if($shift->cash_difference == 0)
                                    <span class="badge badge-success p-2 font-weight-bold">PAS (Rp 0)</span>
                                @elseif($shift->cash_difference > 0)
                                    <span class="badge badge-info p-2 font-weight-bold">+ Rp
                                        {{ number_format($shift->cash_difference, 0, ',', '.') }}</span>
                                @else
                                    <span class="badge badge-danger p-2 font-weight-bold">- Rp
                                        {{ number_format(abs($shift->cash_difference), 0, ',', '.') }}</span>
                                @endif
                            </li>
                        @endif
                    </ul>

                    @if($shift->status === 'open')
                        <a href="{{ route('shifts.close', $shift->id) }}"
                            class="btn btn-danger btn-block font-weight-bold mb-2">
                            <i class="fas fa-door-closed mr-1"></i> Tutup Shift Ini
                        </a>
                        <a href="{{ route('sales.create') }}" class="btn btn-emerald btn-block font-weight-bold mb-2">
                            <i class="fas fa-cash-register mr-1"></i> Buka Kasir POS
                        </a>
                    @else
                        <a href="{{ route('shifts.print', $shift->id) }}" target="_blank"
                            class="btn btn-dark btn-block font-weight-bold mb-2">
                            <i class="fas fa-print mr-1"></i> Cetak Rekap Shift Kasir
                        </a>
                    @endif
                    <a href="{{ route('shifts.index') }}" class="btn btn-secondary btn-block">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Riwayat
                    </a>
                </div>
            </div>

            @if($shift->notes || $shift->closing_notes)
                <div class="card bg-light border shadow-sm">
                    <div class="card-body p-3">
                        @if($shift->notes)
                            <h6 class="font-weight-bold text-dark mb-1">Catatan Buka Shift:</h6>
                            <p class="text-sm text-muted mb-2">{{ $shift->notes }}</p>
                        @endif
                        @if($shift->closing_notes)
                            <h6 class="font-weight-bold text-dark mb-1">Catatan Tutup Shift:</h6>
                            <p class="text-sm text-muted mb-0">{{ $shift->closing_notes }}</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- Kolom Kanan: Rincian Transaksi Selama Shift -->
        <div class="col-lg-8">
            <div class="card card-outline card-primary shadow-sm">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-receipt text-primary mr-1"></i> Rincian Transaksi Penjualan pada Shift Ini
                        ({{ $shift->sales->count() }} Struk)
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped table-valign-middle">
                        <thead>
                            <tr>
                                <th>No. Struk</th>
                                <th>Waktu</th>
                                <th>Pelanggan</th>
                                <th class="text-right">Total Belanja</th>
                                <th>Metode</th>
                                <th style="width: 70px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($shift->sales as $sale)
                                <tr>
                                    <td>
                                        <a href="{{ route('sales.show', $sale->id) }}" class="font-weight-bold text-dark">
                                            {{ $sale->receipt_number }}
                                        </a>
                                    </td>
                                    <td>{{ $sale->transaction_date->format('H:i:s') }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $sale->customer_name }}</div>
                                        @if($sale->customer_phone)
                                            <a href="{{ $sale->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                                               class="badge badge-success px-2 py-1 mt-1 text-xs d-inline-flex align-items-center"
                                               title="Chat via WhatsApp ({{ $sale->customer_phone }})">
                                                <i class="fab fa-whatsapp mr-1"></i> {{ $sale->customer_phone }}
                                            </a>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold">Rp
                                        {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                                    <td>
                                        <span
                                            class="badge {{ $sale->payment_method === 'cash' ? 'badge-soft-success' : 'badge-soft-info' }} p-1">
                                            {{ strtoupper($sale->payment_method) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('sales.show', $sale->id) }}" class="btn btn-xs btn-light border"
                                            title="Lihat Struk">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Belum ada transaksi penjualan pada shift
                                        ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection