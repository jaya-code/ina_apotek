@extends('layouts.app')

@section('title', 'Riwayat Transaksi Penjualan Apotek')
@section('page_header', 'Riwayat Transaksi Kasir Penjualan (POS)')

@section('breadcrumb')
    <li class="breadcrumb-item active">Kasir Penjualan</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card card-outline card-info">
            <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-cash-register text-info mr-1"></i> Data Transaksi Penjualan
                    </h3>
                    <a href="{{ route('sales.create') }}" class="btn btn-info btn-sm">
                        <i class="fas fa-plus-circle mr-1"></i> Buka Kasir Penjualan (POS)
                    </a>
                </div>
            </div>

            <!-- Filter & Search Box -->
            <div class="card-body border-bottom bg-light py-3">
                <form action="{{ route('sales.index') }}" method="GET" class="row align-items-center">
                    <div class="col-md-4 mb-2 mb-md-0">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari No. Struk, Nama, atau No. HP..." value="{{ request('search') }}">
                    </div>

                    <div class="col-md-4 mb-2 mb-md-0">
                        <div class="input-group input-group-sm">
                            <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                            <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                            <div class="input-group-append">
                                <button class="btn btn-info" type="submit"><i class="fas fa-filter"></i></button>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 text-md-right">
                        @if(request()->hasAny(['search', 'start_date', 'end_date']))
                            <a href="{{ route('sales.index') }}" class="btn btn-sm btn-secondary">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Sales Table -->
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped table-valign-middle">
                    <thead>
                        <tr>
                            <th>No. Struk</th>
                            <th>Waktu Transaksi</th>
                            <th>Pelanggan</th>
                            <th>Item Obat</th>
                            <th class="text-right">Total Belanja</th>
                            <th class="text-right">HPP</th>
                            <th class="text-right">Laba Kotor</th>
                            <th>Metode Bayar</th>
                            <th style="width: 80px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $sale)
                            <tr>
                                <td>
                                    <a href="{{ route('sales.show', $sale->id) }}" class="font-weight-bold text-dark">
                                        {{ $sale->receipt_number }}
                                    </a>
                                </td>
                                <td>{{ $sale->transaction_date->format('d/m/Y H:i') }}</td>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $sale->customer_name }}</div>
                                    @if($sale->customer_phone)
                                        <a href="{{ $sale->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                                           class="badge badge-success px-2 py-1 mt-1 text-xs d-inline-flex align-items-center"
                                           title="Chat via WhatsApp ({{ $sale->customer_phone }})"
                                           style="text-decoration: none;">
                                            <i class="fab fa-whatsapp mr-1"></i> {{ $sale->customer_phone }}
                                        </a>
                                    @endif
                                </td>
                                <td>{{ $sale->items->sum('qty') }} item ({{ $sale->items->count() }} jenis)</td>
                                <td class="text-right font-weight-bold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                                <td class="text-right text-muted">Rp {{ number_format($sale->total_hpp, 0, ',', '.') }}</td>
                                <td class="text-right font-weight-bold text-success">+ Rp {{ number_format($sale->gross_profit, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $sale->payment_method === 'cash' ? 'badge-soft-success' : 'badge-soft-info' }} p-2">
                                        {{ strtoupper($sale->payment_method) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('sales.show', $sale->id) }}" class="btn btn-sm btn-light border" title="Lihat Struk">
                                        <i class="fas fa-receipt"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="fas fa-receipt fa-3x mb-3 text-secondary"></i>
                                    <p>Belum ada transaksi penjualan di kasir.</p>
                                    <a href="{{ route('sales.create') }}" class="btn btn-sm btn-info">
                                        <i class="fas fa-cash-register mr-1"></i> Buka Kasir Penjualan
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($sales->hasPages())
                <div class="card-footer clearfix bg-white">
                    {{ $sales->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
