@extends('layouts.app')

@section('title', 'Dashboard Ringkasan Apotek')
@section('page_header', 'Dashboard Eksekutif Apotek')

@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<!-- KPI Stat Cards -->
<div class="row">
    <!-- Penjualan Hari Ini -->
    <div class="col-lg-3 col-6">
        <div class="small-box bg-emerald text-white p-3">
            <div class="inner">
                <p class="text-uppercase text-white-50 font-weight-bold mb-1" style="font-size: 0.8rem;">Penjualan Hari Ini</p>
                <h3 class="font-weight-bold mb-1" style="font-size: 1.6rem;">Rp {{ number_format($todaySales, 0, ',', '.') }}</h3>
                <p class="mb-0 text-white-50" style="font-size: 0.85rem;"><i class="fas fa-calendar-day mr-1"></i> Transaksi Harian</p>
            </div>
            <div class="icon" style="top: 15px; right: 15px; font-size: 55px; opacity: 0.25;">
                <i class="fas fa-cash-register"></i>
            </div>
        </div>
    </div>

    <!-- Penjualan Bulan Ini -->
    <div class="col-lg-3 col-6">
        <div class="small-box bg-gradient-blue text-white p-3">
            <div class="inner">
                <p class="text-uppercase text-white-50 font-weight-bold mb-1" style="font-size: 0.8rem;">Omset Bulan Ini</p>
                <h3 class="font-weight-bold mb-1" style="font-size: 1.6rem;">Rp {{ number_format($monthSales, 0, ',', '.') }}</h3>
                <p class="mb-0 text-white-50" style="font-size: 0.85rem;"><i class="fas fa-chart-line mr-1"></i> Laba Kotor: Rp {{ number_format($monthGrossProfit, 0, ',', '.') }}</p>
            </div>
            <div class="icon" style="top: 15px; right: 15px; font-size: 55px; opacity: 0.25;">
                <i class="fas fa-chart-bar"></i>
            </div>
        </div>
    </div>

    <!-- Laba Bersih Bulan Ini -->
    <div class="col-lg-3 col-6">
        <div class="small-box {{ $monthNetProfit >= 0 ? 'bg-gradient-teal' : 'bg-gradient-danger' }} text-white p-3">
            <div class="inner">
                <p class="text-uppercase text-white-50 font-weight-bold mb-1" style="font-size: 0.8rem;">Laba Bersih Bulan Ini</p>
                <h3 class="font-weight-bold mb-1" style="font-size: 1.6rem;">Rp {{ number_format($monthNetProfit, 0, ',', '.') }}</h3>
                <p class="mb-0 text-white-50" style="font-size: 0.85rem;"><i class="fas fa-receipt mr-1"></i> Biaya: Rp {{ number_format($monthExpenses, 0, ',', '.') }}</p>
            </div>
            <div class="icon" style="top: 15px; right: 15px; font-size: 55px; opacity: 0.25;">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
        </div>
    </div>

    <!-- Stok Menipis / PBF Alerts -->
    <div class="col-lg-3 col-6">
        <div class="small-box bg-gradient-amber text-white p-3">
            <div class="inner">
                <p class="text-uppercase text-white-50 font-weight-bold mb-1" style="font-size: 0.8rem;">Stok Menipis & Kadaluarsa</p>
                <h3 class="font-weight-bold mb-1" style="font-size: 1.6rem;">{{ $lowStockProducts }} <span style="font-size: 1rem;">Obat</span></h3>
                <p class="mb-0 text-white-50" style="font-size: 0.85rem;"><i class="fas fa-exclamation-triangle mr-1"></i> {{ $expiringBatches->count() }} Batch Mendekati Exp</p>
            </div>
            <div class="icon" style="top: 15px; right: 15px; font-size: 55px; opacity: 0.25;">
                <i class="fas fa-boxes"></i>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions Banner -->
<div class="row mb-3">
    <div class="col-12">
        <div class="card bg-white shadow-sm border-0">
            <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <div class="bg-light rounded p-2 text-success mr-3">
                        <i class="fas fa-bolt fa-2x"></i>
                    </div>
                    <div>
                        <h5 class="font-weight-bold mb-0">Akses Cepat Alur Apotek</h5>
                        <p class="text-muted text-sm mb-0">PBF &rarr; Faktur Pembelian &rarr; HPP & Margin Otomatis &rarr; Stok & Penjualan</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('purchases.create') }}" class="btn btn-emerald mr-2 mb-1">
                        <i class="fas fa-file-invoice mr-1"></i> + Faktur Pembelian PBF
                    </a>
                    <a href="{{ route('sales.create') }}" class="btn btn-info mr-2 mb-1">
                        <i class="fas fa-cash-register mr-1"></i> Kasir Penjualan (POS)
                    </a>
                    <a href="{{ route('bep.index') }}" class="btn btn-warning text-white mr-2 mb-1">
                        <i class="fas fa-balance-scale mr-1"></i> Hitung BEP & Grafik
                    </a>
                    <a href="{{ route('reports.profit-loss.index') }}" class="btn btn-outline-success mb-1">
                        <i class="fas fa-chart-line mr-1"></i> Laba Rugi
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Trend Chart & Unpaid Invoices -->
<div class="row">
    <!-- Chart Tren Penjualan vs Laba -->
    <div class="col-lg-8">
        <div class="card card-outline card-success">
            <div class="card-header border-0">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-chart-area text-success mr-1"></i> Tren Penjualan & Laba Bersih (6 Bulan Terakhir)
                    </h3>
                    <a href="{{ route('reports.profit-loss.index') }}" class="text-sm font-weight-bold text-success">
                        Lihat Laporan Lengkap <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="position-relative mb-4">
                    <canvas id="salesChart" height="260"></canvas>
                </div>
            </div>
        </div>

        <!-- Transaksi Penjualan Terkini -->
        <div class="card">
            <div class="card-header border-0">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-receipt text-info mr-1"></i> Transaksi Penjualan Terkini
                </h3>
                <div class="card-tools">
                    <a href="{{ route('sales.index') }}" class="btn btn-tool btn-sm">
                        <i class="fas fa-bars"></i> Selengkapnya
                    </a>
                </div>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-striped table-valign-middle">
                    <thead>
                        <tr>
                            <th>No. Struk</th>
                            <th>Waktu</th>
                            <th>Pelanggan</th>
                            <th>Total Belanja</th>
                            <th>Laba Kotor</th>
                            <th>Metode</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSales as $sale)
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
                                           title="Chat via WhatsApp ({{ $sale->customer_phone }})">
                                            <i class="fab fa-whatsapp mr-1"></i> {{ $sale->customer_phone }}
                                        </a>
                                    @endif
                                </td>
                                <td class="font-weight-bold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                                <td class="text-success font-weight-bold">+ Rp {{ number_format($sale->gross_profit, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $sale->payment_method === 'cash' ? 'badge-soft-success' : 'badge-soft-info' }}">
                                        {{ strtoupper($sale->payment_method) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada transaksi penjualan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sidebar Right: Hutang PBF & Batch Expired Alert -->
    <div class="col-lg-4">
        <!-- Tagihan Faktur PBF Belum Lunas -->
        <div class="card card-outline card-warning">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-file-invoice text-warning mr-1"></i> Tagihan Faktur PBF (Hutang)
                </h3>
                <div class="card-tools">
                    <a href="{{ route('purchases.index', ['payment_status' => 'unpaid']) }}" class="badge badge-warning">
                        Semua Hutang
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="products-list product-list-in-card pl-3 pr-3">
                    @forelse($unpaidPurchases as $inv)
                        <li class="item py-2">
                            <div class="product-info ml-0">
                                <a href="{{ route('purchases.show', $inv->id) }}" class="product-title font-weight-bold">
                                    {{ $inv->invoice_number }}
                                    <span class="badge badge-danger float-right">Rp {{ number_format($inv->grand_total, 0, ',', '.') }}</span>
                                </a>
                                <span class="product-description text-sm text-muted">
                                    <i class="fas fa-truck text-muted mr-1"></i> {{ $inv->pbf?->name }} | 
                                    <span class="{{ $inv->is_overdue ? 'text-danger font-weight-bold' : '' }}">
                                        Jatuh Tempo: {{ $inv->due_date->format('d/m/Y') }}
                                        @if($inv->is_overdue) <i class="fas fa-exclamation-circle text-danger"></i> Lewat! @endif
                                    </span>
                                </span>
                            </div>
                        </li>
                    @empty
                        <li class="item py-3 text-center text-muted">
                            <i class="fas fa-check-circle text-success mr-1"></i> Tidak ada tagihan PBF yang tertunda.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <!-- Peringatan Obat Mendekati Kadaluarsa -->
        <div class="card card-outline card-danger">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-calendar-times text-danger mr-1"></i> Batch Mendekati Expired (< 90 Hari)
                </h3>
            </div>
            <div class="card-body p-0">
                <ul class="products-list product-list-in-card pl-3 pr-3">
                    @forelse($expiringBatches as $batch)
                        <li class="item py-2">
                            <div class="product-info ml-0">
                                <span class="product-title font-weight-bold text-dark">
                                    {{ $batch->product?->name }}
                                    <span class="badge badge-warning float-right">{{ $batch->stock }} sisa</span>
                                </span>
                                <span class="product-description text-sm">
                                    Batch: <code>{{ $batch->batch_no }}</code> | Exp: <span class="text-danger font-weight-bold">{{ $batch->expired_date->format('d M Y') }}</span>
                                </span>
                            </div>
                        </li>
                    @empty
                        <li class="item py-3 text-center text-muted">
                            <i class="fas fa-shield-alt text-success mr-1"></i> Seluruh stok obat aman dan segar.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <!-- Info Margin & Sistem Apotek -->
        <div class="card bg-gradient-dark text-white">
            <div class="card-body">
                <h5 class="font-weight-bold mb-2"><i class="fas fa-percentage text-warning mr-1"></i> Margin Apotek Aktif</h5>
                <p class="text-sm text-white-50 mb-2">
                    Margin Default Apotek: <span class="badge badge-warning font-weight-bold" style="font-size: 0.95rem;">{{ \App\Models\Setting::get('default_margin', 20.00) }}%</span>
                </p>
                <p class="text-xs text-white-50 mb-0">
                    Sistem mendukung margin per kategori produk dan override langsung saat input faktur pembelian PBF.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var ctx = document.getElementById('salesChart').getContext('2d');
        var labels = {!! json_encode($chartLabels) !!};
        var salesData = {!! json_encode($salesTrend) !!};
        var profitData = {!! json_encode($profitTrend) !!};

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Penjualan (Omset)',
                        backgroundColor: '#059669',
                        borderColor: '#047857',
                        borderRadius: 6,
                        data: salesData
                    },
                    {
                        label: 'Laba Bersih',
                        backgroundColor: '#0ea5e9',
                        borderColor: '#0284c7',
                        borderRadius: 6,
                        data: profitData
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value);
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush
