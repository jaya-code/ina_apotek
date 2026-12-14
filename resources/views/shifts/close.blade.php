@extends('layouts.app')

@section('title', 'Tutup Shift Kasir #' . $shift->id)
@section('page_header', 'Form Penutupan Shift Kasir (Closing Shift)')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('shifts.index') }}">Shift Kasir</a></li>
    <li class="breadcrumb-item active">Tutup Shift #{{ $shift->id }}</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="card card-outline card-danger shadow-lg">
                <div class="card-header bg-white text-center py-3">
                    <div class="mb-2">
                        <span class="btn btn-danger btn-circle p-3 rounded-circle" style="background-color: #dc2626;">
                            <i class="fas fa-door-closed fa-2x text-white"></i>
                        </span>
                    </div>
                    <h4 class="font-weight-bold text-dark mb-0">Tutup Shift Kasir #{{ $shift->id }}</h4>
                    <p class="text-muted text-sm mb-0">Petugas: <b>{{ $shift->user?->name }}</b> | Mulai:
                        {{ $shift->start_time->format('d/m/Y H:i') }}
                    </p>
                </div>

                <form action="{{ route('shifts.close.post', $shift->id) }}" method="POST" id="closeShiftForm">
                    @csrf
                    <div class="card-body p-4">
                        <!-- Rekap Penjualan Shift Ini -->
                        <h5 class="text-dark font-weight-bold mb-3">
                            <i class="fas fa-chart-pie text-info mr-1"></i> Ringkasan Transaksi Selama Shift Ini:
                        </h5>

                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <div class="p-3 bg-light rounded border h-100">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Modal Kas Awal:</span>
                                        <span class="font-weight-bold">Rp
                                            {{ number_format($shift->starting_cash, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Penjualan Tunai (Cash):</span>
                                        <span class="badge badge-secondary p-1 font-weight-bold"><i
                                                class="fas fa-eye-slash mr-1"></i> Disembunyikan (Blind Closing)</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Penjualan Non-Tunai (QRIS/Trf):</span>
                                        <span class="font-weight-bold text-info">Rp
                                            {{ number_format($shift->non_cash_sales, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Jumlah Struk Transaksi:</span>
                                        <span class="badge badge-light border">{{ $shift->transactions_count }}
                                            Transaksi</span>
                                    </div>
                                    <hr class="my-2">
                                    <div class="d-flex justify-content-between font-weight-bold">
                                        <span>Total Omset Penjualan:</span>
                                        <span class="badge badge-secondary p-1 font-weight-bold"><i
                                                class="fas fa-lock mr-1"></i> Muncul Setelah Shift Ditutup</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div
                                    class="p-3 bg-dark text-white rounded h-100 shadow-sm d-flex flex-column justify-content-center">
                                    <span class="text-uppercase text-xs font-weight-bold text-white-50">KAS SEHARUSNYA DI
                                        LACI</span>
                                    <h3 class="font-weight-bold mb-1 text-warning" id="labelExpectedCash"
                                        style="font-size: 1.8rem;">
                                        <i class="fas fa-eye-slash mr-1"></i> Rp ***
                                    </h3>
                                    <p class="text-xs text-white-50 mb-0">
                                        Hitung seluruh lembar dan koin fisik di laci kasir tanpa acuan nominal sistem (Blind
                                        Closing). Selisih akan dihitung otomatis setelah shift ditutup.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Input Kas Fisik Aktual -->
                        <div class="form-group mb-3">
                            <label for="actual_cash" class="font-weight-bold text-dark" style="font-size: 1.1rem;">
                                <i class="fas fa-money-bill-wave text-success mr-1"></i> Uang Kas Fisik yang Dihitung di
                                Laci (Rp) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-lg">
                                <div class="input-group-prepend">
                                    <span class="input-group-text font-weight-bold text-success">Rp</span>
                                </div>
                                <input type="text" inputmode="numeric" name="actual_cash" id="actual_cash"
                                    class="form-control font-weight-bold text-dark"
                                    placeholder="Hitung dan ketik total uang fisik di laci (contoh: 250.000)..."
                                    value="{{ old('actual_cash') }}" required autofocus
                                    oninput="handleActualCashInput(this)">
                            </div>
                            <small class="form-text text-muted mt-1">Hitung seluruh lembar dan koin uang tunai fisik yang
                                ada di laci kasir saat ini. Titik pemisah ribuan otomatis terbentuk saat mengetik.</small>
                        </div>

                        <!-- Live Variance Indicator Box -->
                        <div class="card bg-light border mb-4" id="varianceBox">
                            <div class="card-body p-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-xs text-uppercase font-weight-bold text-muted d-block">Status Input
                                        Kas Fisik:</span>
                                    <h4 class="font-weight-bold mb-0 text-dark" id="varianceLabel">Masukkan uang fisik
                                        terlebih dahulu</h4>
                                </div>
                                <div id="varianceBadge">
                                    <span class="badge badge-secondary p-2 font-weight-bold">-</span>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan Penutupan -->
                        <div class="form-group mb-0">
                            <label for="closing_notes" class="font-weight-bold">Catatan Penutupan Shift / Berita Acara
                                Kasir</label>
                            <textarea name="closing_notes" id="closing_notes" rows="2" class="form-control"
                                placeholder="Contoh: Seluruh struk telah sesuai, uang diserahkan kepada Manager..."></textarea>
                        </div>
                    </div>

                    <div class="card-footer bg-light d-flex justify-content-between p-3">
                        <a href="{{ route('shifts.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left mr-1"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-danger btn-lg px-4 font-weight-bold shadow-sm"
                            onclick="return confirm('Apakah Anda yakin ingin menutup shift ini? Shift yang sudah ditutup tidak dapat dibuka kembali.');">
                            <i class="fas fa-lock mr-1"></i> Konfirmasi & Tutup Shift Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function parseFormattedNumber(val) {
            if (!val) return 0;
            let str = val.toString().trim();
            str = str.replace(/\./g, '');
            str = str.replace(',', '.');
            const parsed = parseFloat(str);
            return isNaN(parsed) ? 0 : parsed;
        }

        function formatInputAndPreserveCursor(inputEl) {
            const originalVal = inputEl.value;
            const selectionStart = inputEl.selectionStart;

            const digitsBeforeCursor = originalVal.slice(0, selectionStart).replace(/[^\d]/g, '').length;

            const numericVal = parseFormattedNumber(originalVal);
            if (originalVal === '' || (numericVal === 0 && originalVal.replace(/[^\d]/g, '') === '')) {
                return;
            }

            const formatted = new Intl.NumberFormat('id-ID').format(numericVal);
            inputEl.value = formatted;

            let newCursorPos = 0;
            let digitCount = 0;
            for (let i = 0; i < formatted.length; i++) {
                if (/\d/.test(formatted[i])) {
                    digitCount++;
                }
                if (digitCount === digitsBeforeCursor) {
                    newCursorPos = i + 1;
                    break;
                }
            }
            if (digitCount < digitsBeforeCursor) {
                newCursorPos = formatted.length;
            }

            try {
                inputEl.setSelectionRange(newCursorPos, newCursorPos);
            } catch (e) { }
        }

        function handleActualCashInput(inputEl) {
            formatInputAndPreserveCursor(inputEl);
            calculateVariance();
        }

        function calculateVariance() {
            const actualInput = $('#actual_cash').val();
            const numeric = parseFormattedNumber(actualInput);
            if (actualInput.trim() === '' || (numeric === 0 && actualInput.replace(/[^\d]/g, '') === '')) {
                $('#varianceLabel').text('Masukkan uang fisik terlebih dahulu').removeClass('text-success text-danger text-info').addClass('text-dark');
                $('#varianceBadge').html('<span class="badge badge-secondary p-2 font-weight-bold">-</span>');
                return;
            }

            $('#varianceLabel').text('Jumlah uang fisik kasir telah diinput').removeClass('text-dark text-danger').addClass('text-success');
            $('#varianceBadge').html('<span class="badge badge-success p-2 font-weight-bold"><i class="fas fa-check-circle mr-1"></i> SIAP DITUTUP</span>');
        }
    </script>
@endpush