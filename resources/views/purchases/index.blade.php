@extends('layouts.app')

@section('title', 'Riwayat Faktur Pembelian PBF')
@section('page_header', 'Faktur Pembelian dari PBF (Supplier)')

@section('breadcrumb')
    <li class="breadcrumb-item active">Faktur Pembelian</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card card-outline card-success">
                <div class="card-header bg-white py-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold text-dark mb-0">
                            <i class="fas fa-file-invoice text-success mr-1"></i> Riwayat Faktur Masuk PBF
                        </h3>
                        <div>
                            <a href="{{ route('reports.consignment-billing.index') }}"
                                class="btn btn-outline-info btn-sm font-weight-bold mr-2">
                                <i class="fas fa-handshake mr-1"></i> Rekap Tagihan Konsinyasi
                            </a>
                            <a href="{{ route('purchases.create') }}" class="btn btn-emerald btn-sm font-weight-bold">
                                <i class="fas fa-plus-circle mr-1"></i> + Input Faktur Pembelian Baru
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Filter & Search Box -->
                <div class="card-body border-bottom bg-light py-3">
                    <form action="{{ route('purchases.index') }}" method="GET" class="row align-items-center">
                        <div class="col-md-3 mb-2 mb-md-0">
                            <input type="text" name="search" class="form-control form-control-sm"
                                placeholder="No. Faktur atau PBF..." value="{{ request('search') }}">
                        </div>

                        <div class="col-md-2 mb-2 mb-md-0">
                            <select name="pbf_id" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">-- Semua PBF --</option>
                                @foreach($pbfs as $p)
                                    <option value="{{ $p->id }}" {{ request('pbf_id') == $p->id ? 'selected' : '' }}>
                                        {{ $p->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 mb-2 mb-md-0">
                            <select name="type" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">-- Jenis Faktur --</option>
                                <option value="regular" {{ request('type') === 'regular' ? 'selected' : '' }}>Reguler (Beli
                                    Putus)</option>
                                <option value="consignment" {{ request('type') === 'consignment' ? 'selected' : '' }}>
                                    Konsinyasi (Titipan PBF)</option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2 mb-md-0">
                            <select name="payment_status" class="form-control form-control-sm"
                                onchange="this.form.submit()">
                                <option value="">-- Status Bayar --</option>
                                <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Belum
                                    Lunas (Hutang)</option>
                                <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Lunas
                                </option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2 mb-md-0">
                            <div class="input-group input-group-sm">
                                <input type="date" name="start_date" class="form-control"
                                    value="{{ request('start_date') }}">
                                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                                <div class="input-group-append">
                                    <button class="btn btn-emerald" type="submit"><i class="fas fa-filter"></i></button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-1 text-md-right">
                            @if(request()->hasAny(['search', 'pbf_id', 'type', 'payment_status', 'start_date', 'end_date']))
                                <a href="{{ route('purchases.index') }}" class="btn btn-sm btn-secondary" title="Reset">
                                    <i class="fas fa-undo"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- Table Purchases -->
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped table-valign-middle">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th>Jenis</th>
                                <th>Tanggal Faktur</th>
                                <th>Distributor / PBF</th>
                                <th>Jatuh Tempo</th>
                                <th class="text-center">Item</th>
                                <th class="text-right">Grand Total</th>
                                <th>Status Bayar</th>
                                <th style="width: 120px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($purchases as $purchase)
                                <tr>
                                    <td>
                                        <a href="{{ route('purchases.show', $purchase->id) }}"
                                            class="font-weight-bold text-dark">
                                            {{ $purchase->invoice_number }}
                                        </a>
                                    </td>
                                    <td>
                                        @if($purchase->is_consignment)
                                            <span class="badge badge-info px-2 py-1"><i class="fas fa-handshake mr-1"></i>
                                                Konsinyasi</span>
                                        @else
                                            <span class="badge badge-secondary px-2 py-1">Reguler</span>
                                        @endif
                                    </td>
                                    <td>{{ $purchase->invoice_date->format('d/m/Y') }}</td>
                                    <td>
                                        <span class="font-weight-bold text-dark">{{ $purchase->pbf?->name }}</span>
                                        <small class="d-block text-muted">{{ $purchase->pbf?->code }}</small>
                                    </td>
                                    <td>
                                        <span class="{{ $purchase->is_overdue ? 'text-danger font-weight-bold' : '' }}">
                                            {{ $purchase->due_date->format('d/m/Y') }}
                                            @if($purchase->is_overdue)
                                                <i class="fas fa-exclamation-circle text-danger" title="Lewat Jatuh Tempo!"></i>
                                            @endif
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-light border">{{ $purchase->items->count() }} Obat</span>
                                    </td>
                                    <td class="text-right font-weight-bold text-dark">
                                        Rp {{ number_format($purchase->grand_total, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        @if($purchase->payment_status === 'paid')
                                            <span class="badge badge-soft-success p-2"><i class="fas fa-check-circle mr-1"></i>
                                                LUNAS</span>
                                        @else
                                            <span class="badge badge-soft-danger p-2"><i class="fas fa-clock mr-1"></i> BELUM
                                                LUNAS</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('purchases.show', $purchase->id) }}" class="btn btn-light border"
                                                title="Lihat Detail Faktur">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @if($purchase->canBeEdited())
                                                <a href="{{ route('purchases.edit', $purchase->id) }}" class="btn btn-warning"
                                                    title="Ubah Faktur (Hanya Hari Ini)">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            @endif
                                            <form action="{{ route('purchases.destroy', $purchase->id) }}" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Hapus faktur pembelian {{ $purchase->invoice_number }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger" title="Hapus Faktur">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fas fa-file-invoice fa-3x mb-3 text-secondary"></i>
                                        <p>Belum ada catatan faktur pembelian dari PBF.</p>
                                        <a href="{{ route('purchases.create') }}" class="btn btn-sm btn-emerald">
                                            <i class="fas fa-plus-circle mr-1"></i> Input Faktur Pembelian Pertama
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($purchases->hasPages())
                    <div class="card-footer clearfix bg-white">
                        {{ $purchases->links('pagination::bootstrap-4') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection