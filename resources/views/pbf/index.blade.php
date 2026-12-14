@extends('layouts.app')

@section('title', 'Daftar PBF (Pedagang Besar Farmasi)')
@section('page_header', 'Daftar PBF (Pedagang Besar Farmasi / Supplier)')

@section('breadcrumb')
    <li class="breadcrumb-item active">Daftar PBF</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card card-outline card-success">
            <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-truck-medical text-success mr-1"></i> Data Pedagang Besar Farmasi
                    </h3>
                    <a href="{{ route('pbf.create') }}" class="btn btn-emerald btn-sm">
                        <i class="fas fa-plus-circle mr-1"></i> Tambah PBF Baru
                    </a>
                </div>
            </div>

            <!-- Filter & Search Box -->
            <div class="card-body border-bottom bg-light py-3">
                <form action="{{ route('pbf.index') }}" method="GET" class="row align-items-center">
                    <div class="col-md-5 mb-2 mb-md-0">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari Kode PBF, Nama Distributor, PIC, Kontak..." value="{{ request('search') }}">
                            <div class="input-group-append">
                                <button class="btn btn-sm btn-emerald" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">-- Semua Status --</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Non-Aktif</option>
                        </select>
                    </div>
                    <div class="col-md-4 text-md-right">
                        @if(request()->hasAny(['search', 'status']))
                            <a href="{{ route('pbf.index') }}" class="btn btn-sm btn-secondary">
                                <i class="fas fa-undo mr-1"></i> Reset Filter
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- PBF Table -->
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Kode PBF</th>
                            <th>Nama Distributor / PBF</th>
                            <th>Kontak & PIC</th>
                            <th>NPWP</th>
                            <th>Termin Pembayaran</th>
                            <th>Status</th>
                            <th>Faktur</th>
                            <th style="width: 140px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pbfs as $index => $pbf)
                            <tr>
                                <td>{{ $pbfs->firstItem() + $index }}</td>
                                <td><span class="badge badge-light border font-weight-bold text-dark">{{ $pbf->code }}</span></td>
                                <td>
                                    <span class="font-weight-bold text-dark d-block">{{ $pbf->name }}</span>
                                    <small class="text-muted"><i class="fas fa-map-marker-alt text-danger mr-1"></i> {{ $pbf->address ?? 'Alamat belum diisi' }}</small>
                                </td>
                                <td>
                                    @if($pbf->phone)
                                        <div><i class="fas fa-phone text-muted mr-1"></i> {{ $pbf->phone }}</div>
                                    @endif
                                    @if($pbf->pic)
                                        <small class="text-muted"><i class="fas fa-user-tie mr-1"></i> PIC: {{ $pbf->pic }}</small>
                                    @endif
                                </td>
                                <td><code>{{ $pbf->npwp ?? '-' }}</code></td>
                                <td>
                                    <span class="badge {{ $pbf->payment_term_days == 0 ? 'badge-soft-info' : 'badge-soft-warning' }} p-2">
                                        <i class="far fa-clock mr-1"></i> {{ $pbf->termin_label }}
                                    </span>
                                </td>
                                <td>
                                    @if($pbf->is_active)
                                        <span class="badge badge-soft-success"><i class="fas fa-check mr-1"></i> Aktif</span>
                                    @else
                                        <span class="badge badge-soft-danger"><i class="fas fa-times mr-1"></i> Non-Aktif</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('purchases.index', ['pbf_id' => $pbf->id]) }}" class="badge badge-info p-1">
                                        {{ $pbf->purchases_count }} Faktur
                                    </a>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('pbf.edit', $pbf->id) }}" class="btn btn-info" title="Edit PBF">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('pbf.destroy', $pbf->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus distributor PBF {{ $pbf->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger" title="Hapus PBF">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="fas fa-truck fa-3x mb-3 text-secondary"></i>
                                    <p class="mb-2">Belum ada data Pedagang Besar Farmasi (PBF).</p>
                                    <a href="{{ route('pbf.create') }}" class="btn btn-sm btn-emerald">
                                        <i class="fas fa-plus-circle mr-1"></i> Tambah PBF Sekarang
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($pbfs->hasPages())
                <div class="card-footer clearfix bg-white">
                    {{ $pbfs->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
