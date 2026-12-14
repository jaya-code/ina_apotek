@extends('layouts.app')

@section('title', 'Struk Penjualan: ' . $sale->receipt_number)
@section('page_header', 'Struk Transaksi Penjualan Apotek')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">Kasir Penjualan</a></li>
    <li class="breadcrumb-item active">{{ $sale->receipt_number }}</li>
@endsection

@push('styles')
    <style>
        @media print {
            @page {
                size: 58mm auto;
                margin: 0;
            }

            body {
                background-color: #fff !important;
                color: #000 !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 9.5px !important;
            }

            .main-header,
            .main-sidebar,
            .content-header,
            .main-footer,
            .breadcrumb,
            .no-print,
            nav {
                display: none !important;
            }

            .content-wrapper {
                margin-left: 0 !important;
                padding: 0 !important;
                background: none !important;
            }

            #printableReceipt {
                box-shadow: none !important;
                border: none !important;
                width: 42mm !important;
                max-width: 42mm !important;
                margin: 0 auto !important;
                padding: 1mm 3px 1mm 0 !important;
                word-wrap: break-word !important;
                overflow-wrap: break-word !important;
            }
        }
    </style>
@endpush

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <!-- Printable Struk Card -->
            <div class="card shadow-sm border p-4 bg-white" id="printableReceipt">
                <div class="text-center border-bottom pb-3 mb-3">
                    <h4 class="font-weight-bold text-success mb-1">
                        <i class="fas fa-prescription-bottle-alt mr-1"></i>
                        {{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}
                    </h4>
                    <p class="text-muted text-sm mb-1">
                        {{ \App\Models\Setting::get('pharmacy_address', 'Jl. Sudirman No. 123, Jakarta') }}</p>
                    <p class="text-muted text-xs mb-0">Telp:
                        {{ \App\Models\Setting::get('pharmacy_phone', '0812-3456-7890') }} | SIA:
                        {{ \App\Models\Setting::get('sia_number', '-') }}</p>
                </div>

                <div class="d-flex justify-content-between text-sm mb-2">
                    <span>No. Struk: <b>{{ $sale->receipt_number }}</b></span>
                    <span>{{ $sale->transaction_date->format('d/m/Y H:i') }}</span>
                </div>
                <div class="d-flex justify-content-between text-sm mb-3">
                    <span>Pelanggan: <b>{{ $sale->customer_name }}</b>
                        @if($sale->customer_phone)
                            <a href="{{ $sale->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                               class="badge badge-success ml-1 no-print font-weight-bold" title="Chat via WhatsApp">
                                <i class="fab fa-whatsapp mr-1"></i>{{ $sale->customer_phone }}
                            </a>
                            <span class="d-none d-print-inline">({{ $sale->customer_phone }})</span>
                        @endif
                        @if($sale->isForeigner())
                            <span class="badge badge-primary ml-1 font-weight-bold" style="font-size: 0.72rem;"><i class="fas fa-globe mr-1"></i> WNA / Tourist</span>
                        @endif
                    </span>
                    <span>Metode: <b class="text-uppercase">{{ $sale->payment_method }}</b></span>
                </div>

                <table class="table table-sm border-top border-bottom">
                    <thead>
                        <tr>
                            <th>Item Obat</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Harga</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sale->items as $item)
                            <tr>
                                <td>
                                    <span class="font-weight-bold text-dark">{{ $item->product?->name }}</span>
                                    @if($item->batch)
                                        <small class="d-block text-muted">Batch: {{ $item->batch->batch_no }}</small>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="font-weight-bold">{{ $item->qty }} {{ $item->unit?->short_name ?? $item->product?->unit?->short_name ?? 'Pcs' }}</span>
                                    @if($item->conversion_factor > 1)
                                        <small class="d-block text-muted">(= {{ $item->effective_base_qty }} {{ $item->product?->unit?->short_name }})</small>
                                    @endif
                                </td>
                                <td class="text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                                <td class="text-right font-weight-bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="py-2">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Subtotal:</span>
                        <span>Rp {{ number_format($sale->total_amount + $sale->discount_amount, 0, ',', '.') }}</span>
                    </div>
                    @if($sale->discount_amount > 0)
                        <div class="d-flex justify-content-between mb-1 text-danger">
                            <span>Diskon Transaksi:</span>
                            <span>- Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between font-weight-bold text-dark mb-1" style="font-size: 1.15rem;">
                        <span>Grand Total:</span>
                        <span class="text-success">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Jumlah Bayar:</span>
                        <span>Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between font-weight-bold">
                        <span>Kembalian:</span>
                        <span>Rp {{ number_format($sale->change_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="text-center border-top pt-3 mt-3 text-muted text-xs">
                    <p class="mb-1">Terima kasih atas kunjungan dan kepercayaan Anda.</p>
                    <p class="mb-0 font-italic">Semoga lekas sembuh dan sehat selalu!</p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex justify-content-between mt-3 mb-5">
                <a href="{{ route('sales.create') }}" class="btn btn-emerald">
                    <i class="fas fa-plus mr-1"></i> Transaksi Baru
                </a>
                <div>
                    <a href="{{ route('sales.index') }}" class="btn btn-secondary mr-2">
                        <i class="fas fa-list mr-1"></i> Riwayat
                    </a>
                    <a href="{{ route('sales.print', $sale->id) }}" target="_blank"
                        class="btn btn-dark font-weight-bold mr-1">
                        <i class="fas fa-print mr-1"></i> Cetak Struk POS-58
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection