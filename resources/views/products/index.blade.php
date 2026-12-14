@extends('layouts.app')

@section('title', 'Master Obat & Margin Produk')
@section('page_header', 'Master Data Obat & Pengaturan Margin Produk')

@section('breadcrumb')
    <li class="breadcrumb-item active">Master Obat</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-pills text-primary mr-1"></i> Katalog Obat & Persediaan Apotek
                        </h3>
                        <div>
                            <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary btn-sm mr-1">
                                <i class="fas fa-tags mr-1"></i> Margin Kategori
                            </a>
                            <a href="{{ route('products.export') }}" class="btn btn-outline-success btn-sm mr-1">
                                <i class="fas fa-file-excel mr-1"></i> Export Excel
                            </a>
                            @if(auth()->user()->isManager())
                                <button type="button" class="btn btn-outline-primary btn-sm mr-1" data-toggle="modal"
                                    data-target="#importExcelModal">
                                    <i class="fas fa-file-import mr-1"></i> Import Excel
                                </button>
                                <a href="{{ route('products.create') }}" class="btn btn-emerald btn-sm">
                                    <i class="fas fa-plus-circle mr-1"></i> Tambah Master Obat
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Filter & Search Box -->
                <div class="card-body border-bottom bg-light py-3">
                    <form action="{{ route('products.index') }}" method="GET" class="row align-items-center">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <div class="input-group">
                                <input type="text" name="search" class="form-control form-control-sm"
                                    placeholder="Cari Kode, Barcode, atau Nama Obat..." value="{{ request('search') }}">
                                <div class="input-group-append">
                                    <button class="btn btn-sm btn-primary" type="submit"><i
                                            class="fas fa-search"></i></button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3 mb-2 mb-md-0">
                            <select name="category_id" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">-- Semua Kategori --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }} (Margin: {{ $cat->default_margin }}%)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 mb-2 mb-md-0">
                            <select name="product_type" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">-- Semua Tipe --</option>
                                <option value="regular" {{ request('product_type') == 'regular' ? 'selected' : '' }}>Reguler
                                    (Biasa)</option>
                                <option value="consignment" {{ request('product_type') == 'consignment' ? 'selected' : '' }}>
                                    Konsinyasi (Penitipan)</option>
                            </select>
                        </div>

                        <div class="col-md-3 mb-2 mb-md-0">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="low_stock" name="low_stock"
                                    value="1" {{ request()->boolean('low_stock') ? 'checked' : '' }}
                                    onchange="this.form.submit()">
                                <label class="custom-control-label text-danger font-weight-bold" for="low_stock">Hanya Stok
                                    Menipis &le; Min</label>
                            </div>
                        </div>

                        <div class="col-md-2 text-md-right">
                            @if(request()->hasAny(['search', 'category_id', 'product_type', 'low_stock']))
                                <a href="{{ route('products.index') }}" class="btn btn-sm btn-secondary">
                                    <i class="fas fa-undo mr-1"></i> Reset
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- Product Table -->
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped table-valign-middle">
                        <thead>
                            <tr>
                                <th>Kode & Barcode</th>
                                <th>Nama Obat / Produk</th>
                                <th>Kategori & Satuan</th>
                                <th class="text-right">HPP Terakhir</th>
                                <th class="text-center">Margin Efektif</th>
                                <th class="text-right">Harga Jual</th>
                                <th class="text-center">Stok</th>
                                <th style="width: 140px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $prod)
                                <tr>
                                    <td>
                                        <span class="font-weight-bold text-dark d-block"><code>{{ $prod->code }}</code></span>
                                        @if($prod->barcode)
                                            <small class="text-muted"><i class="fas fa-barcode mr-1"></i>
                                                {{ $prod->barcode }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('products.show', $prod->id) }}" class="font-weight-bold text-dark">
                                            {{ $prod->name }}
                                        </a>
                                        @if($prod->is_consignment)
                                            <span class="badge badge-info ml-1" title="Barang Konsinyasi / Penitipan PBF">
                                                <i class="fas fa-handshake mr-1"></i> Konsinyasi
                                            </span>
                                            @if($prod->consignorPbf)
                                                <small class="d-block text-primary"><i class="fas fa-building mr-1"></i> Penitip:
                                                    {{ $prod->consignorPbf->name }}</small>
                                            @endif
                                        @endif
                                        @if($prod->batches->count() > 0)
                                            <small class="d-block text-muted">{{ $prod->batches->count() }} Batch Terdaftar</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-light border">{{ $prod->category?->name ?? 'Umum' }}</span>
                                        <small class="d-block text-muted">{{ $prod->unit?->name ?? 'Pcs' }}</small>
                                    </td>
                                    <td class="text-right font-weight-bold text-secondary">
                                        Rp {{ number_format($prod->last_hpp, 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <button type="button"
                                            class="btn btn-xs {{ $prod->custom_margin ? 'btn-success' : 'btn-outline-success' }}"
                                            data-toggle="modal" data-target="#marginModal{{ $prod->id }}"
                                            title="Klik untuk ubah margin obat ini">
                                            <i class="fas fa-percentage mr-1"></i>
                                            {{ number_format($prod->effective_margin, 1) }}%
                                            @if($prod->custom_margin)
                                                <i class="fas fa-star ml-1 text-warning" title="Margin Khusus Produk"></i>
                                            @endif
                                        </button>
                                    </td>
                                    <td class="text-right">
                                        <span class="font-weight-bold text-success d-block">
                                            Rp {{ number_format($prod->selling_price, 0, ',', '.') }}
                                        </span>
                                        <small class="d-block text-primary font-weight-bold" title="Harga Turis / Bule / WNA">
                                            <i class="fas fa-globe mr-1"></i> Rp {{ number_format($prod->effective_foreigner_price, 0, ',', '.') }}
                                        </small>
                                    </td>
                                    <td class="text-center">
                                        @if($prod->current_stock <= $prod->min_stock)
                                            <span class="badge badge-danger p-2"
                                                title="Stok kritis &le; minimum {{ $prod->min_stock }}">
                                                <i class="fas fa-exclamation-triangle mr-1"></i> {{ $prod->current_stock }} {{ $prod->unit?->short_name }}
                                            </span>
                                        @else
                                            <span class="badge badge-soft-success p-2">
                                                {{ $prod->current_stock }} {{ $prod->unit?->short_name }}
                                            </span>
                                        @endif
                                        @if(count($prod->available_units) > 1)
                                            <small class="d-block text-teal mt-1 font-weight-bold" style="font-size: 0.72rem;">
                                                {{ $prod->formatted_stock_breakdown }}
                                            </small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('products.show', $prod->id) }}" class="btn btn-light border"
                                                title="Lihat Detail & Batch">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('products.edit', $prod->id) }}" class="btn btn-info"
                                                title="Edit Produk">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('products.destroy', $prod->id) }}" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Hapus master obat {{ $prod->name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger" title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>

                                        <!-- Quick Margin Edit Modal -->
                                        <div class="modal fade text-left" id="marginModal{{ $prod->id }}" tabindex="-1"
                                            role="dialog" aria-hidden="true">
                                            <div class="modal-dialog" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-success text-white">
                                                        <h5 class="modal-title font-weight-bold"><i
                                                                class="fas fa-percentage mr-1"></i> Edit Margin:
                                                            {{ $prod->name }}
                                                        </h5>
                                                        <button type="button" class="close text-white" data-dismiss="modal"
                                                            aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button>
                                                    </div>
                                                    <form action="{{ route('products.update-margin', $prod->id) }}"
                                                        method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <div class="modal-body">
                                                            <div class="bg-light p-3 rounded mb-3">
                                                                <div class="d-flex justify-content-between mb-1 text-sm">
                                                                    <span class="text-muted">HPP Terakhir:</span>
                                                                    <span class="font-weight-bold">Rp
                                                                        {{ number_format($prod->last_hpp, 0, ',', '.') }}</span>
                                                                </div>
                                                                <div class="d-flex justify-content-between mb-1 text-sm">
                                                                    <span class="text-muted">Margin Default Kategori
                                                                        ({{ $prod->category?->name ?? 'Umum' }}):</span>
                                                                    <span>{{ $prod->category?->default_margin ?? $defaultApotekMargin }}%</span>
                                                                </div>
                                                                <div class="d-flex justify-content-between text-sm">
                                                                    <span class="text-muted">Margin Default Apotek:</span>
                                                                    <span>{{ $defaultApotekMargin }}%</span>
                                                                </div>
                                                            </div>

                                                            <div class="form-group">
                                                                <label class="font-weight-bold">Margin Khusus Produk (%)</label>
                                                                <div class="input-group">
                                                                    <input type="number" step="0.01" min="0" max="1000"
                                                                        name="custom_margin"
                                                                        class="form-control font-weight-bold text-success"
                                                                        value="{{ $prod->custom_margin }}"
                                                                        placeholder="Kosongkan jika mengikuti margin kategori ({{ $prod->category?->default_margin ?? $defaultApotekMargin }}%)">
                                                                    <div class="input-group-append">
                                                                        <span class="input-group-text font-weight-bold">%</span>
                                                                    </div>
                                                                </div>
                                                                <small class="form-text text-muted">Jika diisi, margin khusus
                                                                    ini akan menggantikan margin kategori untuk obat
                                                                    ini.</small>
                                                            </div>

                                                            <div class="custom-control custom-checkbox mt-3">
                                                                <input type="checkbox" class="custom-control-input"
                                                                    id="recalc{{ $prod->id }}" name="recalculate_selling_price"
                                                                    value="1" checked>
                                                                <label class="custom-control-label"
                                                                    for="recalc{{ $prod->id }}">Otomatis hitung ulang harga jual
                                                                    berdasarkan HPP terakhir</label>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-secondary"
                                                                data-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-success"><i
                                                                    class="fas fa-save mr-1"></i> Simpan Margin</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fas fa-pills fa-3x mb-3 text-secondary"></i>
                                        <p>Belum ada produk obat dalam database.</p>
                                        <a href="{{ route('products.create') }}" class="btn btn-sm btn-emerald">
                                            <i class="fas fa-plus-circle mr-1"></i> Tambah Master Obat
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($products->hasPages())
                    <div class="card-footer clearfix bg-white">
                        {{ $products->links('pagination::bootstrap-4') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal Import Excel Katalog Obat -->
    <div class="modal fade" id="importExcelModal" tabindex="-1" role="dialog" aria-labelledby="importExcelModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold" id="importExcelModalLabel">
                        <i class="fas fa-file-import mr-1"></i> Import Katalog Obat dari File Excel / CSV
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('products.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-info border shadow-sm mb-3">
                            <h5><i class="icon fas fa-info-circle"></i> Panduan Format File Import Excel / CSV:</h5>
                            <ul class="mb-1 pl-3 text-sm">
                                <li>File harus berformat <b>.csv</b> atau <b>.xlsx / .xls</b>.</li>
                                <li>Gunakan template resmi agar header kolom sesuai secara otomatis.</li>
                                <li>Jika <b>Kode Obat</b> atau <b>Nama Obat</b> sudah ada di sistem, data obat tersebut akan
                                    <b>di-update</b>. Jika belum ada, obat baru akan <b>ditambahkan</b>.
                                </li>
                                <li>Kategori & Satuan akan otomatis dibuatkan jika belum ada di database.</li>
                            </ul>
                            <div class="mt-2 text-right">
                                <a href="{{ route('products.download-template') }}"
                                    class="btn btn-sm btn-light border font-weight-bold text-dark shadow-sm">
                                    <i class="fas fa-file-excel text-success mr-1"></i> Download Template Import (.XLSX)
                                </a>
                            </div>
                        </div>

                        <!-- Info Referensi Kategori & Satuan Terdaftar -->
                        <div class="card card-outline card-secondary bg-light mb-3">
                            <div class="card-body p-2 text-sm">
                                <div class="mb-1">
                                    <strong class="text-dark"><i class="fas fa-tags text-primary mr-1"></i> Kategori
                                        Terdaftar:</strong>
                                    @if(isset($categories) && count($categories) > 0)
                                        @foreach($categories as $cat)
                                            <span class="badge badge-light border mr-1">{{ $cat->name }}</span>
                                        @endforeach
                                    @else
                                        <span class="text-muted">(Belum ada - akan otomatis dibuat saat import)</span>
                                    @endif
                                </div>
                                <div>
                                    <strong class="text-dark"><i class="fas fa-box text-success mr-1"></i> Satuan
                                        Terdaftar:</strong>
                                    @if(isset($units) && count($units) > 0)
                                        @foreach($units as $u)
                                            <span class="badge badge-light border mr-1">{{ $u->name }} ({{ $u->short_name }})</span>
                                        @endforeach
                                    @else
                                        <span class="text-muted">(Belum ada - akan otomatis dibuat saat import)</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="file" class="font-weight-bold">Pilih File Excel / CSV Katalog Obat <span
                                    class="text-danger">*</span></label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input" id="file" name="file"
                                    accept=".csv, .xlsx, .xls, .txt" required
                                    onchange="$(this).next('.custom-file-label').html(this.files[0].name)">
                                <label class="custom-file-label" for="file">Pilih file .csv / .xlsx...</label>
                            </div>
                            <small class="form-text text-muted">Maksimal ukuran file: 10 MB</small>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary font-weight-bold">
                            <i class="fas fa-upload mr-1"></i> Upload & Proses Import Katalog
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection