@extends('layouts.app')

@section('title', 'Mulai Sesi Stok Opname Baru')
@section('page_header', 'Mulai Sesi Stok Opname Baru')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stock-opnames.index') }}">Stok Opname</a></li>
    <li class="breadcrumb-item active">Sesi Baru</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="card card-outline card-teal shadow-sm">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-clipboard-check text-teal mr-1"></i> Inisialisasi Sesi Stok Opname
                    </h3>
                </div>

                <form action="{{ route('stock-opnames.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <!-- Alert Information -->
                        <div class="alert alert-light border text-muted mb-4 py-2">
                            <i class="fas fa-info-circle text-teal mr-1"></i>
                            <b>Cara Kerja Sesi Opname:</b> Saat sesi dimulai, sistem akan mengambil foto (<i>snapshot</i>) stok tercatat saat ini untuk setiap obat dalam lingkup yang dipilih. Anda dapat mencetak lembar kerja fisik, mencatat hitungan di rak obat, lalu memasukkan hasilnya ke sistem untuk penyesuaian stok.
                        </div>

                        <div class="row">
                            <!-- Nomor Opname Preview -->
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold text-muted">Nomor Sesi Opname (Otomatis)</label>
                                <input type="text" class="form-control font-weight-bold bg-light" value="{{ $previewNumber }}" readonly>
                                <small class="form-text text-muted">Kode identifikasi unik untuk sesi opname ini.</small>
                            </div>

                            <!-- Tanggal Opname -->
                            <div class="col-md-6 form-group">
                                <label for="opname_date" class="font-weight-bold">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                                <input type="date" name="opname_date" id="opname_date" class="form-control font-weight-bold"
                                    value="{{ old('opname_date', date('Y-m-d')) }}" required>
                            </div>
                        </div>

                        <!-- Lingkup Stok Opname -->
                        <div class="form-group mb-4">
                            <label class="font-weight-bold d-block mb-2">Pilih Lingkup Obat yang Diperiksa <span class="text-danger">*</span></label>
                            
                            <div class="card border bg-light p-3 mb-2">
                                <div class="custom-control custom-radio mb-2">
                                    <input type="radio" id="scope_all" name="scope_type" value="all" class="custom-control-input"
                                        {{ old('scope_type', 'all') === 'all' ? 'checked' : '' }} onchange="handleScopeChange()">
                                    <label class="custom-control-label font-weight-bold text-dark" for="scope_all">
                                        <i class="fas fa-boxes mr-1 text-teal"></i> Semua Obat Aktif (Full Stocktake)
                                    </label>
                                    <small class="d-block text-muted ml-4">Memeriksa seluruh katalog obat aktif yang ada di apotek.</small>
                                </div>

                                <div class="custom-control custom-radio mb-2">
                                    <input type="radio" id="scope_category" name="scope_type" value="category" class="custom-control-input"
                                        {{ old('scope_type') === 'category' ? 'checked' : '' }} onchange="handleScopeChange()">
                                    <label class="custom-control-label font-weight-bold text-dark" for="scope_category">
                                        <i class="fas fa-tags mr-1 text-info"></i> Berdasarkan Kategori Tertentu
                                    </label>
                                    <small class="d-block text-muted ml-4">Memeriksa obat-obatan dalam kategori tertentu (misal: Obat Bebas, Antibiotik, Sirup).</small>
                                </div>

                                <div class="custom-control custom-radio">
                                    <input type="radio" id="scope_custom" name="scope_type" value="custom" class="custom-control-input"
                                        {{ old('scope_type') === 'custom' ? 'checked' : '' }} onchange="handleScopeChange()">
                                    <label class="custom-control-label font-weight-bold text-dark" for="scope_custom">
                                        <i class="fas fa-list-check mr-1 text-warning"></i> Pilih Obat Tertentu (Parsial)
                                    </label>
                                    <small class="d-block text-muted ml-4">Pilih beberapa obat secara spesifik yang ingin diopname.</small>
                                </div>
                            </div>
                        </div>

                        <!-- Kategori Dropdown (Tampil jika scope_category dipilih) -->
                        <div class="form-group mb-3" id="categoryGroup" style="display: none;">
                            <label for="category_id" class="font-weight-bold">Pilih Kategori Obat</label>
                            <select name="category_id" id="category_id" class="form-control select2">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Manual Product Multi-Select (Tampil jika scope_custom dipilih) -->
                        <div class="form-group mb-3" id="productsGroup" style="display: none;">
                            <label for="product_ids" class="font-weight-bold">Pilih Obat yang Akan Diperiksa</label>
                            <select name="product_ids[]" id="product_ids" class="form-control select2" multiple="multiple" data-placeholder="Pilih satu atau beberapa obat...">
                                @foreach($products as $prod)
                                    <option value="{{ $prod->id }}" {{ is_array(old('product_ids')) && in_array($prod->id, old('product_ids')) ? 'selected' : '' }}>
                                        [{{ $prod->code }}] {{ $prod->name }} (Stok: {{ $prod->current_stock }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Catatan / Keterangan Sesi -->
                        <div class="form-group">
                            <label for="notes" class="font-weight-bold">Catatan Sesi Stok Opname</label>
                            <textarea name="notes" id="notes" rows="2" class="form-control"
                                placeholder="Contoh: Stok opname rutin akhir bulan September, Opname lemari etalase depan...">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    <div class="card-footer bg-light d-flex justify-content-between">
                        <a href="{{ route('stock-opnames.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left mr-1"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-emerald font-weight-bold px-4 shadow-sm">
                            <i class="fas fa-play-circle mr-1"></i> Mulai Sesi & Buat Snapshot
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function handleScopeChange() {
            const scope = $('input[name="scope_type"]:checked').val();
            if (scope === 'category') {
                $('#categoryGroup').slideDown();
                $('#productsGroup').slideUp();
                $('#product_ids').val(null).trigger('change');
            } else if (scope === 'custom') {
                $('#categoryGroup').slideUp();
                $('#productsGroup').slideDown();
                $('#category_id').val('').trigger('change');
            } else {
                $('#categoryGroup').slideUp();
                $('#productsGroup').slideUp();
                $('#category_id').val('').trigger('change');
                $('#product_ids').val(null).trigger('change');
            }
        }

        $(document).ready(function() {
            handleScopeChange();
        });
    </script>
@endpush
