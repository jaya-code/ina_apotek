@extends('layouts.app')

@section('title', 'Buka Shift Kasir')
@section('page_header', 'Buka Shift Kasir Baru (Mulai Tugas)')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('shifts.index') }}">Shift Kasir</a></li>
    <li class="breadcrumb-item active">Buka Shift</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card card-outline card-success shadow-lg">
                <div class="card-header bg-white text-center py-3">
                    <div class="mb-2">
                        <span class="btn btn-success btn-circle p-3 rounded-circle" style="background-color: #059669;">
                            <i class="fas fa-cash-register fa-2x text-white"></i>
                        </span>
                    </div>
                    <h4 class="font-weight-bold text-dark mb-0">Form Pembukaan Shift Kasir</h4>
                    <p class="text-muted text-sm mb-0">Petugas: <b>{{ auth()->user()->name }}</b>
                        ({{ auth()->user()->role_label }})</p>
                </div>

                <form action="{{ route('shifts.open.post') }}" method="POST">
                    @csrf
                    <div class="card-body p-4">
                        <div class="bg-light p-3 rounded mb-4 border">
                            <div class="d-flex justify-content-between text-sm mb-1">
                                <span class="text-muted">Waktu Buka Shift:</span>
                                <span
                                    class="font-weight-bold text-dark">{{ \Carbon\Carbon::now()->translatedFormat('d F Y, H:i') }}
                                    WIB</span>
                            </div>
                            <div class="d-flex justify-content-between text-sm">
                                <span class="text-muted">Status:</span>
                                <span class="badge badge-success">Persiapan Buka Shift</span>
                            </div>
                        </div>

                        <!-- Input Modal Awal Kasir -->
                        <div class="form-group mb-4">
                            <label for="starting_cash" class="font-weight-bold text-dark" style="font-size: 1.05rem;">
                                <i class="fas fa-coins text-warning mr-1"></i> Saldo Kas Awal / Modal di Laci (Rp) <span
                                    class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-lg">
                                <div class="input-group-prepend">
                                    <span class="input-group-text font-weight-bold text-success">Rp</span>
                                </div>
                                <input type="text" inputmode="numeric" name="starting_cash" id="starting_cash"
                                    class="form-control font-weight-bold text-dark" placeholder="Contoh: 200.000"
                                    value="{{ old('starting_cash', '200.000') }}" required autofocus
                                    oninput="formatInputAndPreserveCursor(this)">
                            </div>
                            <small class="form-text text-muted mt-2">
                                <i class="fas fa-info-circle text-info mr-1"></i> Masukkan jumlah uang tunai pecahan kecil
                                yang ada di laci kasir untuk modal uang kembalian. Titik pemisah ribuan otomatis terbentuk
                                saat mengetik.
                            </small>

                            <!-- Quick Nominal Buttons -->
                            <div class="btn-group btn-group-sm w-100 mt-2">
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="setStartingCash(100000)">100.000</button>
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="setStartingCash(200000)">200.000</button>
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="setStartingCash(300000)">300.000</button>
                                <button type="button" class="btn btn-outline-secondary"
                                    onclick="setStartingCash(500000)">500.000</button>
                            </div>
                        </div>

                        <!-- Catatan Awal -->
                        <div class="form-group mb-0">
                            <label for="notes" class="font-weight-bold">Catatan Buka Shift (Opsional)</label>
                            <textarea name="notes" id="notes" rows="2" class="form-control"
                                placeholder="Contoh: Shift Pagi 08:00 - 16:00, uang pecahan 5rb, 10rb, 20rb lengkap...">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    <div class="card-footer bg-light d-flex justify-content-between p-3">
                        <a href="{{ route('shifts.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left mr-1"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-emerald btn-lg px-4 font-weight-bold shadow-sm">
                            <i class="fas fa-check-circle mr-1"></i> Buka Shift & Mulai Kasir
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

        function setStartingCash(amount) {
            const formatted = new Intl.NumberFormat('id-ID').format(amount);
            $('#starting_cash').val(formatted);
        }
    </script>
@endpush