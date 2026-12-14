@extends('layouts.app')

@section('title', 'Detail Obat: ' . $product->name)
@section('page_header', 'Detail Obat & Kartu Stok Batch')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Master Obat</a></li>
    <li class="breadcrumb-item active">Detail</li>
@endsection

@section('content')
    <div class="row">
        <!-- Profil Obat Card -->
        <div class="col-lg-4">
            <div class="card card-outline card-primary">
                <div class="card-body box-profile">
                    <div class="text-center mb-3">
                        <span class="btn btn-primary btn-circle p-3 rounded-circle">
                            <i class="fas fa-pills fa-3x"></i>
                        </span>
                    </div>

                    <h3 class="profile-username text-center font-weight-bold">{{ $product->name }}</h3>
                    <p class="text-muted text-center mb-3"><code>{{ $product->code }}</code> @if($product->barcode) |
                    {{ $product->barcode }} @endif</p>

                    <ul class="list-group list-group-unbordered mb-3">
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Kategori:</b> <span>{{ $product->category?->name ?? 'Umum' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Satuan:</b> <span>{{ $product->unit?->name ?? 'Pcs' }}
                                ({{ $product->unit?->short_name ?? 'pcs' }})</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Total Stok Aktif:</b>
                            <span
                                class="badge {{ $product->current_stock <= $product->min_stock ? 'badge-danger' : 'badge-success' }} font-weight-bold p-2"
                                style="font-size: 0.95rem;">
                                {{ $product->current_stock }} {{ $product->unit?->short_name }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Minimum Stok:</b> <span>{{ $product->min_stock }} {{ $product->unit?->short_name }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>HPP Terakhir:</b> <span class="font-weight-bold">Rp
                                {{ number_format($product->last_hpp, 0, ',', '.') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Margin Efektif:</b> <span
                                class="badge badge-soft-success font-weight-bold p-1">{{ number_format($product->effective_margin, 1) }}%</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <b>Tipe Produk:</b>
                            @if($product->is_consignment)
                                <span class="badge badge-info"><i class="fas fa-handshake mr-1"></i> Konsinyasi</span>
                            @else
                                <span class="badge badge-secondary">Reguler</span>
                            @endif
                        </li>
                        @if($product->is_consignment && $product->consignorPbf)
                            <li class="list-group-item d-flex justify-content-between">
                                <b>PBF Penitip:</b>
                                <span class="font-weight-bold text-primary"><i class="fas fa-building mr-1"></i>
                                    {{ $product->consignorPbf->name }}</span>
                            </li>
                        @endif
                        <li class="list-group-item d-flex justify-content-between bg-light">
                            <b class="text-success">Harga Reguler:</b> <span class="font-weight-bold text-success"
                                style="font-size: 1.05rem;">Rp
                                {{ number_format($product->selling_price, 0, ',', '.') }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between bg-light">
                            <b class="text-primary"><i class="fas fa-globe mr-1"></i> Harga Bule:</b>
                            <span class="font-weight-bold text-primary" style="font-size: 1.05rem;">
                                Rp {{ number_format($product->effective_foreigner_price, 0, ',', '.') }}
                                @if($product->foreigner_price)
                                    <span class="badge badge-info ml-1" style="font-size: 0.7rem;">Manual</span>
                                @else
                                    <span class="badge badge-secondary ml-1" style="font-size: 0.7rem;">Auto</span>
                                @endif
                            </span>
                        </li>
                    </ul>

                    <a href="{{ route('products.edit', $product->id) }}" class="btn btn-primary btn-block mb-2">
                        <i class="fas fa-edit mr-1"></i> Edit Data Obat
                    </a>
                    <a href="{{ route('products.index') }}" class="btn btn-secondary btn-block">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar
                    </a>
                </div>
            </div>
        </div>

        <!-- Batch Inventory Table & History -->
        <div class="col-lg-8">
            <!-- Konversi Kemasan Bertingkat -->
            @if(count($product->available_units) > 1)
                <div class="card card-outline card-teal mb-3">
                    <div class="card-header py-2">
                        <h3 class="card-title font-weight-bold text-teal mb-0" style="font-size: 1rem;">
                            <i class="fas fa-layer-group text-teal mr-1"></i> Satuan Kemasan & Konversi Bertingkat
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Satuan Kemasan</th>
                                    <th>Barcode Kemasan</th>
                                    <th>Isi / Rasio Konversi</th>
                                    <th>Harga Reguler</th>
                                    <th class="text-primary"><i class="fas fa-globe mr-1"></i> Harga Bule</th>
                                    <th>Setara Stok Fisik</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($product->available_units as $au)
                                    <tr>
                                        <td>
                                            <span class="font-weight-bold text-dark">{{ $au['name'] }}</span>
                                            @if($au['is_base'])
                                                <span class="badge badge-success ml-1 text-xs">Satuan Terkecil</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(!empty($au['barcode']))
                                                <span class="badge badge-light border font-mono text-dark"><i class="fas fa-barcode mr-1 text-muted"></i>{{ $au['barcode'] }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($au['is_base'])
                                                1 {{ $product->unit?->short_name ?? $product->unit?->name }}
                                            @else
                                                <b>{{ $au['conversion_factor'] }}</b> {{ $product->unit?->short_name ?? $product->unit?->name }}
                                            @endif
                                        </td>
                                        <td class="font-weight-bold text-success">
                                            Rp {{ number_format($au['selling_price'], 0, ',', '.') }}
                                        </td>
                                        <td class="font-weight-bold text-primary">
                                            Rp {{ number_format($au['foreigner_price'], 0, ',', '.') }}
                                        </td>
                                        <td>
                                            <span class="badge badge-light border font-weight-bold">
                                                {{ floor($product->current_stock / $au['conversion_factor']) }} {{ $au['short_name'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-light py-1 text-xs text-muted">
                        <i class="fas fa-boxes mr-1"></i> Total Stok Database: <b>{{ $product->formatted_stock_breakdown }}</b>
                    </div>
                </div>
            @endif

            <!-- Daftar Batch Aktif -->
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-layer-group text-success mr-1"></i> Pelacakan Stok per Batch (FEFO - First Expired
                        First Out)
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>No. Batch</th>
                                <th>Tanggal Expired</th>
                                <th>Sisa Stok</th>
                                <th>HPP Batch</th>
                                <th>Harga Jual Batch</th>
                                <th>Status Expired</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($product->batches as $batch)
                                <tr>
                                    <td><code>{{ $batch->batch_no }}</code></td>
                                    <td>{{ $batch->expired_date->format('d M Y') }}</td>
                                    <td>
                                        <span class="font-weight-bold {{ $batch->stock > 0 ? 'text-dark' : 'text-muted' }}">
                                            {{ $batch->stock }} {{ $product->unit?->short_name }}
                                        </span>
                                    </td>
                                    <td>Rp {{ number_format($batch->hpp, 0, ',', '.') }}</td>
                                    <td class="font-weight-bold text-success">Rp
                                        {{ number_format($batch->selling_price, 0, ',', '.') }}</td>
                                    <td>
                                        @if($batch->is_expired)
                                            <span class="badge badge-danger">Kadaluarsa</span>
                                        @elseif($batch->is_expiring_soon)
                                            <span class="badge badge-warning">Segera Exp (&le; 90 Hari)</span>
                                        @else
                                            <span class="badge badge-success">Aman</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Belum ada data batch untuk obat ini.
                                        Input melalui Faktur Pembelian PBF.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kartu Stok & Riwayat Mutasi Obat Ini -->
            <div class="card card-outline card-primary mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-exchange-alt text-primary mr-1"></i> Kartu Stok Obat (Mutasi Keluar & Masuk)
                    </h3>
                    <div class="card-tools">
                        <a href="{{ route('stock-movements.index', ['product_id' => $product->id]) }}"
                            class="btn btn-xs btn-outline-primary font-weight-bold px-2 py-1">
                            <i class="fas fa-external-link-alt mr-1"></i> Laporan Lengkap & Ekspor
                        </a>
                    </div>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped mb-0 text-sm">
                        <thead class="bg-light">
                            <tr>
                                <th>Tanggal</th>
                                <th class="text-center">Tipe</th>
                                <th>No. Referensi</th>
                                <th class="text-right">Qty Trax</th>
                                <th class="text-right">Qty Terkecil</th>
                                <th class="text-center">Saldo Stok</th>
                                <th>Batch</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($product->stockMovements as $sm)
                                <tr>
                                    <td class="text-muted text-xs">
                                        <div class="font-weight-bold text-dark">{{ $sm->date ? $sm->date->format('d/m/Y') : '-' }}</div>
                                        <div>{{ $sm->date ? $sm->date->format('H:i') : '' }}</div>
                                    </td>
                                    <td class="text-center">
                                        @if($sm->type === 'in')
                                            <span class="badge badge-success px-2 py-1 text-xs font-weight-bold">
                                                <i class="fas fa-arrow-down mr-1"></i> Masuk
                                            </span>
                                        @else
                                            <span class="badge badge-danger px-2 py-1 text-xs font-weight-bold">
                                                <i class="fas fa-arrow-up mr-1"></i> Keluar
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sm->reference_url)
                                            <a href="{{ $sm->reference_url }}" class="font-weight-bold text-primary">
                                                {{ $sm->reference_number ?: '-' }}
                                            </a>
                                        @else
                                            <span class="font-weight-bold text-dark">{{ $sm->reference_number ?: '-' }}</span>
                                        @endif
                                        <div class="text-xs text-muted">{{ $sm->reference_type_label }}</div>
                                    </td>
                                    <td class="text-right">
                                        <span class="font-weight-bold">{{ $sm->qty }}</span>
                                        <span class="text-muted text-xs">{{ $sm->unit?->short_name ?? ($sm->unit?->name ?? $product->unit?->short_name) }}</span>
                                        @if($sm->conversion_factor > 1)
                                            <div class="text-xs text-muted">(@ {{ $sm->conversion_factor }} {{ $product->unit?->short_name }})</div>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold {{ $sm->type === 'in' ? 'text-success' : 'text-danger' }}">
                                        {{ $sm->type === 'in' ? '+' : '-' }}{{ $sm->base_qty }} {{ $product->unit?->short_name }}
                                    </td>
                                    <td class="text-center">
                                        @if($sm->stock_before !== null && $sm->stock_after !== null)
                                            <span class="text-muted">{{ $sm->stock_before }}</span>
                                            <i class="fas fa-arrow-right text-xs text-muted mx-1"></i>
                                            <span class="font-weight-bold {{ $sm->stock_after < 0 ? 'text-danger' : 'text-dark' }}">
                                                {{ $sm->stock_after }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($sm->productBatch)
                                            <code>{{ $sm->productBatch->batch_no }}</code>
                                        @else
                                            <span class="text-muted text-xs">-</span>
                                        @endif
                                    </td>
                                    <td class="text-xs text-muted" style="max-width: 180px;">
                                        {{ $sm->notes ?: '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        Belum ada data riwayat pergerakan stok untuk obat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Riwayat Pembelian Faktur PBF untuk Obat Ini -->
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-history text-info mr-1"></i> Riwayat Pembelian Faktur PBF
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped table-valign-middle">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th>Tanggal</th>
                                <th>PBF (Supplier)</th>
                                <th>Qty Masuk</th>
                                <th>Harga Beli</th>
                                <th>HPP</th>
                                <th>Margin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($product->purchaseItems as $pItem)
                                <tr>
                                    <td>
                                        <a href="{{ route('purchases.show', $pItem->purchase_id) }}"
                                            class="font-weight-bold text-dark">
                                            {{ $pItem->purchase?->invoice_number }}
                                        </a>
                                    </td>
                                    <td>{{ $pItem->purchase?->invoice_date->format('d/m/Y') }}</td>
                                    <td>{{ $pItem->purchase?->pbf?->name }}</td>
                                    <td class="font-weight-bold">{{ $pItem->qty }} {{ $pItem->unit?->short_name }}</td>
                                    <td>Rp {{ number_format($pItem->purchase_price, 0, ',', '.') }}</td>
                                    <td class="font-weight-bold text-secondary">Rp {{ number_format($pItem->hpp, 0, ',', '.') }}
                                    </td>
                                    <td><span class="badge badge-soft-success">{{ $pItem->margin_percent }}%</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-3 text-muted">Belum ada riwayat faktur pembelian untuk
                                        obat ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection