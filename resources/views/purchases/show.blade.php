@extends('layouts.app')

@section('title', 'Faktur Pembelian: ' . $purchase->invoice_number)
@section('page_header', 'Detail Faktur Pembelian PBF')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}">Faktur Pembelian</a></li>
    <li class="breadcrumb-item active">{{ $purchase->invoice_number }}</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <!-- Status Notification Banner -->
            <div
                class="alert {{ $purchase->payment_status === 'paid' ? 'alert-success' : ($purchase->is_consignment ? 'alert-info' : 'alert-warning') }} d-flex justify-content-between align-items-center shadow-sm">
                <div>
                    <i
                        class="fas {{ $purchase->payment_status === 'paid' ? 'fa-check-circle' : ($purchase->is_consignment ? 'fa-boxes' : 'fa-clock') }} mr-2 fa-lg"></i>
                    @if($purchase->is_consignment)
                        <span class="badge badge-dark mr-1 font-weight-bold">KONSINYASI</span>
                    @endif
                    Status Pembayaran Faktur: <b>{{ $purchase->payment_status === 'paid' ? 'LUNAS' : 'BELUM LUNAS' }}</b>
                    | Jatuh Tempo: <b>{{ $purchase->due_date->format('d F Y') }}</b>
                    @if($purchase->is_consignment && $purchase->payment_status !== 'paid')
                        | Sisa Tagihan Wajib Bayar (Produk Laku): <b class="text-danger font-weight-bold"
                            style="font-size: 1.1rem;">Rp {{ number_format($purchase->unpaid_bill_amount, 0, ',', '.') }}</b>
                    @endif
                    @if($purchase->is_overdue)
                        <span class="badge badge-danger ml-2 font-weight-bold">LEWAT JATUH TEMPO</span>
                    @endif
                </div>

                <!-- Form Update Status -->
                <form action="{{ route('purchases.update-status', $purchase->id) }}" method="POST" class="form-inline mb-0">
                    @csrf
                    @method('PATCH')
                    <select name="payment_status" class="form-control form-control-sm mr-2 font-weight-bold">
                        <option value="unpaid" {{ $purchase->payment_status === 'unpaid' ? 'selected' : '' }}>Belum Lunas
                        </option>
                        <option value="paid" {{ $purchase->payment_status === 'paid' ? 'selected' : '' }}>Lunas</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-dark">Update Status</button>
                </form>
            </div>

            @if($purchase->is_consignment)
                <!-- Consignment Metrics Summary Cards -->
                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="card bg-light border shadow-sm mb-3">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-muted text-uppercase text-xs font-weight-bold d-block">Barang
                                            Masuk</span>
                                        <h4 class="font-weight-bold text-dark mb-0">
                                            {{ number_format($purchase->total_qty_received) }} <small
                                                style="font-size:0.75rem;">Pcs</small></h4>
                                        <small class="text-muted">Total Nilai: Rp
                                            {{ number_format($purchase->grand_total, 0, ',', '.') }}</small>
                                    </div>
                                    <div class="bg-primary text-white p-3 rounded-circle">
                                        <i class="fas fa-boxes fa-lg"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-light border-success shadow-sm mb-3">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-success text-uppercase text-xs font-weight-bold d-block">Barang Laku /
                                            Terjual</span>
                                        <h4 class="font-weight-bold text-success mb-0">
                                            {{ number_format($purchase->total_qty_sold) }} <small
                                                style="font-size:0.75rem;">Pcs</small></h4>
                                        <small class="text-success font-weight-bold">Nilai Laku: Rp
                                            {{ number_format($purchase->total_laku_hpp, 0, ',', '.') }}</small>
                                    </div>
                                    <div class="bg-success text-white p-3 rounded-circle">
                                        <i class="fas fa-shopping-cart fa-lg"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-light border shadow-sm mb-3">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-muted text-uppercase text-xs font-weight-bold d-block">Sisa Stok
                                            Consignment</span>
                                        <h4 class="font-weight-bold text-secondary mb-0">
                                            {{ number_format($purchase->total_qty_remaining) }} <small
                                                style="font-size:0.75rem;">Pcs</small></h4>
                                        <small class="text-muted">Nilai Stok: Rp
                                            {{ number_format($purchase->total_sisa_hpp, 0, ',', '.') }}</small>
                                    </div>
                                    <div class="bg-secondary text-white p-3 rounded-circle">
                                        <i class="fas fa-warehouse fa-lg"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning border-warning shadow-sm mb-3">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-dark text-uppercase text-xs font-weight-bold d-block">Tagihan Belum
                                            Lunas</span>
                                        <h4 class="font-weight-bold text-danger mb-0" style="font-size: 1.3rem;">Rp
                                            {{ number_format($purchase->unpaid_bill_amount, 0, ',', '.') }}</h4>
                                        <small class="text-dark font-weight-bold">Sesuai Total Yang Laku</small>
                                    </div>
                                    <div class="bg-danger text-white p-3 rounded-circle">
                                        <i class="fas fa-file-invoice-dollar fa-lg"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Invoice Printable Card -->
            <div class="invoice p-4 mb-3 bg-white shadow-sm rounded">
                <!-- Invoice Header -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h4 class="font-weight-bold text-dark">
                            <i class="fas fa-file-invoice text-success mr-2"></i>
                            {{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}
                            @if($purchase->is_consignment)
                                <span class="badge badge-info ml-2" style="font-size: 0.9rem;">Faktur Konsinyasi PBF</span>
                            @else
                                <span class="badge badge-secondary ml-2" style="font-size: 0.9rem;">Faktur Reguler PBF</span>
                            @endif
                            <small class="float-right text-muted" style="font-size: 0.9rem;">
                                Tanggal Masuk: {{ $purchase->created_at->format('d/m/Y H:i') }}
                            </small>
                        </h4>
                    </div>
                </div>

                <!-- Invoice Info Details -->
                <div class="row invoice-info mb-4">
                    <div class="col-sm-4 invoice-col">
                        <span class="text-uppercase text-xs font-weight-bold text-muted">DARI DISTRIBUTOR PBF:</span>
                        <address class="mt-1">
                            <strong class="text-dark font-weight-bold"
                                style="font-size: 1.1rem;">{{ $purchase->pbf?->name }}</strong><br>
                            Kode PBF: <code>{{ $purchase->pbf?->code }}</code><br>
                            Alamat: {{ $purchase->pbf?->address ?? '-' }}<br>
                            Telepon / Kontak: {{ $purchase->pbf?->phone ?? '-' }}<br>
                            PIC: {{ $purchase->pbf?->pic ?? '-' }} | NPWP: {{ $purchase->pbf?->npwp ?? '-' }}
                        </address>
                    </div>

                    <div class="col-sm-4 invoice-col">
                        <span class="text-uppercase text-xs font-weight-bold text-muted">PENERIMA / APOTEK:</span>
                        <address class="mt-1">
                            <strong
                                class="text-dark">{{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}</strong><br>
                            {{ \App\Models\Setting::get('pharmacy_address', 'Jl. Sudirman No. 123') }}<br>
                            Telepon: {{ \App\Models\Setting::get('pharmacy_phone', '0812-3456-7890') }}<br>
                            SIA: {{ \App\Models\Setting::get('sia_number', '-') }}<br>
                            Apoteker: {{ \App\Models\Setting::get('pharmacist_name', '-') }}
                        </address>
                    </div>

                    <div class="col-sm-4 invoice-col bg-light p-3 rounded">
                        <b>No. Faktur PBF:</b> <span
                            class="font-weight-bold text-primary">{{ $purchase->invoice_number }}</span><br>
                        <b>Jenis Transaksi:</b>
                        @if($purchase->is_consignment)
                            <span class="badge badge-info font-weight-bold">KONSINYASI (Sistem Laku Bayar)</span>
                        @else
                            <span class="badge badge-secondary">REGULER</span>
                        @endif<br>
                        <b>Tanggal Faktur:</b> {{ $purchase->invoice_date->format('d F Y') }}<br>
                        <b>Jatuh Tempo:</b> <span
                            class="{{ $purchase->is_overdue ? 'text-danger font-weight-bold' : '' }}">{{ $purchase->due_date->format('d F Y') }}</span><br>
                        <b>Termin Pembayaran:</b> {{ $purchase->pbf?->termin_label }}<br>
                        <b>Status Pembayaran:</b>
                        <span
                            class="badge {{ $purchase->payment_status === 'paid' ? 'badge-success' : 'badge-danger' }} font-weight-bold">
                            {{ strtoupper($purchase->payment_status) }}
                        </span>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="row">
                    <div class="col-12 table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr class="bg-dark text-white">
                                    <th style="width: 40px;">No</th>
                                    <th>Nama Obat / Produk</th>
                                    <th>No. Batch</th>
                                    <th>Exp Date</th>
                                    <th class="text-center">Qty Masuk</th>
                                    @if($purchase->is_consignment)
                                        <th class="text-center bg-success">Qty Laku</th>
                                        <th class="text-center bg-secondary">Sisa Stok</th>
                                    @endif
                                    <th class="text-right">Harga Beli</th>
                                    <th class="text-center">Diskon</th>
                                    <th class="text-right bg-secondary">HPP Satuan</th>
                                    <th class="text-center bg-success">Margin</th>
                                    <th class="text-right bg-success">Harga Jual</th>
                                    <th class="text-right">Subtotal Incoming</th>
                                    @if($purchase->is_consignment)
                                        <th class="text-right bg-warning text-dark">Tagihan Laku</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($purchase->items as $index => $item)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            <span class="font-weight-bold text-dark">{{ $item->product?->name }}</span>
                                            <small class="d-block text-muted">{{ $item->product?->code }} | Satuan:
                                                {{ $item->unit?->name ?? 'Pcs' }}</small>
                                        </td>
                                        <td><code>{{ $item->batch_no }}</code></td>
                                        <td>{{ $item->expired_date->format('d/m/Y') }}</td>
                                        <td class="text-center font-weight-bold">
                                            {{ $item->qty }} {{ $item->unit?->short_name ?? $item->unit?->name ?? 'Unit' }}
                                            @if($item->conversion_factor > 1)
                                                <small class="d-block text-teal font-weight-normal">
                                                    (= {{ number_format($item->effective_base_qty) }} {{ $item->product?->unit?->short_name ?? $item->product?->unit?->name }})
                                                </small>
                                            @endif
                                        </td>
                                        @if($purchase->is_consignment)
                                            <td class="text-center font-weight-bold text-success bg-light">
                                                <span class="badge badge-success px-2 py-1"
                                                    style="font-size: 0.85rem;">{{ $item->qty_sold }} {{ $item->unit?->short_name ?? '' }}</span>
                                                @if($item->conversion_factor > 1)
                                                    <small class="d-block text-success font-weight-normal">({{ $item->base_qty_sold }} {{ $item->product?->unit?->short_name }})</small>
                                                @endif
                                            </td>
                                            <td class="text-center font-weight-bold text-muted bg-light">
                                                <span class="badge badge-secondary px-2 py-1"
                                                    style="font-size: 0.85rem;">{{ $item->qty_remaining }} {{ $item->unit?->short_name ?? '' }}</span>
                                                @if($item->conversion_factor > 1)
                                                    <small class="d-block text-muted font-weight-normal">({{ $item->base_qty_remaining }} {{ $item->product?->unit?->short_name }})</small>
                                                @endif
                                            </td>
                                        @endif
                                        <td class="text-right">Rp {{ number_format($item->purchase_price, 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            @if($item->discount_percent > 0)
                                                {{ $item->discount_percent }}% (Rp
                                                {{ number_format($item->discount_amount, 0, ',', '.') }})
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="text-right font-weight-bold text-dark bg-light">
                                            Rp {{ number_format($item->hpp, 0, ',', '.') }}
                                            @if($item->conversion_factor > 1)
                                                <small class="d-block text-muted font-weight-normal">
                                                    (Rp {{ number_format($item->effective_base_hpp, 0, ',', '.') }}/{{ $item->product?->unit?->short_name ?? $item->product?->unit?->name }})
                                                </small>
                                            @endif
                                        </td>
                                        <td class="text-center font-weight-bold text-success">
                                            {{ number_format($item->margin_percent, 1) }}%
                                        </td>
                                        <td class="text-right font-weight-bold text-success">
                                            Rp {{ number_format($item->selling_price, 0, ',', '.') }}
                                        </td>
                                        <td class="text-right font-weight-bold text-muted">
                                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                        </td>
                                        @if($purchase->is_consignment)
                                            <td class="text-right font-weight-bold text-dark bg-light-warning">
                                                Rp {{ number_format($item->subtotal_laku, 0, ',', '.') }}
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Grand Total Calculation Section -->
                <div class="row mt-3">
                    <div class="col-6">
                        <p class="lead font-weight-bold text-dark mb-1">Catatan Faktur:</p>
                        <p class="text-muted well well-sm shadow-none p-3 bg-light rounded">
                            {{ $purchase->notes ?? 'Tidak ada catatan tambahan pada faktur ini.' }}
                        </p>
                        @if($purchase->is_consignment)
                            <div class="alert alert-warning border mt-3">
                                <i class="fas fa-info-circle mr-1"></i>
                                <strong>Petunjuk Konsinyasi:</strong> Total tagihan yang belum lunas dihitung secara otomatis
                                berdasarkan <strong>Jumlah Produk yang Terjual / Laku</strong> di POS Kasir. Pembayaran ke PBF
                                dilakukan sesuai jumlah laku.
                            </div>
                        @endif
                    </div>

                    <div class="col-6">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tr>
                                    <th style="width:55%">Total Nilai Barang Masuk:</th>
                                    <td class="text-right font-weight-bold text-muted">Rp
                                        {{ number_format($purchase->subtotal, 0, ',', '.') }}</td>
                                </tr>
                                @if($purchase->discount_amount > 0)
                                    <tr>
                                        <th>Potongan / Diskon Faktur:</th>
                                        <td class="text-right text-danger">- Rp
                                            {{ number_format($purchase->discount_amount, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                @if($purchase->tax_percent > 0)
                                    <tr>
                                        <th>PPN Faktur ({{ $purchase->tax_percent }}%):</th>
                                        <td class="text-right">+ Rp {{ number_format($purchase->tax_amount, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                <tr class="bg-light border-top">
                                    <th>Grand Total Barang Masuk:</th>
                                    <td class="text-right font-weight-bold text-dark">
                                        Rp {{ number_format($purchase->grand_total, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @if($purchase->is_consignment)
                                    <tr class="bg-warning text-dark font-weight-bold">
                                        <th style="font-size: 1.05rem;">Total Tagihan Sesuai Products Laku:</th>
                                        <td class="text-right font-weight-bold" style="font-size: 1.15rem;">
                                            Rp {{ number_format($purchase->consignment_bill_amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    <tr class="bg-dark text-white font-weight-bold">
                                        <th style="font-size: 1.1rem;">Sisa Tagihan Belum Lunas:</th>
                                        <td class="text-right font-weight-bold text-warning" style="font-size: 1.25rem;">
                                            Rp {{ number_format($purchase->unpaid_bill_amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @else
                                    <tr class="bg-dark text-white font-weight-bold">
                                        <th style="font-size: 1.1rem;">Sisa Tagihan Belum Lunas:</th>
                                        <td class="text-right font-weight-bold text-warning" style="font-size: 1.25rem;">
                                            Rp {{ number_format($purchase->unpaid_bill_amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="row no-print mt-4">
                    <div class="col-12 d-flex justify-content-between">
                        <a href="{{ route('purchases.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Riwayat
                        </a>
                        <div>
                            <button type="button" class="btn btn-default mr-2" onclick="window.print();">
                                <i class="fas fa-print mr-1"></i> Cetak Faktur (Print/PDF)
                            </button>
                            @if($purchase->canBeEdited())
                                <a href="{{ route('purchases.edit', $purchase->id) }}" class="btn btn-warning mr-2">
                                    <i class="fas fa-edit mr-1"></i> Ubah Faktur
                                </a>
                            @endif
                            <a href="{{ route('purchases.create') }}" class="btn btn-emerald">
                                <i class="fas fa-plus mr-1"></i> Input Faktur Baru
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection