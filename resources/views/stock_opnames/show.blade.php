@extends('layouts.app')

@section('title', 'Rekonsiliasi Stok Opname ' . $stockOpname->opname_number)
@section('page_header', 'Rekonsiliasi & Input Hitung Fisik')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stock-opnames.index') }}">Stok Opname</a></li>
    <li class="breadcrumb-item active">{{ $stockOpname->opname_number }}</li>
@endsection

@section('content')
    <!-- Status Header Banner -->
    @if($stockOpname->isAdjusted())
        <div class="alert alert-success d-flex justify-content-between align-items-center shadow-sm mb-3">
            <div>
                <i class="fas fa-check-circle fa-lg mr-2"></i>
                <b>Sesi Stok Opname Telah Selesai:</b> Penyesuaian stok database telah dieksekusi pada
                <b>{{ $stockOpname->adjusted_at?->format('d/m/Y H:i') }}</b> oleh
                <b>{{ $stockOpname->adjuster?->name ?? 'Manager' }}</b>. Data telah dikunci.
            </div>
            <a href="{{ route('stock-opnames.print-report', $stockOpname->id) }}" target="_blank" class="btn btn-light font-weight-bold">
                <i class="fas fa-print mr-1 text-teal"></i> Cetak Berita Acara
            </a>
        </div>
    @elseif($stockOpname->isCancelled())
        <div class="alert alert-danger shadow-sm mb-3">
            <i class="fas fa-ban mr-2"></i> Sesi stok opname ini telah <b>dibatalkan</b> dan tidak dapat diedit lagi.
        </div>
    @endif

    <!-- Session Detail Card -->
    <div class="card shadow-sm border mb-3">
        <div class="card-body p-3">
            <div class="row align-items-center">
                <div class="col-md-3 border-right mb-2 mb-md-0">
                    <span class="text-xs text-muted text-uppercase font-weight-bold d-block">Nomor Opname</span>
                    <h5 class="font-weight-bold text-teal mb-0"><code>{{ $stockOpname->opname_number }}</code></h5>
                    <small class="text-muted"><i class="fas fa-calendar-alt mr-1"></i> {{ $stockOpname->opname_date->format('d F Y') }}</small>
                </div>
                <div class="col-md-3 border-right mb-2 mb-md-0">
                    <span class="text-xs text-muted text-uppercase font-weight-bold d-block">Petugas Pelaksana</span>
                    <span class="font-weight-bold text-dark d-block"><i class="fas fa-user mr-1 text-secondary"></i> {{ $stockOpname->user?->name }}</span>
                    <small class="text-muted">Lingkup: <b>{{ $stockOpname->category?->name ?? 'Semua Obat' }}</b></small>
                </div>
                <div class="col-md-2 border-right mb-2 mb-md-0 text-center">
                    <span class="text-xs text-muted text-uppercase font-weight-bold d-block">Status Sesi</span>
                    <span class="badge {{ $stockOpname->status_badge_class }} p-2" style="font-size: 0.85rem;">
                        {{ $stockOpname->status_label }}
                    </span>
                </div>
                <div class="col-md-4 text-md-right">
                    <div class="btn-group btn-group-sm mb-1">
                        <a href="{{ route('stock-opnames.print-worksheet', $stockOpname->id) }}" target="_blank" class="btn btn-light border font-weight-bold">
                            <i class="fas fa-clipboard-list mr-1 text-secondary"></i> Lembar Kerja
                        </a>
                        <a href="{{ route('stock-opnames.print-report', $stockOpname->id) }}" target="_blank" class="btn btn-light border font-weight-bold">
                            <i class="fas fa-print mr-1 text-teal"></i> Berita Acara
                        </a>
                    </div>
                    @if($stockOpname->isDraft())
                        <div class="mt-1">
                            <button type="button" class="btn btn-emerald btn-sm font-weight-bold shadow-sm" onclick="submitDraftForm()">
                                <i class="fas fa-save mr-1"></i> Simpan Hasil Hitung
                            </button>
                            <button type="button" class="btn btn-success btn-sm font-weight-bold shadow-sm ml-1" data-toggle="modal" data-target="#modalAdjust">
                                <i class="fas fa-check-double mr-1"></i> Terapkan Penyesuaian
                            </button>
                        </div>
                    @endif
                </div>
            </div>
            @if($stockOpname->notes)
                <div class="bg-light p-2 rounded mt-2 border text-xs text-muted">
                    <b>Catatan Sesi:</b> {{ $stockOpname->notes }}
                </div>
            @endif
        </div>
    </div>

    <!-- Live Metrics KPI Summary Bar -->
    <div class="row">
        <div class="col-md-3 col-6">
            <div class="small-box bg-white border shadow-sm p-3 mb-3">
                <span class="text-xs text-muted font-weight-bold text-uppercase d-block">Total Obat Diperiksa</span>
                <h4 class="font-weight-bold text-dark mb-0" id="metricTotal">{{ $stockOpname->total_items }}</h4>
                <small class="text-muted">Item Obat Terdaftar</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-white border shadow-sm p-3 mb-3">
                <span class="text-xs text-muted font-weight-bold text-uppercase d-block">Stok Cocok (Pas)</span>
                <h4 class="font-weight-bold text-success mb-0" id="metricMatched">{{ $stockOpname->matched_items }}</h4>
                <small class="text-success">Selisih 0</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-white border shadow-sm p-3 mb-3">
                <span class="text-xs text-muted font-weight-bold text-uppercase d-block">Obat Mengalami Selisih</span>
                <h4 class="font-weight-bold text-danger mb-0" id="metricDiff">{{ $stockOpname->difference_items }}</h4>
                <small class="text-danger">Perlu Penyesuaian</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-white border shadow-sm p-3 mb-3">
                <span class="text-xs text-muted font-weight-bold text-uppercase d-block">Total Valuasi Selisih (HPP)</span>
                <h4 class="font-weight-bold {{ $stockOpname->total_difference_value < 0 ? 'text-danger' : ($stockOpname->total_difference_value > 0 ? 'text-success' : 'text-dark') }} mb-0" id="metricVal">
                    {{ $stockOpname->total_difference_value < 0 ? '-' : ($stockOpname->total_difference_value > 0 ? '+' : '') }}Rp {{ number_format(abs($stockOpname->total_difference_value), 0, ',', '.') }}
                </h4>
                <small class="text-muted">Berdasarkan HPP Obat</small>
            </div>
        </div>
    </div>

    <!-- Main Reconciliation Table Card -->
    <div class="card card-outline card-teal shadow-sm">
        <div class="card-header bg-white py-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <h5 class="font-weight-bold text-dark mb-0 mr-3">
                        <i class="fas fa-list-ol text-teal mr-1"></i> Lembar Hitung Fisik Obat
                    </h5>
                    <!-- Filter Pill Button -->
                    <div class="btn-group btn-group-sm btn-group-toggle" data-toggle="buttons">
                        <label class="btn btn-outline-secondary {{ request('filter_diff') !== 'only_diff' ? 'active' : '' }}" onclick="window.location.href='{{ route('stock-opnames.show', $stockOpname->id) }}'">
                            <input type="radio" name="view_mode" checked> Semua ({{ $totalItemsCount }})
                        </label>
                        <label class="btn btn-outline-danger {{ request('filter_diff') === 'only_diff' ? 'active' : '' }}" onclick="window.location.href='{{ route('stock-opnames.show', ['stockOpname' => $stockOpname->id, 'filter_diff' => 'only_diff']) }}'">
                            <input type="radio" name="view_mode"> Hanya Selisih ({{ $diffItemsCount }})
                        </label>
                    </div>
                </div>

                <div class="form-inline mt-2 mt-md-0">
                    <input type="text" id="tableSearchInput" class="form-control form-control-sm" placeholder="Filter nama / kode..." onkeyup="filterTableRows(this.value)">
                </div>
            </div>
        </div>

        <form action="{{ route('stock-opnames.update-items', $stockOpname->id) }}" method="POST" id="opnameItemsForm">
            @csrf
            @method('PUT')

            <div class="card-body table-responsive p-0" style="max-height: 650px;">
                <table class="table table-sm table-head-fixed table-hover table-striped table-bordered mb-0" id="opnameItemsTable">
                    <thead class="bg-light font-weight-bold text-dark">
                        <tr>
                            <th style="width: 40px;" class="text-center">No</th>
                            <th style="width: 120px;">Kode</th>
                            <th style="width: 250px;">Nama Obat & Kemasan</th>
                            <th style="width: 130px;" class="text-right">Stok Sistem</th>
                            <th style="width: 160px;" class="text-center bg-teal-light">Hitung Fisik <span class="text-danger">*</span></th>
                            <th style="width: 120px;" class="text-center">Selisih Qty</th>
                            <th style="width: 120px;" class="text-right">HPP (Rp)</th>
                            <th style="width: 130px;" class="text-right">Valuasi Selisih</th>
                            <th style="width: 220px;">Alasan Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stockOpname->items as $index => $item)
                            @php
                                $prod = $item->product;
                                $unitShort = $prod?->unit?->short_name ?? $prod?->unit?->name ?? 'Pcs';
                                $availableUnitsJson = json_encode($prod?->available_units ?? []);
                            @endphp
                            <tr id="row_item_{{ $item->id }}" class="item-row {{ $item->difference_qty != 0 ? 'table-warning-row' : '' }}">
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td><code>{{ $prod?->code }}</code></td>
                                <td>
                                    <span class="font-weight-bold text-dark d-block">{{ $prod?->name }}</span>
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">
                                        {{ $prod?->formatted_stock_breakdown }}
                                    </small>
                                </td>
                                <td class="text-right font-weight-bold">
                                    <span id="sys_stock_{{ $item->id }}">{{ $item->system_stock }}</span>
                                    <small class="text-muted">{{ $unitShort }}</small>
                                </td>
                                <td class="text-center bg-light">
                                    @if($stockOpname->isDraft())
                                        <div class="input-group input-group-sm">
                                            <input type="number" min="0" step="1"
                                                name="items[{{ $item->id }}][physical_stock]"
                                                id="phys_input_{{ $item->id }}"
                                                class="form-control text-center font-weight-bold input-physical"
                                                value="{{ $item->physical_stock }}"
                                                data-id="{{ $item->id }}"
                                                data-system="{{ $item->system_stock }}"
                                                data-hpp="{{ $item->hpp }}"
                                                oninput="calculateRowDiff({{ $item->id }})">
                                            
                                            <!-- Multi-Unit Converter Button -->
                                            @if(count($prod?->available_units ?? []) > 1)
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-teal"
                                                        title="Kalkulator Hitung Kemasan (Dus / Strip)"
                                                        onclick="openUnitCalcModal({{ $item->id }}, '{{ addslashes($prod?->name) }}', {{ $availableUnitsJson }})">
                                                        <i class="fas fa-layer-group"></i>
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="font-weight-bold text-dark" style="font-size: 1rem;">
                                            {{ $item->physical_stock }}
                                        </span>
                                        <small class="text-muted">{{ $unitShort }}</small>
                                    @endif
                                </td>
                                <td class="text-center font-weight-bold" id="diff_qty_wrapper_{{ $item->id }}">
                                    @if($item->difference_qty > 0)
                                        <span class="badge badge-success px-2 py-1">+{{ $item->difference_qty }}</span>
                                    @elseif($item->difference_qty < 0)
                                        <span class="badge badge-danger px-2 py-1">{{ $item->difference_qty }}</span>
                                    @else
                                        <span class="badge badge-light border text-muted px-2 py-1">0 (Pas)</span>
                                    @endif
                                </td>
                                <td class="text-right text-muted font-weight-bold">
                                    Rp {{ number_format($item->hpp, 0, ',', '.') }}
                                </td>
                                <td class="text-right font-weight-bold" id="diff_val_wrapper_{{ $item->id }}">
                                    @if($item->difference_value > 0)
                                        <span class="text-success">+Rp {{ number_format($item->difference_value, 0, ',', '.') }}</span>
                                    @elseif($item->difference_value < 0)
                                        <span class="text-danger">-Rp {{ number_format(abs($item->difference_value), 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-muted">Rp 0</span>
                                    @endif
                                </td>
                                <td>
                                    @if($stockOpname->isDraft())
                                        <div class="d-flex" style="gap: 4px;">
                                            <select name="items[{{ $item->id }}][reason]" class="form-control form-control-sm" style="font-size: 0.78rem;">
                                                <option value="">-- Alasan Selisih --</option>
                                                <option value="Selisih Hitung Kasir" {{ $item->reason === 'Selisih Hitung Kasir' ? 'selected' : '' }}>Selisih Kasir</option>
                                                <option value="Obat Rusak / Pecah" {{ $item->reason === 'Obat Rusak / Pecah' ? 'selected' : '' }}>Obat Rusak/Pecah</option>
                                                <option value="Kadaluarsa / Expired" {{ $item->reason === 'Kadaluarsa / Expired' ? 'selected' : '' }}>Expired</option>
                                                <option value="Barang Hilang / Selisih Fisik" {{ $item->reason === 'Barang Hilang / Selisih Fisik' ? 'selected' : '' }}>Hilang/Selisih</option>
                                                <option value="Bonus PBF Belum Terinput" {{ $item->reason === 'Bonus PBF Belum Terinput' ? 'selected' : '' }}>Bonus PBF</option>
                                                <option value="Lainnya" {{ $item->reason === 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                                            </select>
                                            <input type="text" name="items[{{ $item->id }}][notes]" class="form-control form-control-sm"
                                                placeholder="Catatan..." value="{{ $item->notes }}" style="font-size: 0.78rem;">
                                        </div>
                                    @else
                                        @if($item->reason)
                                            <span class="badge badge-warning text-dark">{{ $item->reason }}</span>
                                        @endif
                                        @if($item->notes)
                                            <small class="text-muted d-block">{{ $item->notes }}</small>
                                        @endif
                                        @if(!$item->reason && !$item->notes)
                                            <span class="text-muted text-xs">-</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="fas fa-search fa-2x mb-2 text-secondary"></i>
                                    <p class="mb-0">Tidak ada item obat yang cocok dengan filter saat ini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($stockOpname->isDraft())
                <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3">
                    <a href="{{ route('stock-opnames.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar
                    </a>
                    <div>
                        <button type="submit" class="btn btn-emerald font-weight-bold px-4 shadow-sm">
                            <i class="fas fa-save mr-1"></i> Simpan Draft Hasil Hitung
                        </button>
                        <button type="button" class="btn btn-success font-weight-bold px-4 shadow-sm ml-2" data-toggle="modal" data-target="#modalAdjust">
                            <i class="fas fa-check-double mr-1"></i> Terapkan Penyesuaian Stok
                        </button>
                    </div>
                </div>
            @endif
        </form>
    </div>

    <!-- Modal Konfirmasi Penyesuaian Stok (Adjust Stock) -->
    @if($stockOpname->isDraft())
        <div class="modal fade" id="modalAdjust" tabindex="-1" role="dialog" aria-labelledby="modalAdjustLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title font-weight-bold" id="modalAdjustLabel">
                            <i class="fas fa-check-double mr-1"></i> Konfirmasi Penyesuaian Stok
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form action="{{ route('stock-opnames.adjust', $stockOpname->id) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="text-center mb-3">
                                <i class="fas fa-exclamation-circle fa-3x text-warning mb-2"></i>
                                <h5 class="font-weight-bold text-dark">Terapkan Hasil Stok Opname ke Database?</h5>
                                <p class="text-muted text-sm">
                                    Tindakan ini akan mengupdate stok obat pada database sesuai dengan angka hitung fisik di atas:
                                </p>
                            </div>
                            <ul class="list-group list-group-flush border text-sm mb-3">
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>Total Item Diperiksa:</span>
                                    <b class="text-dark">{{ $stockOpname->total_items }} Obat</b>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>Obat Mengalami Selisih:</span>
                                    <b class="text-danger">{{ $stockOpname->difference_items }} Obat</b>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>Valuasi Selisih HPP:</span>
                                    <b class="{{ $stockOpname->total_difference_value < 0 ? 'text-danger' : 'text-success' }}">
                                        {{ $stockOpname->total_difference_value < 0 ? '-' : ($stockOpname->total_difference_value > 0 ? '+' : '') }}Rp {{ number_format(abs($stockOpname->total_difference_value), 0, ',', '.') }}
                                    </b>
                                </li>
                            </ul>
                            <div class="alert alert-warning text-xs mb-0">
                                <i class="fas fa-shield-alt mr-1"></i>
                                <b>Catatan:</b> Setelah penyesuaian diterapkan, batch obat akan disesuaikan otomatis (FEFO untuk stok minus) dan sesi stok opname ini akan <b>terkunci permanen</b> sebagai arsip audit.
                            </div>
                        </div>
                        <div class="modal-footer bg-light d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success font-weight-bold px-4">
                                <i class="fas fa-check mr-1"></i> Ya, Terapkan Penyesuaian
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Multi-Unit Calculator -->
        <div class="modal fade" id="modalUnitCalc" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-teal text-white py-2">
                        <h6 class="modal-title font-weight-bold" id="unitCalcTitle">
                            <i class="fas fa-calculator mr-1"></i> Hitung Stok Multi-Satuan
                        </h6>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body p-3">
                        <p class="text-muted text-xs mb-3">
                            Masukkan jumlah fisik yang Anda temukan di rak berdasarkan masing-masing kemasan. Sistem akan otomatis menjumlahkannya ke satuan terkecil.
                        </p>
                        <div id="unitCalcInputsContainer">
                            <!-- Dynamic inputs for Dus, Strip, Tablet -->
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded border">
                            <span class="font-weight-bold text-dark text-sm">Total Satuan Terkecil:</span>
                            <span class="font-weight-bold text-teal" style="font-size: 1.3rem;" id="calcResultDisplay">0</span>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-teal btn-sm font-weight-bold" onclick="applyUnitCalcResult()">
                            <i class="fas fa-check mr-1"></i> Terapkan ke Kolom Fisik
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        function calculateRowDiff(itemId) {
            const input = document.getElementById(`phys_input_${itemId}`);
            if (!input) return;

            const physVal = parseInt(input.value) || 0;
            const sysVal = parseInt(input.getAttribute('data-system')) || 0;
            const hpp = parseFloat(input.getAttribute('data-hpp')) || 0;

            const diff = physVal - sysVal;
            const diffVal = diff * hpp;

            // Update Difference Qty Badge
            const qtyWrapper = document.getElementById(`diff_qty_wrapper_${itemId}`);
            if (diff > 0) {
                qtyWrapper.innerHTML = `<span class="badge badge-success px-2 py-1">+${new Intl.NumberFormat('id-ID').format(diff)}</span>`;
            } else if (diff < 0) {
                qtyWrapper.innerHTML = `<span class="badge badge-danger px-2 py-1">${new Intl.NumberFormat('id-ID').format(diff)}</span>`;
            } else {
                qtyWrapper.innerHTML = `<span class="badge badge-light border text-muted px-2 py-1">0 (Pas)</span>`;
            }

            // Update Difference Value (HPP)
            const valWrapper = document.getElementById(`diff_val_wrapper_${itemId}`);
            const formattedVal = new Intl.NumberFormat('id-ID').format(Math.abs(diffVal));
            if (diffVal > 0) {
                valWrapper.innerHTML = `<span class="text-success">+Rp ${formattedVal}</span>`;
            } else if (diffVal < 0) {
                valWrapper.innerHTML = `<span class="text-danger">-Rp ${formattedVal}</span>`;
            } else {
                valWrapper.innerHTML = `<span class="text-muted">Rp 0</span>`;
            }

            // Highlight row if difference
            const row = document.getElementById(`row_item_${itemId}`);
            if (diff !== 0) {
                row.classList.add('table-warning-row');
            } else {
                row.classList.remove('table-warning-row');
            }

            recalculateLiveKPIs();
        }

        function recalculateLiveKPIs() {
            let totalItems = 0;
            let matchedItems = 0;
            let diffItems = 0;
            let totalVal = 0;

            $('.input-physical').each(function () {
                totalItems++;
                const phys = parseInt($(this).val()) || 0;
                const sys = parseInt($(this).data('system')) || 0;
                const hpp = parseFloat($(this).data('hpp')) || 0;
                const diff = phys - sys;

                if (diff === 0) {
                    matchedItems++;
                } else {
                    diffItems++;
                    totalVal += (diff * hpp);
                }
            });

            $('#metricMatched').text(matchedItems);
            $('#metricDiff').text(diffItems);

            const prefix = totalVal < 0 ? '-' : (totalVal > 0 ? '+' : '');
            $('#metricVal').text(`${prefix}Rp ${new Intl.NumberFormat('id-ID').format(Math.abs(totalVal))}`);
            if (totalVal < 0) {
                $('#metricVal').removeClass('text-success text-dark').addClass('text-danger');
            } else if (totalVal > 0) {
                $('#metricVal').removeClass('text-danger text-dark').addClass('text-success');
            } else {
                $('#metricVal').removeClass('text-danger text-success').addClass('text-dark');
            }
        }

        function submitDraftForm() {
            $('#opnameItemsForm').submit();
        }

        function filterTableRows(query) {
            const q = query.toLowerCase().trim();
            $('#opnameItemsTable tbody tr.item-row').each(function () {
                const text = $(this).text().toLowerCase();
                if (text.includes(q)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }

        // Multi-Unit Converter Modal Logic
        let activeCalcItemId = null;
        let activeCalcUnits = [];

        function openUnitCalcModal(itemId, productName, units) {
            activeCalcItemId = itemId;
            activeCalcUnits = units || [];

            $('#unitCalcTitle').html(`<i class="fas fa-calculator mr-1"></i> Hitung Kemasan: <b>${productName}</b>`);

            let html = '';
            // Sort higher conversion factor first
            activeCalcUnits.sort((a, b) => b.conversion_factor - a.conversion_factor);

            activeCalcUnits.forEach((u, idx) => {
                const factor = u.conversion_factor || 1;
                html += `
                    <div class="form-group row align-items-center mb-2">
                        <label class="col-sm-5 col-form-label font-weight-bold text-dark text-sm">
                            ${u.name} ${factor > 1 ? `<small class="text-muted">(isi ${factor})</small>` : '<small class="text-teal">(Satuan Terkecil)</small>'}:
                        </label>
                        <div class="col-sm-7">
                            <div class="input-group input-group-sm">
                                <input type="number" min="0" step="1" class="form-control text-center font-weight-bold calc-unit-input"
                                    data-factor="${factor}" value="0" oninput="updateUnitCalcResult()">
                                <div class="input-group-append"><span class="input-group-text">${u.short_name || u.name}</span></div>
                            </div>
                        </div>
                    </div>
                `;
            });

            $('#unitCalcInputsContainer').html(html);
            $('#calcResultDisplay').text('0');
            $('#modalUnitCalc').modal('show');
        }

        function updateUnitCalcResult() {
            let total = 0;
            $('.calc-unit-input').each(function () {
                const qty = parseInt($(this).val()) || 0;
                const factor = parseInt($(this).data('factor')) || 1;
                total += (qty * factor);
            });

            $('#calcResultDisplay').text(new Intl.NumberFormat('id-ID').format(total));
        }

        function applyUnitCalcResult() {
            let total = 0;
            $('.calc-unit-input').each(function () {
                const qty = parseInt($(this).val()) || 0;
                const factor = parseInt($(this).data('factor')) || 1;
                total += (qty * factor);
            });

            if (activeCalcItemId) {
                const input = $(`#phys_input_${activeCalcItemId}`);
                input.val(total);
                calculateRowDiff(activeCalcItemId);
            }

            $('#modalUnitCalc').modal('hide');
        }
    </script>
@endpush
