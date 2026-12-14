@extends('layouts.app')

@section('title', 'Tambah User Baru')
@section('page_header', 'Tambah User Pengguna Baru')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Kelola User</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-user-plus text-success mr-1"></i> Form Tambah User Kasir / Manager
                </h3>
            </div>
            
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="name" class="font-weight-bold">Nama Lengkap Pegawai <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Contoh: Rina Anggraini" required>
                        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group">
                        <label for="email" class="font-weight-bold">Alamat Email Login <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="kasir2@apotek.com" required>
                        @error('email') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group">
                        <label for="role" class="font-weight-bold">Role / Tingkat Akses <span class="text-danger">*</span></label>
                        <select name="role" id="role" class="form-control font-weight-bold" required>
                            <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Kasir (Akses POS Penjualan & Katalog Stok)</option>
                            <option value="manager" {{ old('role') === 'manager' ? 'selected' : '' }}>Manager (Akses Penuh: BEP, Laba Rugi, PBF, Faktur, Margin, Pengaturan)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="password" class="font-weight-bold">Password Login <span class="text-danger">*</span></label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 6 karakter" required>
                        @error('password') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group mb-0">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-normal" for="is_active">User Aktif (Dapat login ke sistem)</label>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-light d-flex justify-content-between">
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-emerald px-4">
                        <i class="fas fa-save mr-1"></i> Simpan User Baru
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
