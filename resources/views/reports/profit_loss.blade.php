@extends('layouts.app')

@section('title', 'Laporan Laba Rugi Apotek')
@section('page_header', 'Laporan Laba Rugi (Income Statement)')

@section('breadcrumb')
    <li class="breadcrumb-item active">Laba Rugi</li>
@endsection

@section('content')
<!-- Filter Period Card -->
<div class="card card-outline card-success shadow-sm mb-4">
    <div class="card-header bg-light">
        <h3 class="card-title font-weight-bold text-dark">
            <i class="fas fa-filter text-success mr-1"></i> Filter Periode Laporan Laba Rugi
        </h3>
    </div>
    <div class="card-body">
        <form action="{{ route('reports.profit-loss.index') }}" method="GET" class="row align-items-end" id="filterForm">
            <!-- Filter Type -->
            <div class="col-md-3 form-group mb-2">
                <label for="filter_type" class="font-weight-bold">Tipe Periode</label>
                <select name="filter_type" id="filter_type" class="form-control" onchange="toggleFilterInputs()">
                    <option value="daily" {{ $data['filter_type'] === 'daily' ? 'selected' : '' }}>Harian</option>
                    <option value="monthly" {{ $data['filter_type'] === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                    <option value="yearly" {{ $data['filter_type'] === 'yearly' ? 'selected' : '' }}>Tahunan</option>
                    <option value="custom" {{ $data['filter_type'] === 'custom' ? 'selected' : '' }}>Kustom Rentang Tanggal</option>
                </select>
            </div>

            <!-- Start Date -->
            <div class="col-md-3 form-group mb-2" id="start_date_group">
                <label for="start_date" class="font-weight-bold" id="start_date_label">Tanggal / Bulan / Tahun</label>
                <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $data['start_date'] }}">
            </div>

            <!-- End Date (for custom) -->
            <div class="col-md-3 form-group mb-2" id="end_date_group" style="{{ $data['filter_type'] === 'custom' ? '' : 'display:none;' }}">
                <label for="end_date" class="font-weight-bold">Sampai Tanggal</label>
                <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $data['end_date'] }}">
            </div>

            <!-- Submit Buttons -->
            <div class="col-md-3 form-group mb-2 d-flex">
                <button type="submit" class="btn btn-emerald mr-2 flex-grow-1">
                    <i class="fas fa-search mr-1"></i> Tampilkan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Laporan Header & Action Bar -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center bg-white rounded">
        <div>
            <span class="text-uppercase text-xs font-weight-bold text-muted">LAPORAN AKTIF</span>
            <h4 class="font-weight-bold text-dark mb-0">
                <i class="fas fa-calendar-alt text-success mr-2"></i> {{ $data['period_label'] }}
            </h4>
        </div>
        <div class="mt-2 mt-md-0">
            <!-- Export Excel Button -->
            <a href="{{ route('reports.profit-loss.export-excel', request()->query()) }}" class="btn btn-success mr-2 shadow-sm">
                <i class="fas fa-file-excel mr-1"></i> Export Excel (CSV)
            </a>
            <!-- Print / PDF Button -->
            <a href="{{ route('reports.profit-loss.print', request()->query()) }}" target="_blank" class="btn btn-outline-dark shadow-sm">
                <i class="fas fa-print mr-1"></i> Cetak / Simpan PDF
            </a>
        </div>
    </div>
</div>

<!-- Financial Summary Cards -->
<div class="row">
    <!-- Total Penjualan -->
    <div class="col-lg-3 col-6">
        <div class="card bg-light border-left-success border-top-0 border-right-0 border-bottom-0 shadow-sm p-3" style="border-left: 5px solid #059669 !important;">
            <p class="text-xs text-uppercase font-weight-bold text-muted mb-1">Total Penjualan (Omset)</p>
            <h4 class="font-weight-bold text-dark mb-1">Rp {{ number_format($data['summary']['total_sales'], 0, ',', '.') }}</h4>
            <span class="text-xs text-muted">{{ $data['summary']['sales_count'] }} Transaksi Penjualan</span>
        </div>
    </div>

    <!-- HPP -->
    <div class="col-lg-3 col-6">
        <div class="card bg-light border-left-secondary border-top-0 border-right-0 border-bottom-0 shadow-sm p-3" style="border-left: 5px solid #64748b !important;">
            <p class="text-xs text-uppercase font-weight-bold text-muted mb-1">Total HPP (Modal Obat)</p>
            <h4 class="font-weight-bold text-secondary mb-1">Rp {{ number_format($data['summary']['total_hpp'], 0, ',', '.') }}</h4>
            <span class="text-xs text-muted">Cost of Goods Sold (COGS)</span>
        </div>
    </div>

    <!-- Laba Kotor -->
    <div class="col-lg-3 col-6">
        <div class="card bg-light border-left-info border-top-0 border-right-0 border-bottom-0 shadow-sm p-3" style="border-left: 5px solid #0ea5e9 !important;">
            <p class="text-xs text-uppercase font-weight-bold text-muted mb-1">Laba Kotor (Gross Profit)</p>
            <h4 class="font-weight-bold text-info mb-1">Rp {{ number_format($data['summary']['gross_profit'], 0, ',', '.') }}</h4>
            <span class="text-xs text-info font-weight-bold">Margin Kotor: {{ $data['summary']['gross_profit_margin'] }}%</span>
        </div>
    </div>

    <!-- Laba Bersih -->
    <div class="col-lg-3 col-6">
        <div class="card bg-light border-left-emerald border-top-0 border-right-0 border-bottom-0 shadow-sm p-3" style="border-left: 5px solid {{ $data['summary']['net_profit'] >= 0 ? '#10b981' : '#ef4444' }} !important;">
            <p class="text-xs text-uppercase font-weight-bold text-muted mb-1">Laba Bersih (Net Profit)</p>
            <h4 class="font-weight-bold {{ $data['summary']['net_profit'] >= 0 ? 'text-success' : 'text-danger' }} mb-1">
                Rp {{ number_format($data['summary']['net_profit'], 0, ',', '.') }}
            </h4>
            <span class="text-xs font-weight-bold {{ $data['summary']['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                Net Profit Margin: {{ $data['summary']['net_profit_margin'] }}%
            </span>
        </div>
    </div>
</div>

<!-- Income Statement Formal Table -->
<div class="card card-outline card-success shadow-sm mb-4">
    <div class="card-header bg-white">
        <h3 class="card-title font-weight-bold text-dark">
            <i class="fas fa-list-ol text-success mr-1"></i> Rincian Neraca Laba Rugi Komprehensif
        </h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-bordered mb-0">
            <thead class="bg-light">
                <tr>
                    <th style="width: 60%;">KOMPONEN ARUS KEUANGAN</th>
                    <th style="width: 25%;" class="text-right">JUMLAH (RP)</th>
                    <th style="width: 15%;" class="text-center">PERSENTASE</th>
                </tr>
            </thead>
            <tbody>
                <!-- 1. PENDAPATAN -->
                <tr class="bg-light font-weight-bold">
                    <td colspan="3"><i class="fas fa-coins text-warning mr-1"></i> 1. PENDAPATAN OPERASIONAL (PENJUALAN)</td>
                </tr>
                <tr>
                    <td class="pl-4">Total Penjualan Kotor (Gross Sales)</td>
                    <td class="text-right">Rp {{ number_format($data['summary']['total_sales'] + $data['summary']['total_sales_discount'], 2, ',', '.') }}</td>
                    <td class="text-center">-</td>
                </tr>
                @if($data['summary']['total_sales_discount'] > 0)
                    <tr>
                        <td class="pl-4 text-danger">Potongan / Diskon Penjualan</td>
                        <td class="text-right text-danger">- Rp {{ number_format($data['summary']['total_sales_discount'], 2, ',', '.') }}</td>
                        <td class="text-center">-</td>
                    </tr>
                @endif
                <tr class="font-weight-bold" style="background-color: #f8fafc;">
                    <td class="pl-4">TOTAL PENJUALAN BERSIH (NET REVENUE)</td>
                    <td class="text-right text-dark">Rp {{ number_format($data['summary']['total_sales'], 2, ',', '.') }}</td>
                    <td class="text-center">100.00%</td>
                </tr>

                <!-- 2. HPP -->
                <tr class="bg-light font-weight-bold">
                    <td colspan="3"><i class="fas fa-box-open text-secondary mr-1"></i> 2. HARGA POKOK PENJUALAN (HPP / COGS)</td>
                </tr>
                <tr>
                    <td class="pl-4">Harga Pokok Pembelian Obat Terjual</td>
                    <td class="text-right text-secondary">- Rp {{ number_format($data['summary']['total_hpp'], 2, ',', '.') }}</td>
                    <td class="text-center text-muted">
                        {{ $data['summary']['total_sales'] > 0 ? number_format(($data['summary']['total_hpp'] / $data['summary']['total_sales']) * 100, 2) : 0 }}%
                    </td>
                </tr>
                <tr class="font-weight-bold table-info">
                    <td><i class="fas fa-arrow-right mr-1"></i> LABA KOTOR (GROSS PROFIT)</td>
                    <td class="text-right font-weight-bold" style="font-size: 1.1rem;">Rp {{ number_format($data['summary']['gross_profit'], 2, ',', '.') }}</td>
                    <td class="text-center font-weight-bold">{{ number_format($data['summary']['gross_profit_margin'], 2) }}%</td>
                </tr>

                <!-- 3. BIAYA OPERASIONAL & TETAP -->
                <tr class="bg-light font-weight-bold">
                    <td colspan="3"><i class="fas fa-receipt text-danger mr-1"></i> 3. BIAYA OPERASIONAL & BIAYA TETAP</td>
                </tr>
                @forelse($data['expenses_grouped'] as $expenseGroup)
                    <tr>
                        <td class="pl-4">
                            - {{ $expenseGroup->category }} 
                            <span class="badge {{ $expenseGroup->type === 'fixed' ? 'badge-light border' : 'badge-soft-info' }} ml-1">
                                {{ $expenseGroup->type === 'fixed' ? 'Biaya Tetap' : 'Biaya Operasional/Variabel' }}
                            </span>
                        </td>
                        <td class="text-right text-danger">- Rp {{ number_format($expenseGroup->total, 2, ',', '.') }}</td>
                        <td class="text-center text-muted">
                            {{ $data['summary']['total_sales'] > 0 ? number_format(($expenseGroup->total / $data['summary']['total_sales']) * 100, 2) : 0 }}%
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="pl-4 text-muted" colspan="3"><i>Belum ada catatan biaya operasional di periode ini.</i></td>
                    </tr>
                @endforelse

                <tr>
                    <td class="pl-4 font-weight-bold">Total Biaya Tetap (Fixed Cost)</td>
                    <td class="text-right text-danger font-weight-bold">- Rp {{ number_format($data['summary']['fixed_expenses'], 2, ',', '.') }}</td>
                    <td class="text-center">-</td>
                </tr>
                <tr>
                    <td class="pl-4 font-weight-bold">Total Biaya Operasional / Variabel</td>
                    <td class="text-right text-danger font-weight-bold">- Rp {{ number_format($data['summary']['operational_expenses'], 2, ',', '.') }}</td>
                    <td class="text-center">-</td>
                </tr>
                <tr class="font-weight-bold" style="background-color: #fee2e2;">
                    <td class="pl-4 text-danger">TOTAL BIAYA PENGELUARAN</td>
                    <td class="text-right text-danger">- Rp {{ number_format($data['summary']['total_expenses'], 2, ',', '.') }}</td>
                    <td class="text-center text-danger">
                        {{ $data['summary']['total_sales'] > 0 ? number_format(($data['summary']['total_expenses'] / $data['summary']['total_sales']) * 100, 2) : 0 }}%
                    </td>
                </tr>

                <!-- 4. LABA BERSIH -->
                <tr class="{{ $data['summary']['net_profit'] >= 0 ? 'table-success' : 'table-danger' }} font-weight-bold" style="font-size: 1.15rem;">
                    <td><i class="fas fa-award mr-1"></i> LABA BERSIH (NET PROFIT)</td>
                    <td class="text-right {{ $data['summary']['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                        Rp {{ number_format($data['summary']['net_profit'], 2, ',', '.') }}
                    </td>
                    <td class="text-center">{{ number_format($data['summary']['net_profit_margin'], 2) }}%</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleFilterInputs() {
        const type = $('#filter_type').val();
        if (type === 'custom') {
            $('#end_date_group').show();
            $('#start_date_label').text('Dari Tanggal');
        } else {
            $('#end_date_group').hide();
            $('#start_date_label').text(type === 'daily' ? 'Tanggal' : (type === 'yearly' ? 'Tahun' : 'Bulan'));
        }
    }
</script>
@endpush
