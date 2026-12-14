@extends('layouts.app')

@section('title', 'Ubah Faktur Pembelian: ' . $purchase->invoice_number)
@section('page_header', 'Ubah Faktur Pembelian dari PBF (Supplier)')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}">Faktur Pembelian</a></li>
    <li class="breadcrumb-item"><a href="{{ route('purchases.show', $purchase->id) }}">{{ $purchase->invoice_number }}</a></li>
    <li class="breadcrumb-item active">Ubah Faktur</li>
@endsection

@push('styles')
    <style>
        .table-items th {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background-color: #0f172a;
            color: #f8fafc;
            vertical-align: middle;
        }

        .table-items td {
            vertical-align: middle;
            padding: 6px;
        }

        .calculated-field {
            background-color: #f1f5f9;
            font-weight: bold;
        }

        .item-row:hover {
            background-color: #f8fafc;
        }
    </style>
@endpush

@section('content')
    <!-- Info Banner Edit Hari yang Sama -->
    <div class="alert alert-warning border-warning shadow-sm mb-3">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle fa-2x text-warning mr-3"></i>
            <div>
                <h6 class="font-weight-bold mb-1 text-dark">Mode Ubah Faktur Pembelian</h6>
                <p class="mb-0 text-dark text-sm">
                    Faktur ini dibuat pada <b>{{ $purchase->created_at->format('d/m/Y H:i') }} WIB</b> (Hari ini). 
                    Sesuai kebijakan apotek, faktur hanya dapat diubah pada hari yang sama saat faktur ditambahkan.
                    Perubahan jumlah obat akan otomatis menyesuaikan stok batch dan harga pokok produk.
                </p>
            </div>
        </div>
    </div>

    <form action="{{ route('purchases.update', $purchase->id) }}" method="POST" id="purchaseInvoiceForm">
        @csrf
        @method('PUT')

        <!-- Header Faktur Box -->
        <div class="card card-outline card-warning shadow-sm mb-3">
            <div class="card-header bg-light">
                <h3 class="card-title font-weight-bold text-dark">
                    <i class="fas fa-edit text-warning mr-1"></i> Informasi Header Faktur
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- Nomor Faktur -->
                    <div class="col-md-3 form-group">
                        <label for="invoice_number" class="font-weight-bold">Nomor Faktur PBF <span class="text-danger">*</span></label>
                        <input type="text" name="invoice_number" id="invoice_number"
                            class="form-control @error('invoice_number') is-invalid @enderror"
                            value="{{ old('invoice_number', $purchase->invoice_number) }}" placeholder="Contoh: INV-KF-2026/08/001" required>
                        @error('invoice_number') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>

                    <!-- PBF Distributor -->
                    <div class="col-md-3 form-group">
                        <label for="pbf_id" class="font-weight-bold">Distributor PBF <span class="text-danger">*</span></label>
                        <select name="pbf_id" id="pbf_id" class="form-control select2" required onchange="handlePbfChange()">
                            <option value="">-- Pilih PBF Supplier --</option>
                            @foreach($pbfs as $pbf)
                                <option value="{{ $pbf->id }}" data-term="{{ $pbf->payment_term_days }}" {{ (int) old('pbf_id', $purchase->pbf_id) === $pbf->id ? 'selected' : '' }}>
                                    {{ $pbf->name }} ({{ $pbf->termin_label }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Jenis Faktur (Reguler vs Konsinyasi) -->
                    <div class="col-md-2 form-group">
                        <label for="is_consignment" class="font-weight-bold">Jenis Faktur <span class="text-danger">*</span></label>
                        <select name="is_consignment" id="is_consignment" class="form-control font-weight-bold" onchange="handleJenisFakturChange()">
                            <option value="0" {{ old('is_consignment', $purchase->is_consignment ? '1' : '0') === '0' ? 'selected' : '' }}>Reguler (Beli Putus)</option>
                            <option value="1" {{ old('is_consignment', $purchase->is_consignment ? '1' : '0') === '1' ? 'selected' : '' }} class="text-info">Konsinyasi (Titipan PBF)</option>
                        </select>
                    </div>

                    <!-- Tanggal Faktur -->
                    <div class="col-md-2 form-group">
                        <label for="invoice_date" class="font-weight-bold">Tanggal Faktur <span class="text-danger">*</span></label>
                        <input type="date" name="invoice_date" id="invoice_date" class="form-control"
                            value="{{ old('invoice_date', $purchase->invoice_date->format('Y-m-d')) }}" required onchange="handlePbfChange()">
                    </div>

                    <!-- Jatuh Tempo -->
                    <div class="col-md-2 form-group">
                        <label for="due_date" class="font-weight-bold">Jatuh Tempo <span class="text-danger">*</span></label>
                        <input type="date" name="due_date" id="due_date" class="form-control"
                            value="{{ old('due_date', $purchase->due_date->format('Y-m-d')) }}" required>
                    </div>
                </div>

                <div class="row">
                    <!-- Status Pembayaran -->
                    <div class="col-md-3 form-group">
                        <label for="payment_status" class="font-weight-bold">Status Bayar Pembelian <span class="text-danger">*</span></label>
                        <select name="payment_status" id="payment_status" class="form-control">
                            <option value="unpaid" {{ old('payment_status', $purchase->payment_status) === 'unpaid' ? 'selected' : '' }}>Belum Lunas (Kredit)</option>
                            <option value="paid" {{ old('payment_status', $purchase->payment_status) === 'paid' ? 'selected' : '' }}>Lunas (Tunai/Transfer)</option>
                        </select>
                    </div>

                    <div class="col-md-9 form-group">
                        <label for="notes" class="text-sm font-weight-bold text-muted">Catatan Tambahan Faktur</label>
                        <input type="text" name="notes" id="notes" class="form-control form-control-sm"
                            placeholder="Catatan faktur, nomor PO, dll..." value="{{ old('notes', $purchase->notes) }}">
                    </div>
                </div>

                <!-- Info Alert untuk Faktur Konsinyasi -->
                <div id="consignmentAlert" class="alert alert-info border-info mb-0 {{ $purchase->is_consignment ? '' : 'd-none' }}" role="alert">
                    <i class="fas fa-handshake mr-1"></i>
                    <strong>Faktur Konsinyasi (Titipan PBF):</strong> Obat yang dimasukkan dari faktur ini ditandai sebagai produk titipan dari PBF terpilih. Tagihan pembayaran akan dihitung otomatis di <strong>Laporan Tagihan Konsinyasi</strong> saat obat terjual di kasir.
                </div>
            </div>
        </div>

        <!-- Detail Barang Faktur Table -->
        <div class="card card-outline card-primary shadow-sm mb-3">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h3 class="card-title font-weight-bold text-dark mb-0">
                    <i class="fas fa-boxes text-primary mr-1"></i> Rincian Barang Faktur (Auto HPP, Margin & Harga Jual)
                </h3>
                <button type="button" class="btn btn-sm btn-emerald" onclick="addRow()">
                    <i class="fas fa-plus mr-1"></i> Tambah Baris Obat
                </button>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-bordered table-items mb-0" id="itemsTable">
                    <thead>
                        <tr>
                            <th style="width: 18%;">Obat / Produk</th>
                            <th style="width: 9%;">No. Batch</th>
                            <th style="width: 9%;">Exp Date</th>
                            <th style="width: 11%;">Satuan Beli</th>
                            <th style="width: 7%;">Qty Beli</th>
                            <th style="width: 9%;">Harga Beli (Rp)</th>
                            <th style="width: 5%;">Diskon %</th>
                            <th style="width: 5%;">PPN %</th>
                            <th style="width: 8%;" class="bg-dark text-warning">HPP Faktur</th>
                            <th style="width: 5%;" class="bg-dark text-success">Margin %</th>
                            <th style="width: 8%;" class="bg-dark text-success">Harga Jual</th>
                            <th style="width: 9%;">Subtotal (Rp)</th>
                            <th style="width: 2%;" class="text-center"><i class="fas fa-trash"></i></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <!-- Dynamic Rows will be inserted here -->
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white text-left py-2">
                <button type="button" class="btn btn-outline-success btn-sm" onclick="addRow()">
                    <i class="fas fa-plus-circle mr-1"></i> Tambah Baris Barang Lagi
                </button>
            </div>
        </div>

        <!-- Grand Total & Summary Box -->
        <div class="row">
            <div class="col-lg-6">
                <div class="card bg-light border shadow-sm">
                    <div class="card-body">
                        <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-info-circle text-info mr-1"></i> Keterangan Alur Perhitungan Otomatis:</h6>
                        <ul class="text-xs text-muted mb-0 pl-3">
                            <li><b>HPP (Harga Pokok Pembelian)</b> = <code>(Harga Beli - Diskon) + PPN</code></li>
                            <li><b>Margin Keuntungan</b> = Nilai persentase margin yang dapat diedit bebas per baris obat. Default diambil dari Master Obat &rarr; Kategori &rarr; Apotek ({{ $defaultMargin }}%).</li>
                            <li><b>Harga Jual Otomatis</b> = <code>HPP &times; (1 + Margin / 100)</code></li>
                            <li>Saat faktur diperbarui, <b>stok batch disinkronkan</b> dan <b>harga master obat diperbarui</b>.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card card-outline card-warning shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="font-weight-bold">Subtotal Barang:</span>
                            <span class="font-weight-bold" id="labelSubtotal">Rp {{ number_format($purchase->subtotal, 0, ',', '.') }}</span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">Potongan / Diskon Faktur (Rp):</span>
                            <input type="number" step="0.01" min="0" name="discount_amount" id="invoice_discount"
                                class="form-control form-control-sm text-right font-weight-bold" style="width: 150px;"
                                value="{{ old('discount_amount', $purchase->discount_amount) }}" oninput="calculateGrandTotal()">
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted">PPN Faktur Keseluruhan (%):</span>
                            <div class="input-group input-group-sm" style="width: 150px;">
                                <input type="number" step="0.01" min="0" max="100" name="tax_percent"
                                    id="invoice_tax_percent" class="form-control text-right"
                                    value="{{ old('tax_percent', $purchase->tax_percent) }}" oninput="calculateGrandTotal()">
                                <div class="input-group-append"><span class="input-group-text">%</span></div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="font-weight-bold text-dark mb-0">Total Faktur:</h4>
                            <h3 class="font-weight-bold text-success mb-0" id="labelGrandTotal">Rp {{ number_format($purchase->grand_total, 0, ',', '.') }}</h3>
                        </div>
                    </div>
                    <div class="card-footer bg-light d-flex justify-content-between">
                        <a href="{{ route('purchases.show', $purchase->id) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left mr-1"></i> Batal & Kembali
                        </a>
                        <button type="submit" class="btn btn-warning btn-lg px-4 font-weight-bold shadow-sm">
                            <i class="fas fa-check-circle mr-1"></i> Simpan Perubahan Faktur
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        const productsList = {!! json_encode($products->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'code' => $p->code,
                'unit_id' => $p->unit_id,
                'unit_name' => $p->unit?->name ?? 'Satuan',
                'base_unit_short' => $p->unit?->short_name ?? $p->unit?->name ?? 'Pcs',
                'available_units' => $p->available_units,
                'effective_margin' => (float) $p->effective_margin,
                'last_purchase_price' => (float) $p->last_purchase_price,
                'last_hpp' => (float) $p->last_hpp,
                'selling_price' => (float) $p->selling_price,
            ];
        })) !!};

        const existingItems = {!! json_encode($purchase->items->map(function ($item) {
            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'unit_id' => $item->unit_id,
                'conversion_factor' => $item->conversion_factor,
                'batch_no' => $item->batch_no,
                'expired_date' => $item->expired_date ? $item->expired_date->format('Y-m-d') : '',
                'qty' => $item->qty,
                'purchase_price' => (float) $item->purchase_price,
                'discount_percent' => (float) $item->discount_percent,
                'discount_amount' => (float) $item->discount_amount,
                'tax_percent' => (float) $item->tax_percent,
                'margin_percent' => (float) $item->margin_percent,
                'hpp' => (float) $item->hpp,
                'selling_price' => (float) $item->selling_price,
                'subtotal' => (float) $item->subtotal,
            ];
        })) !!};

        let rowIndex = 0;
        const priceRoundingStep = {{ $sellingPriceRounding ?? 500 }};

        function applyPriceRounding(price, step = priceRoundingStep) {
            if (!step || step <= 1) return Math.round(price);
            return Math.ceil(price / step) * step;
        }

        function handleJenisFakturChange() {
            const val = $('#is_consignment').val();
            if (val === '1') {
                $('#consignmentAlert').removeClass('d-none');
            } else {
                $('#consignmentAlert').addClass('d-none');
            }
        }

        function handlePbfChange() {
            const selected = $('#pbf_id').find(':selected');
            const termDays = parseInt(selected.data('term')) || 0;
            const invDateStr = $('#invoice_date').val();

            if (invDateStr) {
                const invDate = new Date(invDateStr);
                invDate.setDate(invDate.getDate() + termDays);
                const yyyy = invDate.getFullYear();
                const mm = String(invDate.getMonth() + 1).padStart(2, '0');
                const dd = String(invDate.getDate()).padStart(2, '0');
                $('#due_date').val(`${yyyy}-${mm}-${dd}`);
            }
        }

        function addRow(prefillData = null) {
            const idx = rowIndex++;
            const itemIdHidden = prefillData && prefillData.id 
                ? `<input type="hidden" name="items[${idx}][id]" value="${prefillData.id}">` 
                : '';

            const rowHtml = `
                <tr class="item-row" id="row_${idx}">
                    <td>
                        ${itemIdHidden}
                        <select name="items[${idx}][product_id]" class="form-control form-control-sm select2 product-select" id="prod_${idx}" required onchange="onProductSelect(${idx})">
                            <option value="">-- Pilih Obat --</option>
                            ${productsList.map(p => `<option value="${p.id}" ${prefillData && prefillData.product_id === p.id ? 'selected' : ''}>${p.name} (${p.code})</option>`).join('')}
                        </select>
                    </td>
                    <td>
                        <input type="text" name="items[${idx}][batch_no]" class="form-control form-control-sm font-weight-bold" placeholder="No. Batch" required value="${prefillData ? prefillData.batch_no : 'BATCH-' + Math.floor(100000 + Math.random() * 900000)}">
                    </td>
                    <td>
                        <input type="date" name="items[${idx}][expired_date]" class="form-control form-control-sm" required value="${prefillData ? prefillData.expired_date : getDefaultExpDate()}">
                    </td>
                    <td>
                        <select name="items[${idx}][unit_id]" class="form-control form-control-sm font-weight-bold" id="unit_${idx}" onchange="onUnitChange(${idx})">
                            <option value="">-- Satuan --</option>
                        </select>
                        <input type="hidden" name="items[${idx}][conversion_factor]" id="factor_${idx}" value="${prefillData ? prefillData.conversion_factor : 1}">
                        <small class="text-teal font-weight-bold d-block mt-1" id="konversi_hint_${idx}"></small>
                    </td>
                    <td>
                        <input type="number" min="1" name="items[${idx}][qty]" id="qty_${idx}" class="form-control form-control-sm text-center font-weight-bold" value="${prefillData ? prefillData.qty : 1}" required oninput="calculateRow(${idx})">
                    </td>
                    <td>
                        <input type="number" step="0.01" min="0" name="items[${idx}][purchase_price]" id="price_${idx}" class="form-control form-control-sm text-right" placeholder="0" value="${prefillData ? prefillData.purchase_price : ''}" required oninput="calculateRow(${idx})">
                        <small class="text-muted d-block mt-1" id="price_hint_${idx}"></small>
                    </td>
                    <td>
                        <input type="number" step="0.01" min="0" max="100" name="items[${idx}][discount_percent]" id="disc_${idx}" class="form-control form-control-sm text-center" value="${prefillData ? prefillData.discount_percent : 0}" oninput="calculateRow(${idx})">
                        <input type="hidden" name="items[${idx}][discount_amount]" id="disc_amt_${idx}" value="${prefillData ? prefillData.discount_amount : 0}">
                    </td>
                    <td>
                        <input type="number" step="0.01" min="0" max="100" name="items[${idx}][tax_percent]" id="tax_${idx}" class="form-control form-control-sm text-center" value="${prefillData ? prefillData.tax_percent : 0}" oninput="calculateRow(${idx})">
                        <input type="hidden" name="items[${idx}][tax_amount]" id="tax_amt_${idx}" value="0">
                    </td>
                    <td>
                        <input type="text" id="hpp_display_${idx}" class="form-control form-control-sm text-right calculated-field text-secondary" readonly value="Rp 0">
                        <input type="hidden" name="items[${idx}][hpp]" id="hpp_${idx}" value="0">
                        <small class="text-muted d-block mt-1" id="hpp_base_hint_${idx}"></small>
                    </td>
                    <td>
                        <input type="number" step="0.01" min="0" max="1000" name="items[${idx}][margin_percent]" id="margin_${idx}" class="form-control form-control-sm text-center font-weight-bold text-success" value="${prefillData ? prefillData.margin_percent : 20}" required oninput="calculateRow(${idx})">
                    </td>
                    <td>
                        <input type="text" id="sell_display_${idx}" class="form-control form-control-sm text-right calculated-field text-success" readonly value="Rp 0">
                        <input type="hidden" name="items[${idx}][selling_price]" id="sell_${idx}" value="0">
                    </td>
                    <td>
                        <input type="text" id="subtotal_display_${idx}" class="form-control form-control-sm text-right font-weight-bold" readonly value="Rp 0">
                        <input type="hidden" name="items[${idx}][subtotal]" id="subtotal_${idx}" value="0">
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeRow(${idx})">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </td>
                </tr>
            `;

            $('#itemsBody').append(rowHtml);

            $(`#prod_${idx}`).select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            if (prefillData && prefillData.product_id) {
                populateUnitsForProduct(idx, prefillData.product_id, prefillData.unit_id, prefillData.conversion_factor);
                calculateRow(idx);
            }
        }

        function removeRow(idx) {
            if ($('#itemsBody tr').length > 1) {
                $(`#row_${idx}`).remove();
                calculateGrandTotal();
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Minimal 1 Item',
                    text: 'Faktur pembelian harus memiliki minimal 1 item obat.',
                });
            }
        }

        function getDefaultExpDate() {
            const d = new Date();
            d.setFullYear(d.getFullYear() + 2);
            return d.toISOString().split('T')[0];
        }

        function populateUnitsForProduct(idx, prodId, targetUnitId = null, targetFactor = null) {
            const prod = productsList.find(p => p.id === prodId);
            if (!prod) return;

            const unitSelect = $(`#unit_${idx}`);
            unitSelect.empty();

            if (prod.available_units && prod.available_units.length > 0) {
                const sortedUnits = [...prod.available_units].sort((a, b) => b.conversion_factor - a.conversion_factor);

                sortedUnits.forEach(u => {
                    let optText = u.conversion_factor > 1 
                        ? `${u.name} (isi ${u.conversion_factor} ${prod.base_unit_short})` 
                        : `${u.name} (Satuan Terkecil)`;
                    unitSelect.append(`<option value="${u.unit_id}" data-factor="${u.conversion_factor}" data-name="${u.name}">${optText}</option>`);
                });

                if (targetUnitId) {
                    unitSelect.val(targetUnitId);
                } else {
                    const largest = sortedUnits[0];
                    unitSelect.val(largest.unit_id);
                }

                const selectedOpt = unitSelect.find(':selected');
                const factor = targetFactor || parseInt(selectedOpt.data('factor')) || 1;
                $(`#factor_${idx}`).val(factor);

                if (factor > 1) {
                    $(`#konversi_hint_${idx}`).text(`1 ${selectedOpt.data('name')} = ${factor} ${prod.base_unit_short}`);
                } else {
                    $(`#konversi_hint_${idx}`).text('');
                }
            } else {
                unitSelect.append(`<option value="${prod.unit_id}" data-factor="1" data-name="${prod.unit_name}">${prod.unit_name} (Satuan Terkecil)</option>`);
                unitSelect.val(prod.unit_id);
                $(`#factor_${idx}`).val(1);
                $(`#konversi_hint_${idx}`).text('');
            }
        }

        function onProductSelect(idx) {
            const prodId = parseInt($(`#prod_${idx}`).val());
            const prod = productsList.find(p => p.id === prodId);

            if (prod) {
                $(`#margin_${idx}`).val(prod.effective_margin);
                populateUnitsForProduct(idx, prodId);

                const unitSelect = $(`#unit_${idx}`);
                const factor = parseInt($(`#factor_${idx}`).val()) || 1;

                if (prod.last_purchase_price > 0) {
                    $(`#price_${idx}`).val(roundNumber(prod.last_purchase_price * factor));
                } else {
                    $(`#price_${idx}`).val('');
                }

                calculateRow(idx);
            }
        }

        function onUnitChange(idx) {
            const prodId = parseInt($(`#prod_${idx}`).val());
            const prod = productsList.find(p => p.id === prodId);
            const unitSelect = $(`#unit_${idx}`);
            const selectedOpt = unitSelect.find(':selected');
            const factor = parseInt(selectedOpt.data('factor')) || 1;
            $(`#factor_${idx}`).val(factor);

            if (prod) {
                if (factor > 1) {
                    $(`#konversi_hint_${idx}`).text(`1 ${selectedOpt.data('name')} = ${factor} ${prod.base_unit_short}`);
                } else {
                    $(`#konversi_hint_${idx}`).text('');
                }

                if (prod.last_purchase_price > 0) {
                    $(`#price_${idx}`).val(roundNumber(prod.last_purchase_price * factor));
                }
            }

            calculateRow(idx);
        }

        function calculateRow(idx) {
            const qty = parseFloat($(`#qty_${idx}`).val()) || 0;
            const price = parseFloat($(`#price_${idx}`).val()) || 0;
            const discPct = parseFloat($(`#disc_${idx}`).val()) || 0;
            const taxPct = parseFloat($(`#tax_${idx}`).val()) || 0;
            const marginPct = parseFloat($(`#margin_${idx}`).val()) || 0;
            const factor = parseInt($(`#factor_${idx}`).val()) || 1;

            const prodId = parseInt($(`#prod_${idx}`).val());
            const prod = productsList.find(p => p.id === prodId);
            const baseUnitShort = prod ? prod.base_unit_short : 'Satuan Terkecil';

            const discAmt = (price * discPct) / 100;
            $(`#disc_amt_${idx}`).val(discAmt.toFixed(2));

            const priceAfterDisc = Math.max(0, price - discAmt);
            const taxAmt = (priceAfterDisc * taxPct) / 100;
            $(`#tax_amt_${idx}`).val(taxAmt.toFixed(2));

            const hpp = priceAfterDisc + taxAmt;
            $(`#hpp_${idx}`).val(hpp.toFixed(2));
            $(`#hpp_display_${idx}`).val(formatRupiah(hpp));

            if (factor > 1) {
                const baseHpp = hpp / factor;
                $(`#hpp_base_hint_${idx}`).text(`HPP Base: ${formatRupiah(baseHpp)} / ${baseUnitShort}`);
            } else {
                $(`#hpp_base_hint_${idx}`).text('');
            }

            const rawSellingPrice = hpp * (1 + (marginPct / 100));
            const sellingPrice = applyPriceRounding(rawSellingPrice);
            $(`#sell_${idx}`).val(sellingPrice);
            $(`#sell_display_${idx}`).val(formatRupiah(sellingPrice));

            const subtotal = hpp * qty;
            $(`#subtotal_${idx}`).val(subtotal.toFixed(2));
            $(`#subtotal_display_${idx}`).val(formatRupiah(subtotal));

            calculateGrandTotal();
        }

        function calculateGrandTotal() {
            let totalSubtotal = 0;
            $('input[id^="subtotal_"]').each(function () {
                totalSubtotal += parseFloat($(this).val()) || 0;
            });

            $('#labelSubtotal').text(formatRupiah(totalSubtotal));

            const invDiscount = parseFloat($('#invoice_discount').val()) || 0;
            const invTaxPct = parseFloat($('#invoice_tax_percent').val()) || 0;

            const baseForTax = Math.max(0, totalSubtotal - invDiscount);
            const invTaxAmt = (baseForTax * invTaxPct) / 100;

            const grandTotal = Math.max(0, totalSubtotal - invDiscount + invTaxAmt);
            $('#labelGrandTotal').text(formatRupiah(grandTotal));
        }

        function formatRupiah(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function roundNumber(num) {
            return Math.round(num * 100) / 100;
        }

        $(document).ready(function () {
            $('.select2').select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            // Populate existing items
            if (existingItems && existingItems.length > 0) {
                existingItems.forEach(item => {
                    addRow(item);
                });
            } else {
                addRow();
            }

            calculateGrandTotal();
        });
    </script>
@endpush
