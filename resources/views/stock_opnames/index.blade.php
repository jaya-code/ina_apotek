@extends('layouts.app')

@section('title', 'Stok Opname Apotek')
@section('page_header', 'Stok Opname & Rekonsiliasi Inventori')

@section('breadcrumb')
    <li class="breadcrumb-item active">Stok Opname</li>
@endsection

@section('content')
    <!-- KPI Summary Cards -->
    <div class="row">
        <!-- Total Sesi Selesai -->
        <div class="col-md-4 col-sm-6 col-12">
            <div class="info-box shadow-sm border">
                <span class="info-box-icon bg-success elevation-1"><i class="fas fa-check-circle"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text text-muted font-weight-bold">Sesi Selesai & Disesuaikan</span>
                    <span class="info-box-number text-dark" style="font-size: 1.4rem;">
                        {{ number_format($totalAdjusted) }} <small>Sesi</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- Sesi Draft Aktif -->
        <div class="col-md-4 col-sm-6 col-12">
            <div class="info-box shadow-sm border">
                <span class="info-box-icon bg-warning elevation-1 text-white"><i class="fas fa-edit"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text text-muted font-weight-bold">Sesi Draft (Proses Hitung)</span>
                    <span class="info-box-number text-dark" style="font-size: 1.4rem;">
                        {{ number_format($totalDraft) }} <small>Draft</small>
                    </span>
                </div>
            </div>
        </div>

        <!-- Valuasi Selisih Bulan Ini -->
        <div class="col-md-4 col-sm-6 col-12">
            <div class="info-box shadow-sm border">
                <span class="info-box-icon {{ $thisMonthDiffValue < 0 ? 'bg-danger' : 'bg-info' }} elevation-1">
                    <i class="fas fa-balance-scale"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text text-muted font-weight-bold">Valuasi Selisih (Bulan Ini)</span>
                    <span class="info-box-number {{ $thisMonthDiffValue < 0 ? 'text-danger' : 'text-info' }}" style="font-size: 1.4rem;">
                        {{ $thisMonthDiffValue < 0 ? '-' : ($thisMonthDiffValue > 0 ? '+' : '') }}Rp {{ number_format(abs($thisMonthDiffValue), 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card card-outline card-teal shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold text-dark">
                    <i class="fas fa-clipboard-check text-teal mr-1"></i> Riwayat & Sesi Stok Opname
                </h3>
                <a href="{{ route('stock-opnames.create') }}" class="btn btn-emerald btn-sm font-weight-bold shadow-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Mulai Sesi Stok Opname Baru
                </a>
            </div>
        </div>

        <!-- Filter Form -->
        <div class="card-body bg-light border-bottom py-3">
            <form action="{{ route('stock-opnames.index') }}" method="GET" class="row align-items-center">
                <div class="col-md-4 mb-2 mb-md-0">
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="Cari No. Opname / Catatan..."
                            value="{{ request('search') }}">
                        <div class="input-group-append">
                            <button class="btn btn-secondary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-2 mb-md-0">
                    <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                        <option value="">-- Semua Status --</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft (Proses)</option>
                        <option value="adjusted" {{ request('status') === 'adjusted' ? 'selected' : '' }}>Selesai (Disesuaikan)</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>

                <div class="col-md-2 mb-2 mb-md-0">
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('stock-opnames.index') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-undo mr-1"></i> Reset Filter
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-striped table-valign-middle mb-0">
                <thead class="bg-light font-weight-bold text-dark">
                    <tr>
                        <th style="width: 170px;">No. Opname</th>
                        <th>Tanggal</th>
                        <th>Petugas</th>
                        <th>Lingkup / Kategori</th>
                        <th class="text-center">Total Item</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Selisih Qty</th>
                        <th class="text-right">Valuasi Selisih (HPP)</th>
                        <th class="text-center" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($opnames as $opname)
                        <tr>
                            <td>
                                <a href="{{ route('stock-opnames.show', $opname->id) }}" class="font-weight-bold text-teal">
                                    <code>{{ $opname->opname_number }}</code>
                                </a>
                                @if($opname->notes)
                                    <small class="text-muted d-block text-truncate" style="max-width: 160px;" title="{{ $opname->notes }}">
                                        {{ $opname->notes }}
                                    </small>
                                @endif
                            </td>
                            <td>{{ $opname->opname_date->format('d/m/Y') }}</td>
                            <td>
                                <span class="font-weight-bold text-dark">{{ $opname->user?->name ?? 'Petugas' }}</span>
                            </td>
                            <td>
                                @if($opname->category)
                                    <span class="badge badge-light border">
                                        <i class="fas fa-tag mr-1 text-secondary"></i> {{ $opname->category->name }}
                                    </span>
                                @else
                                    <span class="badge badge-info">Semua Obat</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge badge-light border font-weight-bold">{{ $opname->total_items }} Obat</span>
                                @if($opname->difference_items > 0)
                                    <small class="d-block text-danger font-weight-bold">
                                        {{ $opname->difference_items }} Selisih
                                    </small>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $opname->status_badge_class }} py-1 px-2">
                                    {{ $opname->status_label }}
                                </span>
                            </td>
                            <td class="text-right font-weight-bold">
                                @if($opname->total_difference_qty > 0)
                                    <span class="text-success">+{{ number_format($opname->total_difference_qty) }}</span>
                                @elseif($opname->total_difference_qty < 0)
                                    <span class="text-danger">{{ number_format($opname->total_difference_qty) }}</span>
                                @else
                                    <span class="text-muted">0 (Pas)</span>
                                @endif
                            </td>
                            <td class="text-right font-weight-bold">
                                @if($opname->total_difference_value > 0)
                                    <span class="text-success">+Rp {{ number_format($opname->total_difference_value, 0, ',', '.') }}</span>
                                @elseif($opname->total_difference_value < 0)
                                    <span class="text-danger">-Rp {{ number_format(abs($opname->total_difference_value), 0, ',', '.') }}</span>
                                @else
                                    <span class="text-muted">Rp 0</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('stock-opnames.show', $opname->id) }}" class="btn btn-light border"
                                        title="{{ $opname->isDraft() ? 'Input Hitung Fisik' : 'Lihat Rekonsiliasi' }}">
                                        <i class="fas {{ $opname->isDraft() ? 'fa-edit text-warning' : 'fa-eye text-primary' }}"></i>
                                    </a>
                                    <a href="{{ route('stock-opnames.print-worksheet', $opname->id) }}" target="_blank" class="btn btn-light border"
                                        title="Cetak Lembar Kerja Lapangan">
                                        <i class="fas fa-clipboard-list text-secondary"></i>
                                    </a>
                                    <a href="{{ route('stock-opnames.print-report', $opname->id) }}" target="_blank" class="btn btn-light border"
                                        title="Cetak Berita Acara Resmi">
                                        <i class="fas fa-print text-teal"></i>
                                    </a>
                                    @if($opname->isDraft())
                                        <form action="{{ route('stock-opnames.destroy', $opname->id) }}" method="POST"
                                            class="d-inline" onsubmit="return confirm('Hapus sesi draft stok opname ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-light border text-danger" title="Hapus Draft">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-clipboard-check fa-3x mb-3 text-secondary"></i>
                                <h5>Belum ada sesi stok opname.</h5>
                                <p class="mb-3">Mulai sesi stok opname untuk mencocokkan stok fisik di rak apotek dengan database.</p>
                                <a href="{{ route('stock-opnames.create') }}" class="btn btn-emerald font-weight-bold">
                                    <i class="fas fa-plus-circle mr-1"></i> Mulai Sesi Stok Opname Baru
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($opnames->hasPages())
            <div class="card-footer bg-white d-flex justify-content-end py-2">
                {{ $opnames->links() }}
            </div>
        @endif
    </div>
@endsection
