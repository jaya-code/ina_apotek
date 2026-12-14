@extends('layouts.app')

@section('title', 'Manajemen User & Hak Akses')
@section('page_header', 'Kelola User Akun (Kasir & Manager)')

@section('breadcrumb')
    <li class="breadcrumb-item active">Kelola User</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-users-cog text-primary mr-1"></i> Daftar Pengguna Sistem Apotek
                    </h3>
                    <a href="{{ route('users.create') }}" class="btn btn-emerald btn-sm">
                        <i class="fas fa-user-plus mr-1"></i> Tambah User Baru
                    </a>
                </div>
            </div>

            <!-- Filter & Search Box -->
            <div class="card-body border-bottom bg-light py-3">
                <form action="{{ route('users.index') }}" method="GET" class="row align-items-center">
                    <div class="col-md-5 mb-2 mb-md-0">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama atau email user..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-4 mb-2 mb-md-0">
                        <select name="role" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">-- Semua Role / Level --</option>
                            <option value="manager" {{ request('role') === 'manager' ? 'selected' : '' }}>Manager</option>
                            <option value="kasir" {{ request('role') === 'kasir' ? 'selected' : '' }}>Kasir</option>
                        </select>
                    </div>
                    <div class="col-md-3 text-md-right">
                        @if(request()->hasAny(['search', 'role']))
                            <a href="{{ route('users.index') }}" class="btn btn-sm btn-secondary"><i class="fas fa-undo mr-1"></i> Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- User Table -->
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped table-valign-middle">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Nama Pengguna</th>
                            <th>Email Login</th>
                            <th>Role / Level</th>
                            <th>Status Akun</th>
                            <th>Tanggal Terdaftar</th>
                            <th style="width: 120px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $index => $u)
                            <tr>
                                <td>{{ $users->firstItem() + $index }}</td>
                                <td>
                                    <span class="font-weight-bold text-dark">{{ $u->name }}</span>
                                    @if(auth()->id() === $u->id)
                                        <span class="badge badge-light border ml-1">Akun Anda</span>
                                    @endif
                                </td>
                                <td><code>{{ $u->email }}</code></td>
                                <td>
                                    <span class="badge {{ $u->isManager() ? 'badge-warning' : 'badge-info' }} px-2 py-1 font-weight-bold">
                                        <i class="fas {{ $u->isManager() ? 'fa-user-shield' : 'fa-cash-register' }} mr-1"></i>
                                        {{ strtoupper($u->role) }}
                                    </span>
                                </td>
                                <td>
                                    @if($u->is_active)
                                        <span class="badge badge-soft-success"><i class="fas fa-check mr-1"></i> Aktif</span>
                                    @else
                                        <span class="badge badge-soft-danger"><i class="fas fa-times mr-1"></i> Non-Aktif</span>
                                    @endif
                                </td>
                                <td>{{ $u->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('users.edit', $u->id) }}" class="btn btn-info" title="Edit User">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if(auth()->id() !== $u->id)
                                            <form action="{{ route('users.destroy', $u->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus user {{ $u->name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger" title="Hapus User">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada user terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="card-footer clearfix bg-white">
                    {{ $users->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
