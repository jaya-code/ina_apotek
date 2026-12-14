@extends('layouts.app')

@section('title', 'Biaya Operasional & Biaya Tetap')
@section('page_header', 'Manajemen Biaya Operasional & Biaya Tetap Apotek')

@section('breadcrumb')
    <li class="breadcrumb-item active">Biaya Pengeluaran</li>
@endsection

@section('content')
<div class="row">
    <!-- Form Tambah Biaya -->
    <div class="col-lg-4">
        <div class="card card-outline card-danger shadow-sm mb-4">
            <div class="card-header bg-light">
                <h3 class="card-title font-weight-bold text-dark">
                    <i class="fas fa-plus-circle text-danger mr-1"></i> Catat Pengeluaran Baru
                </h3>
            </div>
            <form action="{{ route('expenses.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="expense_date" class="font-weight-bold">Tanggal Pengeluaran <span class="text-danger">*</span></label>
                        <input type="date" name="expense_date" id="expense_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="form-group">
                        <label for="type" class="font-weight-bold">Jenis Klasifikasi Biaya <span class="text-danger">*</span></label>
                        <select name="type" id="type" class="form-control font-weight-bold" required>
                            <option value="fixed">Biaya Tetap (Fixed Cost) - Sewa, Gaji Pokok, Lisensi</option>
                            <option value="operational">Biaya Operasional / Variabel - Listrik, Plastik, Logistik</option>
                        </select>
                        <small class="form-text text-muted">Klasifikasi ini langsung mempengaruhi perhitungan Laba Rugi & BEP.</small>
                    </div>

                    <div class="form-group">
                        <label for="category" class="font-weight-bold">Kategori Biaya <span class="text-danger">*</span></label>
                        <input type="text" name="category" id="category" class="form-control" placeholder="Contoh: Gaji Karyawan, Listrik, Sewa Toko" required>
                    </div>

                    <div class="form-group">
                        <label for="title" class="font-weight-bold">Keterangan / Rincian Biaya <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="title" class="form-control" placeholder="Contoh: Pembayaran Gaji Asisten Apoteker Bulan Ini" required>
                    </div>

                    <div class="form-group">
                        <label for="amount" class="font-weight-bold">Nominal Biaya (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                            <input type="number" step="1000" min="0" name="amount" id="amount" class="form-control font-weight-bold text-danger" placeholder="0" required>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="notes" class="font-weight-bold">Catatan Tambahan</label>
                        <textarea name="notes" id="notes" rows="2" class="form-control" placeholder="Nomor kuitansi/bukti bayar..."></textarea>
                    </div>
                </div>
                <div class="card-footer bg-light text-right">
                    <button type="submit" class="btn btn-danger font-weight-bold px-4">
                        <i class="fas fa-save mr-1"></i> Simpan Biaya
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Daftar Biaya -->
    <div class="col-lg-8">
        <div class="card card-outline card-secondary shadow-sm">
            <div class="card-header bg-light">
                <div class="d-flex flex-wrap justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-receipt text-secondary mr-1"></i> Riwayat Pengeluaran & Biaya Operasional
                    </h3>
                    <div>
                        <span class="badge badge-danger p-2 mr-1">Tetap: Rp {{ number_format($totalFixed, 0, ',', '.') }}</span>
                        <span class="badge badge-warning p-2">Variabel: Rp {{ number_format($totalOperational, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <!-- Filter Type -->
            <div class="card-body border-bottom bg-light py-2">
                <form action="{{ route('expenses.index') }}" method="GET" class="row align-items-center">
                    <div class="col-md-5">
                        <select name="type" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">-- Semua Jenis Biaya --</option>
                            <option value="fixed" {{ request('type') === 'fixed' ? 'selected' : '' }}>Biaya Tetap (Fixed Cost)</option>
                            <option value="operational" {{ request('type') === 'operational' ? 'selected' : '' }}>Biaya Operasional / Variabel</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="month" name="month" class="form-control form-control-sm" value="{{ request('month') }}" onchange="this.form.submit()">
                    </div>
                    <div class="col-md-2 text-right">
                        @if(request()->hasAny(['type', 'month']))
                            <a href="{{ route('expenses.index') }}" class="btn btn-sm btn-secondary"><i class="fas fa-undo"></i></a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kategori & Rincian</th>
                            <th>Klasifikasi</th>
                            <th class="text-right">Nominal (Rp)</th>
                            <th style="width: 80px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $expense)
                            <tr>
                                <td>{{ $expense->expense_date->format('d/m/Y') }}</td>
                                <td>
                                    <span class="font-weight-bold text-dark">{{ $expense->title }}</span>
                                    <small class="d-block text-muted">{{ $expense->category }} @if($expense->notes) | {{ $expense->notes }} @endif</small>
                                </td>
                                <td>
                                    <span class="badge {{ $expense->type === 'fixed' ? 'badge-danger' : 'badge-warning text-dark' }} p-1 font-weight-bold">
                                        {{ $expense->type === 'fixed' ? 'Biaya Tetap' : 'Biaya Operasional' }}
                                    </span>
                                </td>
                                <td class="text-right font-weight-bold text-danger">
                                    Rp {{ number_format($expense->amount, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <form action="{{ route('expenses.destroy', $expense->id) }}" method="POST" onsubmit="return confirm('Hapus catatan biaya {{ $expense->title }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Belum ada catatan pengeluaran biaya.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($expenses->hasPages())
                <div class="card-footer clearfix bg-white">
                    {{ $expenses->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
