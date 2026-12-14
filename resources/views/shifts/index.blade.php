@extends('layouts.app')

@section('title', 'Manajemen Shift Kasir')
@section('page_header', 'Manajemen & Riwayat Shift Kasir (Buka / Tutup Shift)')

@section('breadcrumb')
    <li class="breadcrumb-item active">Shift Kasir</li>
@endsection

@section('content')
    <!-- Active Shift Alert Banner -->
    @if($activeShift)
        <div class="card bg-gradient-teal text-white shadow-sm mb-4">
            <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <div class="bg-white rounded-circle p-3 text-success mr-3 d-flex align-items-center justify-content-center"
                        style="width: 50px; height: 50px;">
                        <i class="fas fa-cash-register fa-lg"></i>
                    </div>
                    <div>
                        <span class="badge badge-warning text-dark font-weight-bold mb-1">
                            <i class="fas fa-clock mr-1"></i> SHIFT SEDANG BERJALAN (#{{ $activeShift->id }})
                        </span>
                        <h5 class="font-weight-bold mb-0">Petugas: {{ $activeShift->user?->name }}</h5>
                        <small class="text-white-50">
                            Dibuka sejak: {{ $activeShift->start_time->format('d/m/Y H:i') }} |
                            Modal Awal: <b>Rp {{ number_format($activeShift->starting_cash, 0, ',', '.') }}</b> |
                            Penjualan Tunai: <b>*** (Disembunyikan saat shift aktif)</b> |
                            Total Struk: <b>{{ $activeShift->transactions_count }} Transaksi</b>
                        </small>
                    </div>
                </div>
                <div>
                    <a href="{{ route('sales.create') }}" class="btn btn-light font-weight-bold text-success mr-2">
                        <i class="fas fa-shopping-cart mr-1"></i> Buka Kasir POS
                    </a>
                    <a href="{{ route('shifts.close', $activeShift->id) }}" class="btn btn-danger font-weight-bold">
                        <i class="fas fa-door-closed mr-1"></i> Tutup Shift Ini
                    </a>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning d-flex justify-content-between align-items-center shadow-sm mb-4">
            <div>
                <i class="fas fa-exclamation-triangle fa-lg mr-2"></i>
                <b>Anda Belum Membuka Shift Kasir!</b> Buka shift terlebih dahulu sebelum melayani transaksi penjualan.
            </div>
            <a href="{{ route('shifts.open') }}" class="btn btn-emerald font-weight-bold">
                <i class="fas fa-key mr-1"></i> Buka Shift Baru Sekarang
            </a>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card card-outline card-success shadow-sm">
                <div class="card-header bg-white">
                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold text-dark">
                            <i class="fas fa-history text-success mr-1"></i> Rekapitulasi Riwayat Shift Kasir
                        </h3>
                        @if(!$activeShift)
                            <a href="{{ route('shifts.open') }}" class="btn btn-emerald btn-sm">
                                <i class="fas fa-plus-circle mr-1"></i> Buka Shift Kasir Baru
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Filter Box -->
                <div class="card-body border-bottom bg-light py-3">
                    <form action="{{ route('shifts.index') }}" method="GET" class="row align-items-center">
                        @if(auth()->user()->isManager())
                            <div class="col-md-3 mb-2 mb-md-0">
                                <select name="user_id" class="form-control form-control-sm" onchange="this.form.submit()">
                                    <option value="">-- Semua Petugas Kasir --</option>
                                    @foreach($cashiers as $c)
                                        <option value="{{ $c->id }}" {{ request('user_id') == $c->id ? 'selected' : '' }}>
                                            {{ $c->name }} ({{ $c->role_label }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-md-3 mb-2 mb-md-0">
                            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">-- Semua Status Shift --</option>
                                <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Sedang Terbuka
                                    (Aktif)</option>
                                <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Sudah Ditutup
                                    (Closed)</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="input-group input-group-sm">
                                <input type="date" name="start_date" class="form-control"
                                    value="{{ request('start_date') }}">
                                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                                <div class="input-group-append">
                                    <button class="btn btn-emerald" type="submit"><i class="fas fa-filter"></i></button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-2 text-md-right">
                            @if(request()->hasAny(['user_id', 'status', 'start_date', 'end_date']))
                                <a href="{{ route('shifts.index') }}" class="btn btn-sm btn-secondary"><i
                                        class="fas fa-undo mr-1"></i> Reset</a>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- Shift Table -->
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped table-valign-middle">
                        <thead>
                            <tr>
                                <th>No. Shift</th>
                                <th>Petugas Kasir</th>
                                <th>Waktu Buka & Tutup</th>
                                <th class="text-right">Modal Awal</th>
                                <th class="text-right">Penjualan Tunai</th>
                                <th class="text-right">Non-Tunai</th>
                                <th class="text-right">Kas Seharusnya</th>
                                <th class="text-right">Kas Fisik</th>
                                <th class="text-right">Selisih</th>
                                <th class="text-center">Status</th>
                                <th style="width: 130px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($shifts as $shift)
                                <tr>
                                    <td>
                                        <a href="{{ route('shifts.show', $shift->id) }}" class="font-weight-bold text-dark">
                                            #{{ $shift->id }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold text-dark">{{ $shift->user?->name }}</span>
                                    </td>
                                    <td>
                                        <div><i class="fas fa-sign-in-alt text-success mr-1"></i>
                                            {{ $shift->start_time->format('d/m/Y H:i') }}</div>
                                        @if($shift->end_time)
                                            <small class="text-muted"><i class="fas fa-sign-out-alt text-danger mr-1"></i>
                                                {{ $shift->end_time->format('d/m/Y H:i') }}</small>
                                        @else
                                            <span class="badge badge-soft-success">Sedang Aktif</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold">
                                        Rp {{ number_format($shift->starting_cash, 0, ',', '.') }}
                                    </td>
                                    <td class="text-right text-success font-weight-bold">
                                        @if($shift->status === 'closed')
                                            Rp {{ number_format($shift->cash_sales, 0, ',', '.') }}
                                        @else
                                            <span class="text-muted"><i class="fas fa-eye-slash mr-1"></i> ***</span>
                                        @endif
                                    </td>
                                    <td class="text-right text-info">
                                        Rp {{ number_format($shift->non_cash_sales, 0, ',', '.') }}
                                    </td>
                                    <td class="text-right font-weight-bold text-dark">
                                        @if($shift->status === 'closed')
                                            Rp {{ number_format($shift->expected_cash, 0, ',', '.') }}
                                        @else
                                            <span class="text-muted"><i class="fas fa-eye-slash mr-1"></i> ***</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold">
                                        @if($shift->actual_cash !== null)
                                            Rp {{ number_format($shift->actual_cash, 0, ',', '.') }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold">
                                        @if($shift->cash_difference !== null)
                                            @if($shift->cash_difference == 0)
                                                <span class="badge badge-soft-success">Pas (Rp 0)</span>
                                            @elseif($shift->cash_difference > 0)
                                                <span class="badge badge-soft-info">+ Rp
                                                    {{ number_format($shift->cash_difference, 0, ',', '.') }}</span>
                                            @else
                                                <span class="badge badge-soft-danger">- Rp
                                                    {{ number_format(abs($shift->cash_difference), 0, ',', '.') }}</span>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($shift->status === 'open')
                                            <span class="badge badge-success px-2 py-1"><i class="fas fa-spinner fa-spin mr-1"></i>
                                                BUKA</span>
                                        @else
                                            <span class="badge badge-secondary px-2 py-1"><i class="fas fa-check mr-1"></i>
                                                TUTUP</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('shifts.show', $shift->id) }}" class="btn btn-light border"
                                                title="Lihat Rekap">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @if($shift->status === 'open')
                                                <a href="{{ route('shifts.close', $shift->id) }}" class="btn btn-danger"
                                                    title="Tutup Shift">
                                                    <i class="fas fa-door-closed"></i>
                                                </a>
                                            @else
                                                <a href="{{ route('shifts.print', $shift->id) }}" target="_blank"
                                                    class="btn btn-default" title="Cetak Struk Rekap">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <i class="fas fa-cash-register fa-3x mb-3 text-secondary"></i>
                                        <p>Belum ada riwayat shift kasir.</p>
                                        <a href="{{ route('shifts.open') }}" class="btn btn-sm btn-emerald">
                                            <i class="fas fa-plus-circle mr-1"></i> Buka Shift Sekarang
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($shifts->hasPages())
                    <div class="card-footer clearfix bg-white">
                        {{ $shifts->links('pagination::bootstrap-4') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection