@extends('layouts.app')

@section('title', 'Kategori Obat & Margin Kategori')
@section('page_header', 'Kategori Obat & Pengaturan Margin Kategori')

@section('breadcrumb')
    <li class="breadcrumb-item active">Kategori & Margin</li>
@endsection

@section('content')
<div class="row">
    <!-- Form Tambah Kategori -->
    <div class="col-lg-4">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-plus-circle text-success mr-1"></i> Tambah Kategori Obat
                </h3>
            </div>
            <form action="{{ route('categories.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="name" class="font-weight-bold">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="Contoh: Obat Bebas, Obat Keras, Alkes" required>
                    </div>

                    <div class="form-group">
                        <label for="default_margin" class="font-weight-bold">Default Margin Keuntungan (%) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" max="1000" name="default_margin" id="default_margin" class="form-control font-weight-bold text-success" value="20.00" required>
                            <div class="input-group-append">
                                <span class="input-group-text font-weight-bold">%</span>
                            </div>
                        </div>
                        <small class="form-text text-muted">Obat dalam kategori ini akan otomatis mewarisi margin ini saat faktur pembelian jika tidak di-override.</small>
                    </div>

                    <div class="form-group">
                        <label for="description" class="font-weight-bold">Keterangan</label>
                        <textarea name="description" id="description" rows="2" class="form-control" placeholder="Deskripsi kategori..."></textarea>
                    </div>
                </div>
                <div class="card-footer bg-light text-right">
                    <button type="submit" class="btn btn-emerald">
                        <i class="fas fa-save mr-1"></i> Simpan Kategori
                    </button>
                </div>
            </form>
        </div>

        <!-- Info Hierarchy Margin Card -->
        <div class="card bg-light border">
            <div class="card-body">
                <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-info-circle text-info mr-1"></i> Hirarki Penentuan Margin:</h6>
                <ol class="pl-3 mb-0 text-sm text-secondary">
                    <li class="mb-1"><b>Input Manual di Faktur</b> (Prioritas 1)</li>
                    <li class="mb-1"><b>Margin Khusus Produk</b> (Prioritas 2)</li>
                    <li class="mb-1"><b>Margin Default Kategori</b> (Prioritas 3)</li>
                    <li><b>Margin Default Apotek ({{ \App\Models\Setting::get('default_margin', 20) }}%)</b> (Prioritas 4)</li>
                </ol>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Kategori & Margin -->
    <div class="col-lg-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-tags text-primary mr-1"></i> Daftar Kategori & Margin Aktif
                </h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Nama Kategori</th>
                            <th>Margin Kategori</th>
                            <th>Jumlah Produk</th>
                            <th>Keterangan</th>
                            <th style="width: 120px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $index => $category)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <span class="font-weight-bold text-dark">{{ $category->name }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-soft-success font-weight-bold px-2 py-1" style="font-size: 0.95rem;">
                                        <i class="fas fa-percentage mr-1"></i> {{ number_format($category->default_margin, 2) }}%
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-secondary">{{ $category->products_count }} Produk</span>
                                </td>
                                <td>
                                    <small class="text-muted">{{ $category->description ?? '-' }}</small>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#editCategoryModal{{ $category->id }}" title="Edit Kategori">
                                        <i class="fas fa-edit"></i>
                                    </button>

                                    <form action="{{ route('categories.destroy', $category->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori {{ $category->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>

                                    <!-- Edit Modal -->
                                    <div class="modal fade text-left" id="editCategoryModal{{ $category->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header bg-info text-white">
                                                    <h5 class="modal-title font-weight-bold"><i class="fas fa-edit mr-1"></i> Edit Kategori & Margin</h5>
                                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <form action="{{ route('categories.update', $category->id) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-body">
                                                        <div class="form-group">
                                                            <label class="font-weight-bold">Nama Kategori</label>
                                                            <input type="text" name="name" class="form-control" value="{{ $category->name }}" required>
                                                        </div>
                                                        <div class="form-group">
                                                            <label class="font-weight-bold">Default Margin Keuntungan (%)</label>
                                                            <div class="input-group">
                                                                <input type="number" step="0.01" min="0" max="1000" name="default_margin" class="form-control font-weight-bold text-success" value="{{ $category->default_margin }}" required>
                                                                <div class="input-group-append">
                                                                    <span class="input-group-text">%</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="form-group">
                                                            <label class="font-weight-bold">Keterangan</label>
                                                            <textarea name="description" rows="2" class="form-control">{{ $category->description }}</textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light">
                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                                        <button type="submit" class="btn btn-info"><i class="fas fa-save mr-1"></i> Update Kategori</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada data kategori obat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
