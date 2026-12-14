@extends('layouts.app')

@section('title', 'Pengaturan Apotek & Margin Global')
@section('page_header', 'Pengaturan Sistem Apotek & Margin Default')

@section('breadcrumb')
    <li class="breadcrumb-item active">Pengaturan</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card card-outline card-success shadow-sm">
                <div class="card-header bg-light">
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-sliders-h text-success mr-1"></i> Konfigurasi Apotek & Kebijakan Margin
                    </h3>
                </div>

                <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <h5 class="text-dark font-weight-bold mb-3"><i class="fas fa-clinic-medical text-success mr-1"></i>
                            Profil Apotek & Legalitas</h5>

                        <!-- Section Logo Apotek -->
                        <div class="row bg-light p-3 rounded mb-4 border align-items-center">
                            <div class="col-md-3 text-center mb-3 mb-md-0">
                                <div class="p-2 bg-white border rounded d-inline-block shadow-sm">
                                    <img id="logoPreview" src="{{ asset($pharmacyLogo) }}" alt="Logo Apotek"
                                        style="max-height: 90px; max-width: 180px; object-fit: contain;">
                                </div>
                                <small class="d-block text-muted mt-1">Preview Logo Saat Ini</small>
                            </div>
                            <div class="col-md-9">
                                <label for="pharmacy_logo" class="font-weight-bold text-dark">Upload Logo Apotek
                                    Baru</label>
                                <div class="custom-file mb-2">
                                    <input type="file" class="custom-file-input" id="pharmacy_logo" name="pharmacy_logo"
                                        accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                        onchange="previewSelectedLogo(this)">
                                    <label class="custom-file-label" for="pharmacy_logo" id="logoFileLabel">Pilih file logo
                                        (PNG, JPG, WEBP, SVG max 2MB)...</label>
                                </div>
                                <small class="form-text text-muted mb-2">
                                    <i class="fas fa-info-circle text-info mr-1"></i> Logo ini akan ditampilkan di Halaman
                                    Login dan Sidebar Navigasi Sistem.
                                </small>
                                @if($pharmacyLogo !== 'img/logo.png')
                                    <div class="custom-control custom-checkbox mt-1">
                                        <input type="checkbox" class="custom-control-input" id="remove_logo" name="remove_logo"
                                            value="1">
                                        <label class="custom-control-label text-danger font-weight-bold" for="remove_logo">
                                            <i class="fas fa-trash-alt mr-1"></i> Hapus Logo Custom & Kembalikan ke Logo Default
                                            Sistem
                                        </label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="pharmacy_name" class="font-weight-bold">Nama Apotek <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="pharmacy_name" id="pharmacy_name" class="form-control"
                                    value="{{ old('pharmacy_name', $pharmacyName) }}" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="pharmacy_phone" class="font-weight-bold">No. Telepon / WhatsApp</label>
                                <input type="text" name="pharmacy_phone" id="pharmacy_phone" class="form-control"
                                    value="{{ old('pharmacy_phone', $pharmacyPhone) }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="pharmacy_address" class="font-weight-bold">Alamat Lengkap Apotek</label>
                            <textarea name="pharmacy_address" id="pharmacy_address" rows="2"
                                class="form-control">{{ old('pharmacy_address', $pharmacyAddress) }}</textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label for="sia_number" class="font-weight-bold">Nomor SIA (Surat Izin Apotek)</label>
                                <input type="text" name="sia_number" id="sia_number" class="form-control"
                                    value="{{ old('sia_number', $siaNumber) }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="sipa_number" class="font-weight-bold">Nomor SIPA</label>
                                <input type="text" name="sipa_number" id="sipa_number" class="form-control"
                                    value="{{ old('sipa_number', $sipaNumber) }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="pharmacist_name" class="font-weight-bold">Apoteker Pengelola Apotek
                                    (APA)</label>
                                <input type="text" name="pharmacist_name" id="pharmacist_name" class="form-control"
                                    value="{{ old('pharmacist_name', $pharmacistName) }}">
                            </div>
                        </div>

                        <hr>
                        <h5 class="text-dark font-weight-bold mb-3"><i class="fas fa-percentage text-warning mr-1"></i>
                            Kebijakan Margin Keuntungan & Pajak</h5>

                        <div class="row">
                            <!-- Margin Default Apotek -->
                            <div class="col-md-6 form-group">
                                <label for="default_margin" class="font-weight-bold">Margin Keuntungan Default Apotek (%)
                                    <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.1" min="0" max="1000" name="default_margin"
                                        id="default_margin" class="form-control font-weight-bold text-success"
                                        value="{{ old('default_margin', $defaultMargin) }}" required>
                                    <div class="input-group-append"><span class="input-group-text font-weight-bold">%</span>
                                    </div>
                                </div>
                                <small class="form-text text-muted">Akan digunakan otomatis saat obat/kategori tidak
                                    memiliki margin khusus.</small>
                            </div>

                            <!-- Default PPN -->
                            <div class="col-md-6 form-group">
                                <label for="default_tax_percent" class="font-weight-bold">Default PPN Faktur Pembelian
                                    (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.1" min="0" max="100" name="default_tax_percent"
                                        id="default_tax_percent" class="form-control"
                                        value="{{ old('default_tax_percent', $defaultTaxPercent) }}">
                                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                                </div>
                                <small class="form-text text-muted">Contoh: 11% untuk PPN distributor resmi atau 0% jika
                                    non-PKP.</small>
                            </div>
                        </div>

                        <!-- Aturan Pembulatan Harga Jual Otomatis -->
                        <div class="row">
                            <div class="col-md-12 form-group">
                                <label for="selling_price_rounding" class="font-weight-bold text-dark">
                                    <i class="fas fa-coins text-warning mr-1"></i> Aturan Pembulatan Harga Jual Otomatis (Rp)
                                    <span class="text-danger">*</span>
                                </label>
                                <select name="selling_price_rounding" id="selling_price_rounding" class="form-control font-weight-bold" style="font-size: 0.95rem;" required>
                                    <option value="500" {{ old('selling_price_rounding', $sellingPriceRounding) == 500 ? 'selected' : '' }}>
                                        Rp 500 &mdash; Bulatkan ke atas ke kelipatan Rp 500 (Rekomendasi Apotek, misal: 40.321 &rarr; 40.500)
                                    </option>
                                    <option value="1000" {{ old('selling_price_rounding', $sellingPriceRounding) == 1000 ? 'selected' : '' }}>
                                        Rp 1.000 &mdash; Bulatkan ke atas ke kelipatan Rp 1.000 (misal: 40.321 &rarr; 41.000)
                                    </option>
                                    <option value="100" {{ old('selling_price_rounding', $sellingPriceRounding) == 100 ? 'selected' : '' }}>
                                        Rp 100 &mdash; Bulatkan ke atas ke kelipatan Rp 100 (misal: 40.321 &rarr; 40.400)
                                    </option>
                                    <option value="50" {{ old('selling_price_rounding', $sellingPriceRounding) == 50 ? 'selected' : '' }}>
                                        Rp 50 &mdash; Bulatkan ke atas ke kelipatan Rp 50 (misal: 40.321 &rarr; 40.350)
                                    </option>
                                    <option value="0" {{ old('selling_price_rounding', $sellingPriceRounding) == 0 ? 'selected' : '' }}>
                                        0 &mdash; Tanpa Pembulatan / Nilai Eksak (misal: 40.321)
                                    </option>
                                </select>
                                <small class="form-text text-muted">
                                    Otomatis diterapkan saat sistem menghitung harga jual dari HPP + Margin di menu <b>Input Faktur Pembelian</b> dan <b>Master Obat</b> untuk mempermudah uang kembalian (susuk) di kasir.
                                </small>
                            </div>
                        </div>
                        <hr>
                        <h5 class="text-dark font-weight-bold mb-3"><i class="fas fa-print text-primary mr-1"></i>
                            Pengaturan Printer Kasir Struk Termal</h5>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="printer_name" class="font-weight-bold">Nama Target Printer Struk Kasir</label>
                                <input type="text" name="printer_name" id="printer_name"
                                    class="form-control font-weight-bold text-dark"
                                    value="{{ old('printer_name', $printerName) }}" placeholder="Contoh: POS-58">
                                <small class="form-text text-muted">Perangkat printer termal yang digunakan untuk cetak
                                    struk penjualan (Default: <b>POS-58</b>).</small>
                            </div>

                            <div class="col-md-6 form-group">
                                <label for="printer_paper_width" class="font-weight-bold">Ukuran Lebar Kertas Struk</label>
                                <select name="printer_paper_width" id="printer_paper_width"
                                    class="form-control font-weight-bold">
                                    <option value="58mm" {{ old('printer_paper_width', $printerPaperWidth) === '58mm' ? 'selected' : '' }}>58mm (POS-58 Standard Struk Kertas Kecil)</option>
                                    <option value="80mm" {{ old('printer_paper_width', $printerPaperWidth) === '80mm' ? 'selected' : '' }}>80mm (POS-80 Kertas Termal Besar)</option>
                                </select>
                                <small class="form-text text-muted">Ukuran lebar gulungan kertas termal kasir
                                    apotek.</small>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-light text-right">
                        <button type="submit" class="btn btn-emerald btn-lg px-4 font-weight-bold">
                            <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function previewSelectedLogo(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const reader = new FileReader();
                reader.onload = function (e) {
                    $('#logoPreview').attr('src', e.target.result);
                }
                reader.readAsDataURL(file);
                $('#logoFileLabel').text(file.name);
            }
        }
    </script>
@endpush