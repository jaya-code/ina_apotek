@extends('layouts.app')

@section('title', 'Mutasi & Kartu Stok')
@section('page_header', 'Riwayat Mutasi & Pergerakan Stok')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Katalog Obat</a></li>
    <li class="breadcrumb-item active">Mutasi Stok</li>
@endsection

@section('content')
    <!-- KPI Summary Cards -->
    <div class="row">
        <!-- Total Masuk -->
        <div class="col-md-3 col-sm-6 col-12">
            <div class="info-box shadow-sm border">
                <span class="info-box-icon bg-success elevation-1"><i class="fas fa-arrow-circle-down"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text text-muted font-weight-bold">Total Barang Masuk</span>
                    <span class="info-box-number text-success" style="font-size: 1.35rem;">
                        +{{ number_format($totalIn) }} <small class="text-muted">Unit Dasar</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- Total Keluar -->
        <div class="col-md-3 col-sm-6 col-12">
            <div class="info-box shadow-sm border">
                <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-arrow-circle-up"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text text-muted font-weight-bold">Total Barang Keluar</span>
                    <span class="info-box-number text-danger" style="font-size: 1.35rem;">
                        -{{ number_format($totalOut) }} <small class="text-muted">Unit Dasar</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- Net Perubahan Stok -->
        <div class="col-md-3 col-sm-6 col-12">
            <div class="info-box shadow-sm border">
                <span class="info-box-icon {{ $netChange >= 0 ? 'bg-primary' : 'bg-warning text-white' }} elevation-1">
                    <i class="fas fa-balance-scale"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text text-muted font-weight-bold">Net Perubahan Stok</span>
                    <span class="info-box-number {{ $netChange >= 0 ? 'text-primary' : 'text-warning' }}" style="font-size: 1.35rem;">
                        {{ ($netChange >= 0 ? '+' : '') . number_format($netChange) }} <small class="text-muted">Unit Dasar</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- Total Entri Transaksi -->
        <div class="col-md-3 col-sm-6 col-12">
            <div class="info-box shadow-sm border">
                <span class="info-box-icon bg-teal elevation-1"><i class="fas fa-history"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text text-muted font-weight-bold">Total Transaksi Mutasi</span>
                    <span class="info-box-number text-dark" style="font-size: 1.35rem;">
                        {{ number_format($totalTransactions) }} <small class="text-muted">Entri</small>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-exchange-alt text-primary mr-1"></i> Buku Mutasi Stok Apotek
                    </h3>
                    @if($selectedProduct)
                        <span class="badge badge-info ml-2 px-2 py-1" style="font-size: 0.85rem;">
                            <i class="fas fa-pills mr-1"></i> {{ $selectedProduct->name }} ({{ $selectedProduct->code }})
                        </span>
                    @endif
                </div>

                <div class="card-tools d-flex align-items-center">
                    <a href="{{ route('stock-movements.print', request()->query()) }}" target="_blank"
                        class="btn btn-sm btn-outline-secondary mr-2">
                        <i class="fas fa-print mr-1"></i> Cetak Laporan
                    </a>
                    <a href="{{ route('stock-movements.export', request()->query()) }}"
                        class="btn btn-sm btn-success font-weight-bold">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel (CSV)
                    </a>
                </div>
            </div>
        </div>

        <!-- Filter Form -->
        <div class="card-body border-bottom bg-light py-3">
            <form action="{{ route('stock-movements.index') }}" method="GET" class="form-row align-items-end">
                <!-- Periode Tanggal -->
                <div class="form-group col-md-2 col-sm-6 mb-2">
                    <label class="text-xs font-weight-bold text-muted mb-1">DARI TANGGAL</label>
                    <input type="date" name="start_date" class="form-control form-control-sm"
                        value="{{ $startDate }}">
                </div>
                <div class="form-group col-md-2 col-sm-6 mb-2">
                    <label class="text-xs font-weight-bold text-muted mb-1">SAMPAI TANGGAL</label>
                    <input type="date" name="end_date" class="form-control form-control-sm"
                        value="{{ $endDate }}">
                </div>

                <!-- Filter Produk -->
                <div class="form-group col-md-3 col-sm-6 mb-2">
                    <label class="text-xs font-weight-bold text-muted mb-1">FILTER OBAT / PRODUK</label>
                    <select name="product_id" class="form-control form-control-sm select2">
                        <option value="">-- Semua Obat --</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" {{ $productId == $p->id ? 'selected' : '' }}>
                                {{ $p->name }} ({{ $p->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Tipe Mutasi -->
                <div class="form-group col-md-2 col-sm-6 mb-2">
                    <label class="text-xs font-weight-bold text-muted mb-1">ARAH MUTASI</label>
                    <select name="type" class="form-control form-control-sm">
                        <option value="">Semua (Masuk & Keluar)</option>
                        <option value="in" {{ $type === 'in' ? 'selected' : '' }}>Barang Masuk</option>
                        <option value="out" {{ $type === 'out' ? 'selected' : '' }}>Barang Keluar</option>
                    </select>
                </div>

                <!-- Sumber Referensi -->
                <div class="form-group col-md-3 col-sm-6 mb-2">
                    <label class="text-xs font-weight-bold text-muted mb-1">SUMBER TRANSAKSI</label>
                    <select name="reference_type" class="form-control form-control-sm">
                        <option value="">Semua Sumber Transaksi</option>
                        <option value="purchase" {{ $referenceType === 'purchase' ? 'selected' : '' }}>Faktur Pembelian PBF</option>
                        <option value="sale" {{ $referenceType === 'sale' ? 'selected' : '' }}>Penjualan Kasir (POS)</option>
                        <option value="stock_opname" {{ $referenceType === 'stock_opname' ? 'selected' : '' }}>Penyesuaian Stok Opname</option>
                        <option value="manual_adjustment" {{ $referenceType === 'manual_adjustment' ? 'selected' : '' }}>Penyesuaian Manual</option>
                    </select>
                </div>

                <!-- Search Keyword & Buttons -->
                <div class="form-group col-md-9 col-sm-12 mb-0">
                    <div class="input-group input-group-sm">
                        <input type="text" name="q" class="form-control"
                            placeholder="Cari nomor referensi (Faktur/Nota/Opname), nomor batch, atau keterangan..."
                            value="{{ $search }}">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary font-weight-bold px-3">
                                <i class="fas fa-filter mr-1"></i> Terapkan Filter
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-group col-md-3 col-sm-12 mb-0 text-right">
                    <a href="{{ route('stock-movements.index') }}" class="btn btn-sm btn-outline-secondary btn-block">
                        <i class="fas fa-redo-alt mr-1"></i> Reset Filter
                    </a>
                </div>
            </form>
        </div>

        <!-- Movements Table -->
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-striped mb-0 text-sm">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 130px;">Waktu & Tanggal</th>
                        <th>Obat / Produk</th>
                        <th style="width: 90px;" class="text-center">Tipe</th>
                        <th>No. Referensi / Bukti</th>
                        <th class="text-right">Kuantitas Transaksi</th>
                        <th class="text-right">Kuantitas Dasar</th>
                        <th class="text-center" style="width: 140px;">Saldo Stok</th>
                        <th>Batch & Expired</th>
                        <th>Petugas</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movements as $m)
                        <tr>
                            <!-- Waktu & Tanggal -->
                            <td class="text-muted">
                                <div class="font-weight-bold text-dark">{{ $m->date ? $m->date->format('d/m/Y') : '-' }}</div>
                                <div class="text-xs">{{ $m->date ? $m->date->format('H:i:s') : '' }}</div>
                            </td>

                            <!-- Obat / Produk -->
                            <td>
                                @if($m->product)
                                    <a href="{{ route('products.show', $m->product_id) }}" class="font-weight-bold text-dark d-block">
                                        {{ $m->product->name }}
                                    </a>
                                    <span class="badge badge-light border text-xs text-muted">
                                        <code>{{ $m->product->code }}</code>
                                    </span>
                                @else
                                    <span class="text-muted">Produk Telah Dihapus</span>
                                @endif
                            </td>

                            <!-- Tipe Mutasi -->
                            <td class="text-center">
                                @if($m->type === 'in')
                                    <span class="badge badge-success px-2 py-1 font-weight-bold">
                                        <i class="fas fa-arrow-down mr-1"></i> Masuk
                                    </span>
                                @else
                                    <span class="badge badge-danger px-2 py-1 font-weight-bold">
                                        <i class="fas fa-arrow-up mr-1"></i> Keluar
                                    </span>
                                @endif
                            </td>

                            <!-- Referensi Transaksi -->
                            <td>
                                <div class="font-weight-bold">
                                    @if($m->reference_url)
                                        <a href="{{ $m->reference_url }}" class="text-primary">
                                            {{ $m->reference_number ?: '-' }}
                                        </a>
                                    @else
                                        <span class="text-dark">{{ $m->reference_number ?: '-' }}</span>
                                    @endif
                                </div>
                                <span class="badge badge-soft-secondary text-xs">
                                    {{ $m->reference_type_label }}
                                </span>
                            </td>

                            <!-- Kuantitas Transaksi & Satuan -->
                            <td class="text-right">
                                <span class="font-weight-bold text-dark">{{ $m->qty }}</span>
                                <span class="text-muted text-xs">{{ $m->unit?->short_name ?? ($m->unit?->name ?? 'Pcs') }}</span>
                                @if($m->conversion_factor > 1)
                                    <div class="text-xs text-muted">(@ {{ $m->conversion_factor }} {{ $m->product?->unit?->short_name ?? 'pcs' }})</div>
                                @endif
                            </td>

                            <!-- Kuantitas Satuan Dasar -->
                            <td class="text-right">
                                <span class="font-weight-bold {{ $m->type === 'in' ? 'text-success' : 'text-danger' }}" style="font-size: 0.95rem;">
                                    {{ $m->type === 'in' ? '+' : '-' }}{{ $m->base_qty }}
                                </span>
                                <span class="text-xs text-muted">{{ $m->product?->unit?->short_name ?? 'pcs' }}</span>
                            </td>

                            <!-- Saldo Stok (Sebelum -> Sesudah) -->
                            <td class="text-center">
                                @if($m->stock_before !== null && $m->stock_after !== null)
                                    <span class="text-muted">{{ $m->stock_before }}</span>
                                    <i class="fas fa-arrow-right text-xs text-muted mx-1"></i>
                                    <span class="font-weight-bold {{ $m->stock_after < 0 ? 'text-danger' : 'text-dark' }}">
                                        {{ $m->stock_after }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            <!-- Batch & Expired -->
                            <td>
                                @if($m->productBatch)
                                    <div class="font-mono font-weight-bold text-xs"><code>{{ $m->productBatch->batch_no }}</code></div>
                                    @if($m->productBatch->expired_date)
                                        <div class="text-xs text-muted">
                                            Exp: {{ $m->productBatch->expired_date->format('d/m/Y') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted text-xs">-</span>
                                @endif
                            </td>

                            <!-- Petugas / Kasir -->
                            <td class="text-muted text-xs">
                                <i class="fas fa-user-circle mr-1"></i>
                                {{ $m->user?->name ?? 'Sistem' }}
                            </td>

                            <!-- Catatan -->
                            <td class="text-xs text-muted" style="max-width: 200px;">
                                {{ $m->notes ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="fas fa-box-open fa-3x mb-3 text-muted" style="opacity: 0.4;"></i>
                                <p class="mb-1 font-weight-bold">Tidak ada data mutasi stok yang ditemukan.</p>
                                <p class="text-xs">Coba sesuaikan rentang tanggal atau kriteria filter di atas.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>


        @if($movements->hasPages())
            <div class="card-footer clearfix bg-white">
                {{ $movements->links('pagination::bootstrap-4') }}
            </div>
        @endif
    </div>
@endsection
