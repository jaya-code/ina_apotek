@extends('layouts.app')

@section('title', 'Tambah Master Obat')
@section('page_header', 'Tambah Master Obat / Produk')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Master Obat</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-plus-circle text-success mr-1"></i> Form Input Master Obat Baru
                    </h3>
                </div>

                <form action="{{ route('products.store') }}" method="POST" id="productForm">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <!-- Kode Produk -->
                            <div class="col-md-4 form-group">
                                <label for="code" class="font-weight-bold">Kode Obat <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="code" id="code"
                                    class="form-control @error('code') is-invalid @enderror"
                                    value="{{ old('code', $defaultCode) }}" required>
                                @error('code') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>

                            <!-- Barcode -->
                            <div class="col-md-4 form-group">
                                <label for="barcode" class="font-weight-bold">Barcode / SKU</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text"><i
                                                class="fas fa-barcode"></i></span></div>
                                    <input type="text" name="barcode" id="barcode" class="form-control"
                                        value="{{ old('barcode') }}" placeholder="Scan atau ketik barcode">
                                </div>
                            </div>

                            <!-- Nama Produk -->
                            <div class="col-md-4 form-group">
                                <label for="name" class="font-weight-bold">Nama Obat / Produk <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="name" id="name"
                                    class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}"
                                    placeholder="Contoh: Paracetamol 500mg Strip" required>
                                @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Kategori -->
                            <div class="col-md-4 form-group">
                                <label for="category_id" class="font-weight-bold">Kategori Obat</label>
                                <select name="category_id" id="category_id" class="form-control select2"
                                    onchange="updateMarginFromCategory()">
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" data-margin="{{ $cat->default_margin }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                            {{ $cat->name }} (Default Margin: {{ $cat->default_margin }}%)
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Satuan -->
                            <div class="col-md-4 form-group">
                                <label for="unit_id" class="font-weight-bold">Satuan Terkecil / Jual</label>
                                <select name="unit_id" id="unit_id" class="form-control select2">
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($units as $unit)
                                        <option value="{{ $unit->id }}" {{ old('unit_id') == $unit->id ? 'selected' : '' }}>
                                            {{ $unit->name }} ({{ $unit->short_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Min Stok Alert -->
                            <div class="col-md-4 form-group">
                                <label for="min_stock" class="font-weight-bold">Minimum Stok Alert <span
                                        class="text-danger">*</span></label>
                                <input type="number" min="0" name="min_stock" id="min_stock" class="form-control"
                                    value="{{ old('min_stock', 5) }}" required>
                                <small class="form-text text-muted">Sistem akan memberi peringatan jika stok &le; angka
                                    ini.</small>
                            </div>
                        </div>

                        <!-- Status Konsinyasi -->
                        <div class="row bg-light p-3 rounded mb-3 border">
                            <div class="col-md-6 form-group mb-md-0">
                                <div class="custom-control custom-switch mt-2">
                                    <input type="checkbox" class="custom-control-input" id="is_consignment"
                                        name="is_consignment" value="1" {{ old('is_consignment') ? 'checked' : '' }}
                                        onchange="toggleConsignorPbf()">
                                    <label class="custom-control-label font-weight-bold text-info" for="is_consignment">
                                        <i class="fas fa-handshake mr-1"></i> Produk Konsinyasi (Titipan PBF)
                                    </label>
                                </div>
                                <small class="form-text text-muted">Centang jika produk ini merupakan barang konsinyasi /
                                    titipan dari PBF.</small>
                            </div>
                            <div class="col-md-6 form-group mb-0" id="consignor_pbf_wrapper"
                                style="display: {{ old('is_consignment') ? 'block' : 'none' }};">
                                <label for="consignor_pbf_id" class="font-weight-bold text-dark">Supplier / PBF Penitip
                                    Konsinyasi</label>
                                <select name="consignor_pbf_id" id="consignor_pbf_id" class="form-control select2">
                                    <option value="">-- Pilih PBF Penitip --</option>
                                    @foreach($pbfs as $pbf)
                                        <option value="{{ $pbf->id }}" {{ old('consignor_pbf_id') == $pbf->id ? 'selected' : '' }}>
                                            {{ $pbf->name }} ({{ $pbf->code }})
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Pilih PBF pemilik barang konsinyasi ini.</small>
                            </div>
                        </div>

                        <!-- Konversi Satuan & Kemasan Bertingkat Card -->
                        <div class="card card-outline card-teal shadow-none border mb-4">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                                <h6 class="font-weight-bold text-teal mb-0">
                                    <i class="fas fa-layer-group mr-1"></i> Konversi Satuan & Kemasan Bertingkat (Multi-Satuan)
                                </h6>
                                <button type="button" class="btn btn-xs btn-outline-teal font-weight-bold" onclick="addMultiUnitRow()">
                                    <i class="fas fa-plus mr-1"></i> Tambah Satuan Kemasan
                                </button>
                            </div>
                            <div class="card-body p-3">
                                <div class="alert alert-light border text-xs text-muted mb-3 py-2">
                                    <i class="fas fa-info-circle text-teal mr-1"></i>
                                    <b>Sistem Multi-Satuan:</b> Satuan terkecil (dasar) dipilih pada dropdown di atas (misal <code>Tablet</code>). Anda dapat menambahkan satuan kemasan lebih besar di bawah ini (misal: <code>Strip</code> isi 10 Tablet, <code>Dus</code> isi 100 Tablet). Sistem akan otomatis mengonversi stok masuk dan keluar ke satuan terkecil.
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered mb-0" id="multiUnitsTable">
                                        <thead class="bg-light text-dark font-weight-bold">
                                            <tr>
                                                <th style="width: 25%;">Satuan Kemasan Lebih Besar</th>
                                                <th style="width: 22%;">Barcode Kemasan</th>
                                                <th style="width: 20%;">Isi (Rasio Konversi)</th>
                                                <th style="width: 15%;">Harga Reguler (Rp)</th>
                                                <th style="width: 14%;">Harga Bule (Rp)</th>
                                                <th style="width: 4%;" class="text-center"><i class="fas fa-trash text-muted"></i></th>
                                            </tr>
                                        </thead>
                                        <tbody id="multiUnitsBody">
                                            <!-- Dynamic Rows -->
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-left mt-2">
                                    <button type="button" class="btn btn-xs btn-link text-teal p-0 font-weight-bold" onclick="addMultiUnitRow()">
                                        <i class="fas fa-plus-circle mr-1"></i> Tambah Satuan Tingkat Lainnya
                                    </button>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h5 class="text-dark font-weight-bold mb-3"><i class="fas fa-calculator text-success mr-1"></i>
                            Skema Kalkulasi Margin & Harga Satuan Terkecil</h5>

                        <div class="row">
                            <!-- HPP Terakhir -->
                            <div class="col-md-3 form-group">
                                <label for="last_hpp" class="font-weight-bold">HPP Awal (Rp)</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                    <input type="number" step="0.01" min="0" name="last_hpp" id="last_hpp"
                                        class="form-control font-weight-bold" value="{{ old('last_hpp', 0) }}"
                                        oninput="calculateSellingPrice()">
                                </div>
                                <small class="form-text text-muted">Diupdate otomatis saat ada faktur.</small>
                            </div>

                            <!-- Custom Margin -->
                            <div class="col-md-3 form-group">
                                <label for="custom_margin" class="font-weight-bold">Margin Reguler (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" max="1000" name="custom_margin"
                                        id="custom_margin" class="form-control font-weight-bold text-success"
                                        value="{{ old('custom_margin') }}" placeholder="Contoh: 25"
                                        oninput="calculateSellingPrice()">
                                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-1">
                                    <small class="form-text text-muted mb-0" id="marginHint">Default: {{ $defaultApotekMargin }}%.</small>
                                    <span class="badge badge-light border text-success font-weight-bold py-1 px-2" id="nominalMarginBadge" title="Nominal Margin (Keuntungan Kotor per Satuan)">
                                        <i class="fas fa-coins text-warning mr-1"></i> <span id="nominalMarginText">Rp 0</span>
                                    </span>
                                </div>
                            </div>

                            <!-- Harga Jual Reguler -->
                            <div class="col-md-3 form-group">
                                <label for="selling_price" class="font-weight-bold">Harga Jual Reguler (Rp)</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                    <input type="number" step="0.01" min="0" name="selling_price" id="selling_price"
                                        class="form-control font-weight-bold text-success"
                                        value="{{ old('selling_price', 0) }}"
                                        oninput="calculateMarginFromSellingPrice()">
                                </div>
                                <small class="form-text text-muted">Untuk pasien lokal / umum.</small>
                            </div>

                            <!-- Harga Jual Bule / WNA -->
                            <div class="col-md-3 form-group">
                                <label for="foreigner_price" class="font-weight-bold text-primary">
                                    <i class="fas fa-globe mr-1"></i> Harga Bule (Rp)
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text bg-light text-primary font-weight-bold">Rp</span></div>
                                    <input type="number" step="0.01" min="0" name="foreigner_price" id="foreigner_price"
                                        class="form-control font-weight-bold text-primary"
                                        value="{{ old('foreigner_price') }}"
                                        placeholder="Auto (+{{ $defaultForeignerMarkup }}%)"
                                        oninput="updateForeignerPriceHint()">
                                </div>
                                <small class="form-text text-muted" id="foreignerPriceHint">Kosongkan jika auto +{{ $defaultForeignerMarkup }}%.</small>
                            </div>
                        </div>

                        <!-- Keterangan -->
                        <div class="form-group mt-2">
                            <label for="description" class="font-weight-bold">Keterangan / Indikasi / Aturan Pakai</label>
                            <textarea name="description" id="description" rows="2" class="form-control"
                                placeholder="Catatan obat...">{{ old('description') }}</textarea>
                        </div>
                    </div>

                    <div class="card-footer bg-light d-flex justify-content-between">
                        <a href="{{ route('products.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left mr-1"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-emerald px-4">
                            <i class="fas fa-save mr-1"></i> Simpan Master Obat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const systemDefaultMargin = {{ $defaultApotekMargin }};
        const defaultForeignerMarkup = {{ $defaultForeignerMarkup }};
        const priceRoundingStep = {{ $sellingPriceRounding ?? 500 }};

        function formatRupiah(number) {
            return new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            }).format(number);
        }

        function applyPriceRounding(price, step = priceRoundingStep) {
            if (!step || step <= 1) return Math.round(price);
            return Math.ceil(price / step) * step;
        }

        function getActiveMargin() {
            const customMargin = parseFloat($('#custom_margin').val());
            if (!isNaN(customMargin) && customMargin >= 0) {
                return customMargin;
            }

            const selectedCat = $('#category_id').find(':selected');
            const catMargin = parseFloat(selectedCat.data('margin'));
            if (!isNaN(catMargin) && catMargin >= 0) {
                return catMargin;
            }

            return systemDefaultMargin;
        }

        function updateNominalMarginDisplay() {
            const hpp = parseFloat($('#last_hpp').val()) || 0;
            const sellingPrice = parseFloat($('#selling_price').val()) || 0;
            const nominalMargin = sellingPrice - hpp;

            const badge = $('#nominalMarginBadge');
            const textSpan = $('#nominalMarginText');

            if (nominalMargin >= 0) {
                badge.removeClass('border-danger text-danger').addClass('border-success text-success');
                textSpan.text('Rp ' + formatRupiah(nominalMargin));
            } else {
                badge.removeClass('border-success text-success').addClass('border-danger text-danger');
                textSpan.text('-Rp ' + formatRupiah(Math.abs(nominalMargin)));
            }
        }

        function updateForeignerPriceHint() {
            const customForeigner = parseFloat($('#foreigner_price').val());
            if (isNaN(customForeigner) || customForeigner <= 0) {
                const sellingPrice = parseFloat($('#selling_price').val()) || 0;
                const autoForeigner = Math.round(sellingPrice * (1 + (defaultForeignerMarkup / 100)));
                $('#foreignerPriceHint').text('Auto (+' + defaultForeignerMarkup + '%): Rp ' + formatRupiah(autoForeigner));
            } else {
                $('#foreignerPriceHint').text('Manual: Rp ' + formatRupiah(customForeigner));
            }
        }

        function calculateSellingPrice() {
            const hpp = parseFloat($('#last_hpp').val()) || 0;
            const margin = getActiveMargin();

            if (hpp > 0) {
                const rawPrice = hpp * (1 + (margin / 100));
                const sellingPrice = applyPriceRounding(rawPrice);
                $('#selling_price').val(sellingPrice);
            }

            updateNominalMarginDisplay();
            updateForeignerPriceHint();
        }

        function calculateMarginFromSellingPrice() {
            const hpp = parseFloat($('#last_hpp').val()) || 0;
            const sellingPrice = parseFloat($('#selling_price').val()) || 0;

            if (hpp > 0) {
                const margin = ((sellingPrice - hpp) / hpp) * 100;
                const roundedMargin = Math.round(margin * 100) / 100;
                $('#custom_margin').val(roundedMargin >= 0 ? roundedMargin : 0);
            }

            updateNominalMarginDisplay();
            updateForeignerPriceHint();
        }

        function updateMarginFromCategory() {
            const selectedCat = $('#category_id').find(':selected');
            const catMargin = selectedCat.data('margin');
            if (catMargin) {
                $('#marginHint').text(`Kategori: ${selectedCat.text().trim()} (${catMargin}%).`);
            } else {
                $('#marginHint').text(`Default Apotek: ${systemDefaultMargin}%.`);
            }
            calculateSellingPrice();
        }

        function toggleConsignorPbf() {
            if ($('#is_consignment').is(':checked')) {
                $('#consignor_pbf_wrapper').slideDown();
            } else {
                $('#consignor_pbf_wrapper').slideUp();
                $('#consignor_pbf_id').val('').trigger('change');
            }
        }

        // Multi-Unit Conversion dynamic management
        const masterUnitsList = {!! json_encode($units->map(fn($u) => ['id' => $u->id, 'name' => $u->name, 'short_name' => $u->short_name])) !!};
        let multiUnitIndex = 0;

        function addMultiUnitRow(unitId = '', barcode = '', factor = '', price = '', foreignerPrice = '') {
            const idx = multiUnitIndex++;
            const baseUnitId = $('#unit_id').val();
            const baseUnitName = $('#unit_id option:selected').text().trim() || 'Satuan Terkecil';

            let optionsHtml = '<option value="">-- Pilih Satuan --</option>';
            masterUnitsList.forEach(u => {
                if (u.id != baseUnitId) {
                    const sel = (u.id == unitId) ? 'selected' : '';
                    optionsHtml += `<option value="${u.id}" ${sel}>${u.name} (${u.short_name})</option>`;
                }
            });

            const row = `
                <tr id="mu_row_${idx}">
                    <td>
                        <select name="multi_units[${idx}][unit_id]" class="form-control form-control-sm font-weight-bold" required>
                            ${optionsHtml}
                        </select>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-barcode"></i></span></div>
                            <input type="text" name="multi_units[${idx}][barcode]" class="form-control font-weight-bold" value="${barcode || ''}" placeholder="Scan Barcode (Dus/Strip)...">
                        </div>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend"><span class="input-group-text">1 Kemasan =</span></div>
                            <input type="number" min="2" name="multi_units[${idx}][conversion_factor]" class="form-control text-center font-weight-bold" value="${factor || 10}" required placeholder="10">
                            <div class="input-group-append"><span class="input-group-text base-unit-label">satuan kecil</span></div>
                        </div>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                            <input type="number" step="100" min="0" name="multi_units[${idx}][selling_price]" class="form-control text-right" value="${price}" placeholder="Auto (Harga × Isi)">
                        </div>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend"><span class="input-group-text bg-light text-primary font-weight-bold">Rp</span></div>
                            <input type="number" step="100" min="0" name="multi_units[${idx}][foreigner_price]" class="form-control text-right text-primary font-weight-bold" value="${foreignerPrice}" placeholder="Auto (Bule × Isi)">
                        </div>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-xs btn-outline-danger" onclick="$('#mu_row_${idx}').remove()">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </td>
                </tr>
            `;

            $('#multiUnitsBody').append(row);
            updateBaseUnitLabels();
        }

        function updateBaseUnitLabels() {
            const baseName = $('#unit_id option:selected').text().trim();
            const cleanName = baseName && baseName !== '-- Pilih Satuan --' ? baseName.split('(')[0].trim() : 'satuan kecil';
            $('.base-unit-label').text(cleanName);
        }

        $('#unit_id').on('change', function() {
            updateBaseUnitLabels();
        });

        // Repopulate old multi units if any
        @if(old('multi_units'))
            @foreach(old('multi_units') as $mu)
                addMultiUnitRow('{{ $mu['unit_id'] ?? '' }}', '{{ $mu['barcode'] ?? '' }}', '{{ $mu['conversion_factor'] ?? '' }}', '{{ $mu['selling_price'] ?? '' }}', '{{ $mu['foreigner_price'] ?? '' }}');
            @endforeach
        @endif

        $(document).ready(function() {
            updateNominalMarginDisplay();
            updateForeignerPriceHint();
            updateBaseUnitLabels();
        });
    </script>
@endpush