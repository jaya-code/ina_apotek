@extends('layouts.app')

@section('title', 'Kasir Penjualan Apotek (POS)')
@section('page_header', 'Kasir Penjualan Obat (Point of Sale)')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">Kasir Penjualan</a></li>
    <li class="breadcrumb-item active">Transaksi Baru</li>
@endsection

@section('content')
    @if(!$activeShift)
        <div class="alert alert-danger shadow-sm mb-3 d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-lock fa-lg mr-2"></i>
                <b>Shift Kasir Belum Dibuka:</b> Anda tidak dapat melakukan transaksi penjualan sebelum membuka shift kasir hari
                ini. Silakan buka shift kasir terlebih dahulu.
            </div>
            <a href="{{ route('shifts.open') }}" class="btn btn-warning font-weight-bold btn-sm shadow-sm">
                <i class="fas fa-key mr-1"></i> Buka Shift Kasir Sekarang
            </a>
        </div>
    @else
        <div class="alert alert-success shadow-sm mb-3 py-2 d-flex justify-content-between align-items-center">
            <div class="text-sm">
                <i class="fas fa-check-circle mr-1"></i>
                <b>Shift #{{ $activeShift->id }} Aktif</b> | Petugas: <b>{{ auth()->user()->name }}</b> | Modal Awal: Rp
                {{ number_format($activeShift->starting_cash, 0, ',', '.') }} | Waktu Mulai:
                {{ $activeShift->start_time->format('H:i') }}
            </div>
            <div>
                <a href="{{ route('shifts.show', $activeShift->id) }}"
                    class="btn btn-xs btn-outline-light text-dark font-weight-bold mr-1">
                    <i class="fas fa-eye mr-1"></i> Rekap Shift
                </a>
                <a href="{{ route('shifts.close', $activeShift->id) }}" class="btn btn-xs btn-danger font-weight-bold">
                    <i class="fas fa-door-closed mr-1"></i> Tutup Shift
                </a>
            </div>
        </div>
    @endif

    <form action="{{ route('sales.store') }}" method="POST" id="posForm">
        @csrf
        <div class="row">
            <!-- Kolom Kiri: Pemilihan Obat & Keranjang Kasir -->
            <div class="col-lg-8">
                <div class="card card-outline card-info shadow-sm mb-3">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold text-dark mb-0">
                            <i class="fas fa-shopping-cart text-info mr-1"></i> Keranjang Transaksi Kasir
                        </h3>
                        <div>
                            <span class="badge badge-light border px-2 py-1">No. Struk: <b>{{ $receiptNumber }}</b></span>
                            <input type="hidden" name="receipt_number" value="{{ $receiptNumber }}">
                            <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <!-- Quick Add Obat Search -->
                        <div class="form-group mb-3">
                            <label class="font-weight-bold"><i class="fas fa-search mr-1"></i> Pilih / Scan Obat untuk Masuk
                                Keranjang:</label>
                            <div class="row">
                                <div class="col-md-5 mb-2 mb-md-0">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-primary text-white font-weight-bold"
                                                title="Arahkan Barcode Scanner ke sini">
                                                <i class="fas fa-barcode mr-1"></i> Scan:
                                            </span>
                                        </div>
                                        <input type="text" id="barcodeScannerInput"
                                            class="form-control font-weight-bold border-primary"
                                            placeholder="Scan barcode di sini..." autocomplete="off" autofocus>
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <select id="quickProductSelect" class="form-control select2"
                                        onchange="addProductToCart()">
                                        <option value="">-- Ketik Nama Obat / Barcode / Kode --</option>
                                        @foreach($products as $prod)
                                            <option value="{{ $prod->id }}" data-name="{{ $prod->name }}"
                                                data-code="{{ $prod->code }}" data-barcode="{{ $prod->barcode }}"
                                                data-price="{{ $prod->selling_price }}"
                                                data-foreigner-price="{{ $prod->effective_foreigner_price }}"
                                                data-stock="{{ $prod->current_stock }}"
                                                data-unit="{{ $prod->unit?->short_name ?? 'Pcs' }}"
                                                data-units="{{ json_encode($prod->available_units) }}">
                                                [{{ $prod->code }}{{ $prod->barcode ? ' | ' . $prod->barcode : '' }}]
                                                {{ $prod->name }} [Stok: {{ $prod->current_stock < 0 ? $prod->current_stock . ' ' . ($prod->unit?->short_name ?? 'Pcs') . ' (Minus)' : ($prod->current_stock == 0 ? '0 (Habis)' : $prod->formatted_stock_breakdown) }}] - Rp
                                                {{ number_format($prod->selling_price, 0, ',', '.') }}/{{ $prod->unit?->short_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Cart Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="cartTable">
                                <thead class="bg-dark text-white">
                                    <tr>
                                        <th>Nama Obat & Satuan</th>
                                        <th style="width: 130px;" class="text-right" id="cartHeaderPrice">Harga (Lokal)</th>
                                        <th style="width: 100px;" class="text-center">Qty</th>
                                        <th style="width: 110px;" class="text-center">Diskon (Rp)</th>
                                        <th style="width: 140px;" class="text-right">Subtotal (Rp)</th>
                                        <th style="width: 40px;" class="text-center"><i class="fas fa-trash"></i></th>
                                    </tr>
                                </thead>
                                <tbody id="cartBody">
                                    <!-- Items will be dynamically added here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Pembayaran & Checkout -->
            <div class="col-lg-4">
                <div class="card card-outline card-success shadow-sm mb-3">
                    <div class="card-header bg-light">
                        <h3 class="card-title font-weight-bold text-dark">
                            <i class="fas fa-calculator text-success mr-1"></i> Ringkasan Pembayaran
                        </h3>
                    </div>
                    <div class="card-body">
                        <!-- Tipe Pelanggan (Lokal vs Bule) -->
                        <div class="form-group mb-3">
                            <label class="font-weight-bold d-block text-muted text-xs text-uppercase mb-1">
                                <i class="fas fa-user-tag mr-1"></i> Tipe Tarif / Pelanggan:
                            </label>
                            <div class="btn-group btn-group-toggle w-100 shadow-sm" data-toggle="buttons">
                                <label class="btn btn-outline-success active font-weight-bold py-2" id="btnCustomerLocal" onclick="setCustomerType('regular')">
                                    <input type="radio" name="customer_type" id="cust_type_regular" value="regular" checked>
                                    <i class="fas fa-id-card mr-1"></i> Lokal (Reguler)
                                </label>
                                <label class="btn btn-outline-primary font-weight-bold py-2" id="btnCustomerForeigner" onclick="setCustomerType('foreigner')">
                                    <input type="radio" name="customer_type" id="cust_type_foreigner" value="foreigner">
                                    <i class="fas fa-globe mr-1"></i> WNA / Bule (Turis)
                                </label>
                            </div>
                            <div id="foreignerNotice" class="alert alert-primary py-1 px-2 text-xs mb-0 mt-2 font-weight-bold d-none">
                                <i class="fas fa-info-circle mr-1"></i> Mode Tarif Bule: Harga obat otomatis disesuaikan ke tarif WNA / Turis.
                            </div>
                        </div>

                        <!-- Customer Name -->
                        <div class="form-group">
                            <label for="customer_name" class="font-weight-bold">Nama Pelanggan / Pasien</label>
                            <input type="text" name="customer_name" id="customer_name" class="form-control" value="Umum"
                                placeholder="Nama pasien...">
                        </div>

                        <!-- Customer Phone / WhatsApp -->
                        <div class="form-group">
                            <label for="customer_phone" class="font-weight-bold d-flex justify-content-between align-items-center mb-1">
                                <span><i class="fab fa-whatsapp text-success mr-1"></i> No. HP / WhatsApp</span>
                                <small class="text-muted font-weight-normal">(Opsional)</small>
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <select name="phone_country_code" id="phone_country_code" class="custom-select font-weight-bold bg-light" style="max-width: 125px; border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                        <option value="+62" {{ old('phone_country_code', '+62') === '+62' ? 'selected' : '' }}>🇮🇩 +62</option>
                                        <option value="+61" {{ old('phone_country_code') === '+61' ? 'selected' : '' }}>🇦🇺 +61</option>
                                        <option value="+65" {{ old('phone_country_code') === '+65' ? 'selected' : '' }}>🇸🇬 +65</option>
                                        <option value="+60" {{ old('phone_country_code') === '+60' ? 'selected' : '' }}>🇲🇾 +60</option>
                                        <option value="+1" {{ old('phone_country_code') === '+1' ? 'selected' : '' }}>🇺🇸 +1</option>
                                        <option value="+44" {{ old('phone_country_code') === '+44' ? 'selected' : '' }}>🇬🇧 +44</option>
                                        <option value="+7" {{ old('phone_country_code') === '+7' ? 'selected' : '' }}>🇷🇺 +7</option>
                                        <option value="+33" {{ old('phone_country_code') === '+33' ? 'selected' : '' }}>🇫🇷 +33</option>
                                        <option value="+49" {{ old('phone_country_code') === '+49' ? 'selected' : '' }}>🇩🇪 +49</option>
                                        <option value="+31" {{ old('phone_country_code') === '+31' ? 'selected' : '' }}>🇳🇱 +31</option>
                                        <option value="+81" {{ old('phone_country_code') === '+81' ? 'selected' : '' }}>🇯🇵 +81</option>
                                        <option value="+82" {{ old('phone_country_code') === '+82' ? 'selected' : '' }}>🇰🇷 +82</option>
                                        <option value="+86" {{ old('phone_country_code') === '+86' ? 'selected' : '' }}>🇨🇳 +86</option>
                                        <option value="+91" {{ old('phone_country_code') === '+91' ? 'selected' : '' }}>🇮🇳 +91</option>
                                        <option value="+64" {{ old('phone_country_code') === '+64' ? 'selected' : '' }}>🇳🇿 +64</option>
                                        <option value="+63" {{ old('phone_country_code') === '+63' ? 'selected' : '' }}>🇵🇭 +63</option>
                                        <option value="+66" {{ old('phone_country_code') === '+66' ? 'selected' : '' }}>🇹🇭 +66</option>
                                        <option value="+84" {{ old('phone_country_code') === '+84' ? 'selected' : '' }}>🇻🇳 +84</option>
                                        <option value="+39" {{ old('phone_country_code') === '+39' ? 'selected' : '' }}>🇮🇹 +39</option>
                                        <option value="+34" {{ old('phone_country_code') === '+34' ? 'selected' : '' }}>🇪🇸 +34</option>
                                        <option value="+41" {{ old('phone_country_code') === '+41' ? 'selected' : '' }}>🇨🇭 +41</option>
                                        <option value="+971" {{ old('phone_country_code') === '+971' ? 'selected' : '' }}>🇦🇪 +971</option>
                                        <option value="+966" {{ old('phone_country_code') === '+966' ? 'selected' : '' }}>🇸🇦 +966</option>
                                    </select>
                                </div>
                                <input type="text" name="customer_phone" id="customer_phone" class="form-control"
                                    value="{{ old('customer_phone') }}"
                                    placeholder="8123456789">
                            </div>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                                Pilih kode negara & masukkan nomor (contoh: 81234567890).
                            </small>
                        </div>

                        <!-- Metode Pembayaran -->
                        <div class="form-group">
                            <label for="payment_method" class="font-weight-bold">Metode Bayar <span
                                    class="text-danger">*</span></label>
                            <select name="payment_method" id="payment_method" class="form-control font-weight-bold">
                                <option value="cash">Tunai (Cash)</option>
                                <option value="qris">QRIS</option>
                                <option value="transfer">Transfer Bank</option>
                            </select>
                        </div>

                        <hr>

                        <!-- Total Belanja Display -->
                        <div class="bg-light p-3 rounded mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Total Belanja:</span>
                                <span class="font-weight-bold" id="labelTotal">Rp 0</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted">Diskon Transaksi:</span>
                                <input type="text" id="trans_discount_display"
                                    class="form-control form-control-sm text-right font-weight-bold" style="width: 110px;"
                                    value="0" placeholder="0" autocomplete="off" oninput="handleDiscountInput(this)">
                                <input type="hidden" name="discount_amount" id="trans_discount" value="0">
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold text-dark" style="font-size: 1.1rem;">Grand Total:</span>
                                <span class="font-weight-bold text-success" id="labelGrandTotal"
                                    style="font-size: 1.4rem;">Rp 0</span>
                            </div>
                        </div>

                        <!-- Uang Dibayar -->
                        <div class="form-group mb-2">
                            <label for="paid_amount_display" class="font-weight-bold">Uang Diterima / Dibayar (Rp) <span
                                    class="text-danger">*</span></label>
                            <div class="input-group input-group-lg">
                                <div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span>
                                </div>
                                <input type="text" id="paid_amount_display"
                                    class="form-control font-weight-bold text-primary" placeholder="0" autocomplete="off"
                                    required oninput="handlePaidAmountInput(this)">
                                <input type="hidden" name="paid_amount" id="paid_amount" value="{{ old('paid_amount') }}">
                            </div>
                        </div>

                        <!-- Rekomendasi Uang Cepat (Sesuai Grand Total) -->
                        <div class="form-group mb-3" id="quickCashGroup">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="text-xs font-weight-bold text-muted mb-0">
                                    <i class="fas fa-money-bill-wave text-success mr-1"></i> Rekomendasi Uang Tunai:
                                </label>
                            </div>
                            <div id="quickCashButtons" class="d-flex flex-wrap" style="gap: 5px;">
                                <!-- Dinamis sesuai Grand Total -->
                            </div>
                        </div>

                        <!-- Kembalian -->
                        <div class="bg-light p-3 rounded mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="font-weight-bold text-muted">Kembalian:</span>
                                <span class="font-weight-bold text-dark" id="labelChange" style="font-size: 1.25rem;">Rp
                                    0</span>
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div class="form-group mb-0">
                            <label for="notes" class="text-xs font-weight-bold text-muted">Catatan Resep / Transaksi</label>
                            <input type="text" name="notes" id="notes" class="form-control form-control-sm"
                                placeholder="No. Resep dokter / catatan...">
                        </div>
                    </div>

                    <div class="card-footer bg-light">
                        <button type="submit" id="posSubmitButton" class="btn btn-emerald btn-lg btn-block font-weight-bold shadow">
                            <i class="fas fa-check-circle mr-1"></i> Selesaikan Transaksi (Cetak Struk)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        let cart = [];
        let currentCustomerType = 'regular';

        function setCustomerType(type) {
            currentCustomerType = type;
            if (type === 'foreigner') {
                $('#btnCustomerForeigner').addClass('active');
                $('#btnCustomerLocal').removeClass('active');
                $('#cust_type_foreigner').prop('checked', true);
                $('#foreignerNotice').removeClass('d-none');
                $('#cartHeaderPrice').text('Harga (WNA)');
            } else {
                $('#btnCustomerLocal').addClass('active');
                $('#btnCustomerForeigner').removeClass('active');
                $('#cust_type_regular').prop('checked', true);
                $('#foreignerNotice').addClass('d-none');
                $('#cartHeaderPrice').text('Harga (Lokal)');
            }

            // Update prices of existing items in cart
            cart.forEach(item => {
                const targetUnit = (item.available_units || []).find(u => (u.unit_id == item.unit_id) || (!u.unit_id && !item.unit_id)) || (item.available_units ? item.available_units[0] : null);
                if (targetUnit) {
                    item.price = (currentCustomerType === 'foreigner')
                        ? (targetUnit.foreigner_price || Math.round(targetUnit.selling_price * 1.5))
                        : targetUnit.selling_price;
                }
            });

            renderCart();
        }

        function addProductToCart(targetUnitId = null) {
            const select = $('#quickProductSelect');
            const prodId = parseInt(select.val());
            if (!prodId) return;

            const option = select.find(':selected');
            const name = option.data('name');
            const defaultPrice = parseFloat(option.data('price')) || 0;
            const defaultForeignerPrice = parseFloat(option.data('foreigner-price')) || Math.round(defaultPrice * 1.5);
            const stock = parseInt(option.data('stock')) || 0;
            const defaultUnit = option.data('unit');
            const availableUnits = option.data('units') || [{
                unit_id: null,
                name: defaultUnit,
                short_name: defaultUnit,
                conversion_factor: 1,
                selling_price: defaultPrice,
                foreigner_price: defaultForeignerPrice,
                is_base: true
            }];

            let targetUnit = null;
            if (targetUnitId !== null && targetUnitId !== undefined) {
                targetUnit = availableUnits.find(u => u.unit_id == targetUnitId);
            }
            if (!targetUnit) {
                targetUnit = availableUnits.find(u => u.is_base || u.conversion_factor === 1) || availableUnits[0];
            }

            const initialPrice = (currentCustomerType === 'foreigner')
                ? (targetUnit.foreigner_price || defaultForeignerPrice)
                : (targetUnit.selling_price || defaultPrice);

            // Check if item exists in cart with this unit
            const existing = cart.find(item => item.product_id === prodId && item.unit_id == targetUnit.unit_id);
            if (existing) {
                existing.qty += 1;
            } else {
                cart.push({
                    product_id: prodId,
                    name: name,
                    base_stock: stock,
                    base_unit_short: targetUnit.short_name,
                    unit_id: targetUnit.unit_id,
                    unit_name: targetUnit.name,
                    conversion_factor: targetUnit.conversion_factor,
                    available_units: availableUnits,
                    price: initialPrice,
                    qty: 1,
                    discount: 0,
                });
            }

            // Notification / toast if stock is 0 or less, or requested qty exceeds recorded stock
            const totalBaseNeeded = cart.filter(i => i.product_id === prodId).reduce((sum, i) => sum + (i.qty * i.conversion_factor), 0);
            if (stock <= 0 || totalBaseNeeded > stock) {
                if (typeof Swal !== 'undefined') {
                    const toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500,
                        timerProgressBar: true
                    });
                    toast.fire({
                        icon: 'warning',
                        title: `${name}: Stok sistem ${stock <= 0 ? 'habis (0)' : 'tersisa ' + stock}. Tetap dapat ditransaksikan.`
                    });
                }
            }

            select.val('').trigger('change');
            renderCart();
        }

        function changeCartUnit(idx, newUnitId) {
            const item = cart[idx];
            if (!item) return;

            const targetUnit = item.available_units.find(u => (u.unit_id == newUnitId) || (!u.unit_id && !newUnitId));
            if (!targetUnit) return;

            const factor = targetUnit.conversion_factor || 1;
            const newPrice = (currentCustomerType === 'foreigner')
                ? (targetUnit.foreigner_price || Math.round((targetUnit.selling_price || (item.price * factor)) * 1.5))
                : (targetUnit.selling_price || (item.price * factor));

            item.unit_id = targetUnit.unit_id;
            item.unit_name = targetUnit.name;
            item.conversion_factor = factor;
            item.price = newPrice;

            renderCart();
        }

        function updateCartQty(idx, val) {
            const item = cart[idx];
            if (!item) return;

            let qty = parseInt(val) || 1;
            item.qty = Math.max(1, qty);
            renderCart();
        }

        function updateCartDiscount(idx, val) {
            const item = cart[idx];
            if (!item) return;

            item.discount = Math.max(0, parseFormattedNumber(val));
            calculateCheckout();
        }

        function removeFromCart(idx) {
            cart.splice(idx, 1);
            renderCart();
        }

        function renderCart() {
            const tbody = $('#cartBody');
            tbody.empty();

            if (cart.length === 0) {
                tbody.append(`
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">
                                                <i class="fas fa-shopping-basket fa-2x mb-2 text-secondary"></i>
                                                <p class="mb-0">Keranjang kasir masih kosong. Silakan pilih obat di atas.</p>
                                            </td>
                                        </tr>
                                    `);
                calculateCheckout();
                return;
            }

            const isForeigner = (currentCustomerType === 'foreigner');
            const buleBadge = isForeigner ? '<span class="badge badge-primary text-xs ml-1 font-weight-bold" style="font-size: 0.68rem;">WNA</span>' : '';

            cart.forEach((item, idx) => {
                const subtotal = (item.price * item.qty) - item.discount;
                const totalBase = item.qty * item.conversion_factor;
                const isOutOfStock = (item.base_stock <= 0);
                const isStockInsufficient = (totalBase > item.base_stock);

                let stockBadge = '';
                if (item.base_stock < 0) {
                    stockBadge = `<span class="badge badge-danger text-xs ml-1" title="Stok sistem minus"><i class="fas fa-exclamation-triangle mr-1"></i>Stok: ${item.base_stock} (Minus)</span>`;
                } else if (item.base_stock === 0) {
                    stockBadge = '<span class="badge badge-danger text-xs ml-1" title="Stok sistem tercatat 0 / kosong"><i class="fas fa-exclamation-triangle mr-1"></i>Stok 0</span>';
                } else if (isStockInsufficient) {
                    stockBadge = `<span class="badge badge-warning text-xs ml-1" title="Jumlah melebihi stok sistem (${item.base_stock})"><i class="fas fa-exclamation-circle mr-1"></i>Sisa: ${item.base_stock}</span>`;
                }

                let unitControlHtml = '';
                if (item.available_units && item.available_units.length > 1) {
                    unitControlHtml = `
                        <div class="d-flex align-items-center flex-wrap mt-1">
                            <span class="text-xs text-muted mr-1">Satuan:</span>
                            <select class="form-control form-control-sm py-0 px-1 font-weight-bold text-teal mr-2" style="height: 24px; width: auto; font-size: 0.78rem;" onchange="changeCartUnit(${idx}, this.value)">
                                ${item.available_units.map(u => `
                                    <option value="${u.unit_id || ''}" ${(u.unit_id == item.unit_id) ? 'selected' : ''}>
                                        ${u.name} ${u.conversion_factor > 1 ? `(isi ${u.conversion_factor})` : ''}
                                    </option>
                                `).join('')}
                            </select>
                            <span class="text-xs text-info font-weight-bold mr-1">
                                (= ${totalBase} ${item.base_unit_short})
                            </span>
                            ${stockBadge}
                        </div>
                    `;
                } else {
                    unitControlHtml = `
                        <div class="d-flex align-items-center mt-1">
                            <small class="text-muted">Satuan: <b>${item.unit_name}</b></small>
                            ${stockBadge}
                        </div>
                    `;
                }

                let qtyHelpText = '';
                if (item.base_stock > 0) {
                    const maxUnits = Math.floor(item.base_stock / item.conversion_factor);
                    qtyHelpText = `<small class="text-muted d-block text-center mt-1" style="font-size: 0.7rem;">Stok: ${maxUnits}</small>`;
                } else if (item.base_stock < 0) {
                    qtyHelpText = `<small class="text-danger font-weight-bold d-block text-center mt-1" style="font-size: 0.7rem;">Stok: ${item.base_stock}</small>`;
                } else {
                    qtyHelpText = `<small class="text-danger font-weight-bold d-block text-center mt-1" style="font-size: 0.7rem;">Stok 0</small>`;
                }

                tbody.append(`
                    <tr>
                        <td>
                            <input type="hidden" name="items[${idx}][product_id]" value="${item.product_id}">
                            <input type="hidden" name="items[${idx}][unit_id]" value="${item.unit_id || ''}">
                            <input type="hidden" name="items[${idx}][conversion_factor]" value="${item.conversion_factor || 1}">
                            <input type="hidden" name="items[${idx}][price]" value="${item.price}">
                            <span class="font-weight-bold text-dark d-block">${item.name}</span>
                            ${unitControlHtml}
                        </td>
                        <td class="text-right">
                            <span class="font-weight-bold">Rp ${new Intl.NumberFormat('id-ID').format(item.price)}</span> ${buleBadge}
                            <small class="d-block text-muted">/${item.unit_name}</small>
                        </td>
                        <td>
                            <input type="number" min="1" name="items[${idx}][qty]" class="form-control form-control-sm text-center font-weight-bold" value="${item.qty}" onchange="updateCartQty(${idx}, this.value)">
                            ${qtyHelpText}
                        </td>
                        <td>
                            <input type="number" min="0" step="500" name="items[${idx}][discount_amount]" class="form-control form-control-sm text-right" value="${item.discount}" oninput="updateCartDiscount(${idx}, this.value)">
                        </td>
                        <td class="text-right font-weight-bold text-success">
                            Rp ${new Intl.NumberFormat('id-ID').format(Math.max(0, subtotal))}
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-xs btn-outline-danger" onclick="removeFromCart(${idx})">
                                <i class="fas fa-times"></i>
                            </button>
                        </td>
                    </tr>
                `);
            });

            calculateCheckout();
        }

        function parseFormattedNumber(val) {
            if (val === null || val === undefined || val === '') return 0;
            if (typeof val === 'number') return isNaN(val) ? 0 : val;

            let str = val.toString().trim();
            if (!str) return 0;

            // Remove any non-numeric characters except dots, commas, and minus signs
            str = str.replace(/[^0-9.,-]/g, '');
            if (!str) return 0;

            // In Indonesian format (id-ID), dots '.' are thousand separators and comma ',' is decimal separator.
            // Strip all dots, then replace comma with dot for standard decimal parsing.
            str = str.replace(/\./g, '').replace(',', '.');

            let num = parseFloat(str);
            return isNaN(num) ? 0 : num;
        }

        function formatFormattedNumber(val) {
            if (val === null || val === undefined || val === '' || isNaN(val)) return '';
            let num = typeof val === 'number' ? val : parseFormattedNumber(val);
            if (num === 0) return '0';
            return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(num);
        }

        function formatInputAndPreserveCursor(el, num) {
            if (!el) return;
            let cursorPosition = el.selectionStart || 0;
            let originalValue = el.value || '';

            if (originalValue === '') {
                el.value = '';
                return;
            }

            let formatted = formatFormattedNumber(num);
            let digitsBeforeCursor = originalValue.substring(0, cursorPosition).replace(/[^0-9]/g, '').length;

            el.value = formatted;

            let newCursorPosition = 0;
            let digitCount = 0;
            for (let i = 0; i < formatted.length; i++) {
                if (/[0-9]/.test(formatted[i])) {
                    digitCount++;
                }
                newCursorPosition = i + 1;
                if (digitCount === digitsBeforeCursor) {
                    break;
                }
            }

            try {
                el.setSelectionRange(newCursorPosition, newCursorPosition);
            } catch (e) { }
        }

        function handlePaidAmountInput(el) {
            let val = $(el).val();
            if (val === '') {
                $('#paid_amount').val('');
                calculateCheckout();
                return;
            }
            let num = parseFormattedNumber(val);
            $('#paid_amount').val(num);
            formatInputAndPreserveCursor(el, num);
            calculateCheckout();
        }

        function handleDiscountInput(el) {
            let val = $(el).val();
            if (val === '') {
                $('#trans_discount').val('0');
                calculateCheckout();
                return;
            }
            let num = parseFormattedNumber(val);
            $('#trans_discount').val(num);
            formatInputAndPreserveCursor(el, num);
            calculateCheckout();
        }

        function calculateCheckout() {
            let total = 0;
            cart.forEach(item => {
                total += Math.max(0, (item.price * item.qty) - item.discount);
            });

            const discount = parseFormattedNumber($('#trans_discount').val());
            const grandTotal = Math.max(0, total - discount);

            const method = $('#payment_method').val();
            const isNonCash = (method === 'qris' || method === 'transfer');

            if (isNonCash) {
                $('#paid_amount').val(grandTotal);
                $('#paid_amount_display')
                    .val(formatFormattedNumber(grandTotal))
                    .prop('readonly', true)
                    .addClass('bg-light text-success');
                $('#quickCashGroup').slideUp('fast');
            } else {
                $('#paid_amount_display')
                    .prop('readonly', false)
                    .removeClass('bg-light text-success');
                $('#quickCashGroup').slideDown('fast');
            }

            const paid = parseFormattedNumber($('#paid_amount').val());
            const change = paid - grandTotal;

            $('#labelTotal').text(formatRupiah(total));
            $('#labelGrandTotal').text(formatRupiah(grandTotal));

            if (paid > 0 && change < 0) {
                $('#labelChange').removeClass('text-dark text-success').addClass('text-danger font-weight-bold').text('Kurang: ' + formatRupiah(Math.abs(change)));
            } else {
                $('#labelChange').removeClass('text-danger').addClass('text-dark').text(formatRupiah(Math.max(0, change)));
            }

            if (!isNonCash) {
                renderQuickCash(grandTotal);
            }
        }

        function setPay(amt) {
            const num = parseFloat(amt) || 0;
            $('#paid_amount').val(num);
            $('#paid_amount_display').val(formatFormattedNumber(num));
            calculateCheckout();
        }

        function renderQuickCash(grandTotal) {
            const container = $('#quickCashButtons');
            container.empty();

            if (grandTotal <= 0) {
                container.append(`
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold flex-fill" onclick="setPay(0)">Pas</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold flex-fill" onclick="setPay(10000)">10 rb</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold flex-fill" onclick="setPay(20000)">20 rb</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold flex-fill" onclick="setPay(50000)">50 rb</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold flex-fill" onclick="setPay(100000)">100 rb</button>
                            `);
                return;
            }

            // 1. Tombol Uang Pas
            container.append(`
                            <button type="button" class="btn btn-xs btn-success font-weight-bold flex-fill shadow-sm" onclick="setPay(${grandTotal})">
                                <i class="fas fa-check mr-1"></i>Pas (${formatRupiah(grandTotal)})
                            </button>
                        `);

            // 2. Rekomendasi pecahan rupiah di atas Grand Total
            const suggestions = new Set();

            const round5k = Math.ceil(grandTotal / 5000) * 5000;
            if (round5k > grandTotal) suggestions.add(round5k);

            const round10k = Math.ceil(grandTotal / 10000) * 10000;
            if (round10k > grandTotal) suggestions.add(round10k);

            const round20k = Math.ceil(grandTotal / 20000) * 20000;
            if (round20k > grandTotal) suggestions.add(round20k);

            const round50k = Math.ceil(grandTotal / 50000) * 50000;
            if (round50k > grandTotal) suggestions.add(round50k);

            const round100k = Math.ceil(grandTotal / 100000) * 100000;
            if (round100k > grandTotal) suggestions.add(round100k);

            if (grandTotal >= 100000) {
                const next100kMultiple = (Math.floor(grandTotal / 100000) + 1) * 100000;
                if (next100kMultiple > grandTotal) suggestions.add(next100kMultiple);

                const nextNext100k = next100kMultiple + 100000;
                suggestions.add(nextNext100k);
            } else {
                if (grandTotal < 50000) suggestions.add(50000);
                if (grandTotal < 100000) suggestions.add(100000);
            }

            const sorted = Array.from(suggestions).filter(x => x > grandTotal).sort((a, b) => a - b).slice(0, 4);

            sorted.forEach(amt => {
                container.append(`
                                <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold flex-fill shadow-sm" onclick="setPay(${amt})">
                                    ${formatRupiah(amt)}
                                </button>
                            `);
            });
        }

        $(document).ready(function () {
            renderCart();

            // Re-initialize Select2 with custom matcher for Barcode, Code, and Name
            $('#quickProductSelect').select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: '-- Ketik Nama Obat / Barcode / Kode --',
                matcher: function (params, data) {
                    if ($.trim(params.term) === '') return data;
                    if (!data.element) return null;
                    var term = params.term.toLowerCase();
                    var text = data.text.toLowerCase();
                    var code = ($(data.element).data('code') || '').toString().toLowerCase();
                    var barcode = ($(data.element).data('barcode') || '').toString().toLowerCase();
                    var name = ($(data.element).data('name') || '').toString().toLowerCase();
                    var units = $(data.element).data('units') || [];
                    var unitBarcodeMatch = units.some(function (u) {
                        return (u.barcode || '').toString().toLowerCase().indexOf(term) > -1;
                    });

                    if (text.indexOf(term) > -1 || code.indexOf(term) > -1 || barcode.indexOf(term) > -1 || name.indexOf(term) > -1 || unitBarcodeMatch) {
                        return data;
                    }
                    return null;
                }
            });

            // Focus on barcode input by default
            $('#barcodeScannerInput').focus();

            // Dedicated Barcode Scanner Input Handler
            $('#barcodeScannerInput').on('keydown', function (e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    const scanned = $(this).val().trim();
                    if (!scanned) return;

                    let matchedOption = null;
                    let matchedUnitId = null;
                    let matchedUnitName = '';

                    $('#quickProductSelect option').each(function () {
                        const val = $(this).val();
                        if (!val) return;
                        const code = ($(this).data('code') || '').toString().trim();
                        const barcode = ($(this).data('barcode') || '').toString().trim();
                        const units = $(this).data('units') || [];

                        // 1. Cek apakah barcode yang di-scan cocok dengan barcode salah satu satuan kemasan (Dus, Strip, dsb)
                        for (let i = 0; i < units.length; i++) {
                            const u = units[i];
                            const uBarcode = (u.barcode || '').toString().trim();
                            if (uBarcode && (uBarcode === scanned || uBarcode.toLowerCase() === scanned.toLowerCase())) {
                                matchedOption = $(this);
                                matchedUnitId = u.unit_id;
                                matchedUnitName = u.name;
                                return false; // break loop
                            }
                        }

                        // 2. Cek apakah cocok dengan barcode produk dasar atau kode obat
                        if (barcode === scanned || code === scanned || barcode.toLowerCase() === scanned.toLowerCase() || code.toLowerCase() === scanned.toLowerCase()) {
                            matchedOption = $(this);
                            const baseUnit = units.find(u => u.is_base || u.conversion_factor === 1);
                            if (baseUnit) {
                                matchedUnitId = baseUnit.unit_id;
                                matchedUnitName = baseUnit.name;
                            }
                            return false; // break loop
                        }
                    });

                    if (matchedOption) {
                        $('#quickProductSelect').val(matchedOption.val());
                        addProductToCart(matchedUnitId);
                        $('#barcodeScannerInput').val('');
                        if (typeof Swal !== 'undefined') {
                            const toast = Swal.mixin({
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 1500,
                                timerProgressBar: true
                            });
                            const unitText = matchedUnitName ? ` [${matchedUnitName}]` : '';
                            toast.fire({
                                icon: 'success',
                                title: matchedOption.data('name') + unitText + ' masuk keranjang'
                            });
                        }
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Barcode Tidak Ditemukan',
                                text: 'Obat dengan Barcode / Kode "' + scanned + '" tidak terdaftar.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        } else {
                            alert('Obat dengan Barcode / Kode "' + scanned + '" tidak terdaftar.');
                        }
                        $('#barcodeScannerInput').select();
                    }
                }
            });

            $('#payment_method').on('change', function () {
                calculateCheckout();
            });

            // Check if there is pre-filled paid_amount (e.g. from old input)
            const initPaid = $('#paid_amount').val();
            if (initPaid) {
                $('#paid_amount_display').val(formatFormattedNumber(initPaid));
            }

            $('#posForm').on('submit', function (e) {
                @if(!$activeShift)
                    e.preventDefault();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Shift Belum Dibuka',
                            text: 'Anda tidak dapat melakukan transaksi penjualan sebelum membuka shift kasir.',
                            confirmButtonText: 'Buka Shift Kasir Sekarang'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = "{{ route('shifts.open') }}";
                            }
                        });
                    } else {
                        alert('Shift kasir belum dibuka. Silakan buka shift kasir terlebih dahulu.');
                    }
                    return false;
                @endif

                            if (cart.length === 0) {
                    e.preventDefault();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Keranjang Kosong',
                            text: 'Silakan pilih minimal 1 obat untuk melakukan transaksi.'
                        });
                    } else {
                        alert('Keranjang kasir masih kosong. Silakan pilih minimal 1 obat.');
                    }
                    return false;
                }

                // Sync hidden inputs with parsed numeric values from display inputs
                const paidDisplayVal = $('#paid_amount_display').val();
                const parsedPaid = parseFormattedNumber(paidDisplayVal);
                $('#paid_amount').val(parsedPaid);

                const discDisplayVal = $('#trans_discount_display').val();
                const parsedDisc = parseFormattedNumber(discDisplayVal);
                $('#trans_discount').val(parsedDisc);

                let total = 0;
                cart.forEach(item => {
                    total += Math.max(0, (item.price * item.qty) - item.discount);
                });
                const grandTotal = Math.max(0, total - parsedDisc);

                if (parsedPaid < grandTotal) {
                    e.preventDefault();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Pembayaran Kurang',
                            text: 'Jumlah bayar (' + formatRupiah(parsedPaid) + ') lebih kecil dari total tagihan (' + formatRupiah(grandTotal) + '). Transaksi gagal.'
                        });
                    } else {
                        alert('Jumlah bayar (' + formatRupiah(parsedPaid) + ') lebih kecil dari Grand Total (' + formatRupiah(grandTotal) + '). Transaksi gagal.');
                    }
                    $('#paid_amount_display').focus();
                    return false;
                }

                // Cegah transaksi ganda akibat klik berulang / Enter berkali-kali
                if ($(this).data('submitted')) {
                    e.preventDefault();
                    return false;
                }
                $(this).data('submitted', true);
                $('#posSubmitButton').prop('disabled', true)
                    .html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan Transaksi...');
            });
        });
    </script>
@endpush