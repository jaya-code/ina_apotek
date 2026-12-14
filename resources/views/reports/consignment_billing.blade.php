@extends('layouts.app')

@section('title', 'Laporan Tagihan Konsinyasi PBF')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark" style="font-family: 'Outfit', sans-serif;">
                        <i class="fas fa-handshake text-info mr-2"></i> Laporan Tagihan Konsinyasi
                    </h1>
                    <p class="text-muted text-sm mb-0">Rekapitulasi produk titipan PBF yang terjual & total tagihan HPP yang
                        harus dibayar ke supplier.</p>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="{{ route('reports.consignment-billing.print', ['start_date' => $startDate, 'end_date' => $endDate, 'pbf_id' => $selectedPbfId]) }}"
                        target="_blank" class="btn btn-outline-secondary btn-sm font-weight-bold mr-1">
                        <i class="fas fa-print mr-1"></i> Cetak Laporan
                    </a>
                    <a href="{{ route('reports.consignment-billing.export-excel', ['start_date' => $startDate, 'end_date' => $endDate, 'pbf_id' => $selectedPbfId]) }}"
                        class="btn btn-emerald btn-sm font-weight-bold">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel (CSV)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Filter Card -->
            <div class="card card-outline card-info shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="card-title font-weight-bold mb-0 text-dark">
                        <i class="fas fa-filter text-info mr-1"></i> Filter Periode Transaksi & PBF Penitip
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('reports.consignment-billing.index') }}" method="GET"
                        class="form-row align-items-end">
                        <div class="col-md-3 mb-2">
                            <label class="text-xs font-weight-bold text-muted uppercase">Tanggal Mulai:</label>
                            <input type="date" name="start_date" class="form-control form-control-sm"
                                value="{{ $startDate }}" required>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="text-xs font-weight-bold text-muted uppercase">Tanggal Sampai:</label>
                            <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}"
                                required>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="text-xs font-weight-bold text-muted uppercase">PBF Penitip (Supplier):</label>
                            <select name="pbf_id" class="form-control form-control-sm select2">
                                <option value="">-- Semua PBF Penitip --</option>
                                @foreach($pbfs as $pbf)
                                    <option value="{{ $pbf->id }}" {{ $selectedPbfId == $pbf->id ? 'selected' : '' }}>
                                        {{ $pbf->code }} - {{ $pbf->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-2 text-right">
                            <button type="submit" class="btn btn-info btn-sm font-weight-bold btn-block">
                                <i class="fas fa-search mr-1"></i> Tampilkan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card shadow-sm border-left border-warning py-2">
                        <div class="card-body py-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Total Tagihan HPP ke PBF
                            </div>
                            <div class="h4 mb-0 font-weight-bold text-dark">
                                Rp {{ number_format($summary['grand_total_hpp'], 0, ',', '.') }}
                            </div>
                            <small class="text-muted">Total biaya yang harus dibayar ke supplier</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-left border-success py-2">
                        <div class="card-body py-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Omset Penjualan
                            </div>
                            <div class="h4 mb-0 font-weight-bold text-dark">
                                Rp {{ number_format($summary['grand_total_sales'], 0, ',', '.') }}
                            </div>
                            <small class="text-muted">Hasil penjualan obat konsinyasi</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-left border-info py-2">
                        <div class="card-body py-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Margin / Komisi Apotek
                            </div>
                            <div class="h4 mb-0 font-weight-bold text-dark">
                                Rp {{ number_format($summary['grand_total_profit'], 0, ',', '.') }}
                            </div>
                            <small class="text-muted">Keuntungan bersih apotek</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-left border-secondary py-2">
                        <div class="card-body py-2">
                            <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                                Total Qty Terjual
                            </div>
                            <div class="h4 mb-0 font-weight-bold text-dark">
                                {{ number_format($summary['grand_total_qty'], 0, ',', '.') }} Pcs
                            </div>
                            <small class="text-muted">Jumlah unit obat konsinyasi</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Breakdown per PBF -->
            @if(count($reportData) > 0)
                @foreach($reportData as $data)
                    <div class="card card-outline card-secondary shadow-sm mb-4">
                        <div class="card-header bg-light d-flex justify-content-between align-items-center py-3">
                            <div>
                                <span class="badge badge-info font-weight-bold uppercase mr-2"
                                    style="font-size: 0.85rem;">{{ $data['pbf_code'] }}</span>
                                <h5 class="card-title font-weight-bold text-dark mb-0 d-inline align-middle">
                                    {{ $data['pbf_name'] }}
                                </h5>
                                @if($data['pbf'] && $data['pbf']->phone)
                                    <small class="text-muted ml-2"><i
                                            class="fas fa-phone-alt text-secondary mr-1"></i>{{ $data['pbf']->phone }}</small>
                                @endif
                            </div>
                            <div class="text-right">
                                <span class="text-muted text-xs d-block font-weight-bold">SUBTOTAL TAGIHAN HPP:</span>
                                <span class="h5 font-weight-bold text-danger mb-0">Rp
                                    {{ number_format($data['total_hpp'], 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="card-body p-0 table-responsive">
                            <table class="table table-hover table-striped mb-0 text-sm">
                                <thead class="bg-white text-uppercase text-secondary text-xs">
                                    <tr>
                                        <th>No. Nota</th>
                                        <th>Tanggal</th>
                                        <th>Kode / Obat</th>
                                        <th>No. Batch</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-right">HPP Satuan</th>
                                        <th class="text-right">Harga Jual</th>
                                        <th class="text-right font-weight-bold text-danger">Tagihan HPP</th>
                                        <th class="text-right font-weight-bold text-success">Total Omset</th>
                                        <th class="text-right font-weight-bold text-info">Laba Apotek</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($data['items'] as $item)
                                        <tr>
                                            <td>
                                                <a href="{{ route('sales.show', $item->sale_id) }}"
                                                    class="font-weight-bold text-primary">
                                                    {{ $item->sale?->receipt_number }}
                                                </a>
                                            </td>
                                            <td>{{ $item->sale?->transaction_date?->format('d/m/Y H:i') }}</td>
                                            <td>
                                                <div class="font-weight-bold text-dark">{{ $item->product?->name }}</div>
                                                <small class="text-muted">{{ $item->product?->code }}</small>
                                            </td>
                                            <td>
                                                <span class="badge badge-light border">{{ $item->batch?->batch_no ?? '-' }}</span>
                                            </td>
                                            <td class="text-center font-weight-bold">{{ $item->qty }}</td>
                                            <td class="text-right">Rp {{ number_format($item->hpp, 0, ',', '.') }}</td>
                                            <td class="text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                                            <td class="text-right font-weight-bold text-danger">
                                                Rp {{ number_format($item->subtotal_hpp, 0, ',', '.') }}
                                            </td>
                                            <td class="text-right font-weight-bold text-dark">
                                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                            </td>
                                            <td class="text-right font-weight-bold text-info">
                                                Rp {{ number_format($item->subtotal_profit, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-light font-weight-bold">
                                    <tr>
                                        <td colspan="4" class="text-right uppercase text-xs">Total {{ $data['pbf_name'] }}:</td>
                                        <td class="text-center">{{ number_format($data['total_qty'], 0, ',', '.') }}</td>
                                        <td colspan="2"></td>
                                        <td class="text-right text-danger">Rp {{ number_format($data['total_hpp'], 0, ',', '.') }}
                                        </td>
                                        <td class="text-right text-dark">Rp {{ number_format($data['total_sales'], 0, ',', '.') }}
                                        </td>
                                        <td class="text-right text-info">Rp {{ number_format($data['total_profit'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="card card-outline card-secondary shadow-sm text-center py-5">
                    <div class="card-body">
                        <i class="fas fa-handshake-slash fa-4x text-muted mb-3"></i>
                        <h5 class="font-weight-bold text-dark">Tidak Ada Transaksi Produk Konsinyasi</h5>
                        <p class="text-muted text-sm mb-0">Tidak ditemukan item penjualan obat konsinyasi pada rentang tanggal
                            {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d
                            {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}.</p>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection