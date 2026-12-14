@extends('layouts.app')

@section('title', 'Tambah PBF Baru')
@section('page_header', 'Tambah Pedagang Besar Farmasi (PBF)')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pbf.index') }}">Daftar PBF</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-plus-circle text-success mr-1"></i> Form Input Data PBF (Supplier)
                </h3>
            </div>
            
            <form action="{{ route('pbf.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="row">
                        <!-- Kode PBF -->
                        <div class="col-md-6 form-group">
                            <label for="code" class="font-weight-bold">Kode PBF <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $defaultCode) }}" required>
                            @error('code')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Nama PBF -->
                        <div class="col-md-6 form-group">
                            <label for="name" class="font-weight-bold">Nama PBF / Distributor <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Contoh: PT Kimia Farma Trading & Distribution" required>
                            @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <!-- Kontak / Telepon -->
                        <div class="col-md-6 form-group">
                            <label for="phone" class="font-weight-bold">Kontak / No. Telepon</label>
                            <input type="text" name="phone" id="phone" class="form-control" value="{{ old('phone') }}" placeholder="021-xxxxxxx / 0812xxxxxxx">
                        </div>

                        <!-- Email -->
                        <div class="col-md-6 form-group">
                            <label for="email" class="font-weight-bold">Email</label>
                            <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="sales@pbf.co.id">
                        </div>
                    </div>

                    <div class="row">
                        <!-- PIC / Salesman -->
                        <div class="col-md-6 form-group">
                            <label for="pic" class="font-weight-bold">Nama PIC / Salesman</label>
                            <input type="text" name="pic" id="pic" class="form-control" value="{{ old('pic') }}" placeholder="Nama perwakilan distributor">
                        </div>

                        <!-- NPWP -->
                        <div class="col-md-6 form-group">
                            <label for="npwp" class="font-weight-bold">NPWP PBF</label>
                            <input type="text" name="npwp" id="npwp" class="form-control" value="{{ old('npwp') }}" placeholder="01.xxx.xxx.x-xxx.xxx">
                        </div>
                    </div>

                    <div class="row">
                        <!-- Termin Pembayaran -->
                        <div class="col-md-6 form-group">
                            <label for="payment_term_days" class="font-weight-bold">Termin Pembayaran Default (Hari) <span class="text-danger">*</span></label>
                            <select name="payment_term_days" id="payment_term_days" class="form-control select2">
                                <option value="0" {{ old('payment_term_days') == '0' ? 'selected' : '' }}>0 Hari (Cash / COD / Tunai)</option>
                                <option value="14" {{ old('payment_term_days') == '14' ? 'selected' : '' }}>14 Hari (Kredit 2 Minggu)</option>
                                <option value="30" {{ old('payment_term_days', '30') == '30' ? 'selected' : '' }}>30 Hari (Kredit 1 Bulan)</option>
                                <option value="45" {{ old('payment_term_days') == '45' ? 'selected' : '' }}>45 Hari (Kredit 1.5 Bulan)</option>
                                <option value="60" {{ old('payment_term_days') == '60' ? 'selected' : '' }}>60 Hari (Kredit 2 Bulan)</option>
                            </select>
                            <small class="form-text text-muted">Jatuh tempo faktur pembelian akan dihitung otomatis dari tanggal faktur + termin ini.</small>
                        </div>

                        <!-- Status Aktif -->
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Status PBF</label>
                            <div class="custom-control custom-switch mt-2">
                                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-normal" for="is_active">PBF Aktif (Dapat dipilih saat input faktur)</label>
                            </div>
                        </div>
                    </div>

                    <!-- Alamat -->
                    <div class="form-group">
                        <label for="address" class="font-weight-bold">Alamat Kantor / Gudang PBF</label>
                        <textarea name="address" id="address" rows="3" class="form-control" placeholder="Alamat lengkap PBF...">{{ old('address') }}</textarea>
                    </div>

                    <!-- Catatan -->
                    <div class="form-group">
                        <label for="notes" class="font-weight-bold">Catatan Tambahan</label>
                        <textarea name="notes" id="notes" rows="2" class="form-control" placeholder="Catatan syarat diskon, jadwal kunjungan sales, dll...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="card-footer bg-light d-flex justify-content-between">
                    <a href="{{ route('pbf.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-emerald px-4">
                        <i class="fas fa-save mr-1"></i> Simpan PBF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
