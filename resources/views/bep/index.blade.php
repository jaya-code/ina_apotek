@extends('layouts.app')

@section('title', 'Analisis & Grafik BEP (Break Even Point)')
@section('page_header', 'Analisis & Kalkulator Break Even Point (BEP)')

@section('breadcrumb')
    <li class="breadcrumb-item active">Analisis BEP</li>
@endsection

@section('content')
    <div class="row">
        <!-- Form Parameter BEP -->
        <div class="col-lg-4">
            <div class="card card-outline card-warning shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-sliders-h text-warning mr-1"></i> Parameter Analisis BEP
                    </h3>
                </div>

                <form action="{{ route('bep.index') }}" method="GET" id="bepForm">
                    <div class="card-body">
                        <!-- 1. Biaya Tetap (Fixed Cost) -->
                        <div class="form-group">
                            <label for="fixed_costs" class="font-weight-bold">1. Biaya Tetap / Bulan (Rp) <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                <input type="number" step="any" min="0" name="fixed_costs" id="fixed_costs"
                                    class="form-control font-weight-bold text-danger" value="{{ $fixedCosts }}" required>
                            </div>
                            <small class="form-text text-muted">Contoh: Sewa tempat, gaji pokok, izin apotek,
                                internet/software.</small>
                        </div>

                        <!-- 2. Biaya Operasional / Variabel -->
                        <div class="form-group">
                            <label for="operational_costs" class="font-weight-bold">2. Biaya Operasional / Variabel (Rp)
                                <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                <input type="number" step="any" min="0" name="operational_costs" id="operational_costs"
                                    class="form-control font-weight-bold text-warning" value="{{ $operationalCosts }}"
                                    required>
                            </div>
                            <small class="form-text text-muted">Contoh: Plastik/kantong obat, bonus penjualan, utilitas
                                fleksibel.</small>
                        </div>

                        <!-- 3. Target Penjualan (Rupiah) -->
                        <div class="form-group">
                            <label for="target_sales" class="font-weight-bold">3. Target Penjualan / Bulan (Rp) <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                <input type="number" step="any" min="0" name="target_sales" id="target_sales"
                                    class="form-control font-weight-bold text-primary" value="{{ $targetSales }}" required>
                            </div>
                            <small class="form-text text-muted">Target omset bulanan yang ingin dicapai apotek.</small>
                        </div>

                        <!-- 4. Margin Keuntungan Rata-rata (%) -->
                        <div class="form-group">
                            <label for="profit_margin" class="font-weight-bold">4. Margin Keuntungan Apotek (%) <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="any" min="0" max="1000" name="profit_margin" id="profit_margin"
                                    class="form-control font-weight-bold text-success" value="{{ $profitMargin }}" required>
                                <div class="input-group-append"><span class="input-group-text">%</span></div>
                            </div>
                            <small class="form-text text-muted">Rata-rata margin markup keuntungan obat (Default:
                                {{ \App\Models\Setting::get('default_margin', 20) }}%).</small>
                        </div>

                        <!-- 5. Target Jumlah Unit / Transaksi (Opsional) -->
                        <div class="form-group mb-0">
                            <label for="target_units" class="font-weight-bold">5. Target Transaksi / Unit Produk</label>
                            <div class="input-group">
                                <input type="number" step="any" min="1" name="target_units" id="target_units"
                                    class="form-control font-weight-bold" value="{{ $targetUnits }}" placeholder="2000">
                                <div class="input-group-append"><span class="input-group-text">Unit</span></div>
                            </div>
                            <small class="form-text text-muted">Untuk menghitung titik impas jumlah
                                produk/transaksi.</small>
                        </div>
                    </div>

                    <div class="card-footer bg-light d-flex justify-content-between">
                        <button type="submit" class="btn btn-warning text-dark font-weight-bold flex-grow-1 mr-2">
                            <i class="fas fa-sync-alt mr-1"></i> Hitung Ulang BEP
                        </button>
                        <button type="button" class="btn btn-emerald" data-toggle="modal" data-target="#saveSimulationModal"
                            title="Simpan Hasil Simulasi">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>

            <!-- Metric Hasil BEP Cards -->
            <div class="card bg-emerald text-white shadow-sm mb-3">
                <div class="card-body p-4">
                    <span class="text-uppercase text-xs font-weight-bold text-white-50">TITIK IMPAS PENJUALAN</span>
                    <h2 class="font-weight-bold mb-2">Rp {{ number_format($result['bep_rupiah'], 0, ',', '.') }}</h2>
                    <p class="mb-0 text-sm text-white-50">
                        <i class="fas fa-info-circle mr-1"></i> Apotek harus mencapai omset minimal ini agar tidak mengalami
                        kerugian (Total Pendapatan = Total Biaya).
                    </p>
                </div>
            </div>

            <div class="card bg-gradient-blue text-white shadow-sm mb-4">
                <div class="card-body p-4">
                    <span class="text-uppercase text-xs font-weight-bold text-white-50">TITIK IMPAS JUMLAH PRODUK /
                        TRANSAKSI</span>
                    <h2 class="font-weight-bold mb-2">{{ number_format($result['bep_units'], 0, ',', '.') }} <span
                            style="font-size: 1.2rem;">Unit / Struk</span></h2>
                    <p class="mb-0 text-sm text-white-50">
                        <i class="fas fa-boxes mr-1"></i> Jumlah produk / transaksi yang wajib terjual dalam sebulan untuk
                        mencapai BEP.
                    </p>
                </div>
            </div>
        </div>

        <!-- Grafik BEP & Analisis Titik Impas -->
        <div class="col-lg-8">
            <!-- Chart BEP Card -->
            <div class="card card-outline card-warning shadow-sm mb-4">
                <div class="card-header bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold text-dark">
                            <i class="fas fa-chart-line text-warning mr-1"></i> Grafik Visualisasi Break Even Point (BEP)
                        </h3>
                        <span class="badge badge-warning p-2 font-weight-bold">
                            Titik Impas: Rp {{ number_format($result['bep_rupiah'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div style="height: 340px; position: relative;">
                        <canvas id="bepChart"></canvas>
                    </div>
                    <div class="d-flex flex-wrap justify-content-around mt-3 pt-3 border-top text-center">
                        <div class="px-2">
                            <span class="d-inline-block rounded-circle mr-1"
                                style="width: 12px; height: 12px; background-color: #ef4444;"></span>
                            <small class="text-muted font-weight-bold">Biaya Tetap (Fixed Cost):</small>
                            <p class="font-weight-bold text-dark mb-0">Rp
                                {{ number_format($result['fixed_costs'], 0, ',', '.') }}</p>
                        </div>
                        <div class="px-2">
                            <span class="d-inline-block rounded-circle mr-1"
                                style="width: 12px; height: 12px; background-color: #f59e0b;"></span>
                            <small class="text-muted font-weight-bold">Total Biaya (Total Cost):</small>
                            <p class="font-weight-bold text-dark mb-0">Fixed + Variable</p>
                        </div>
                        <div class="px-2">
                            <span class="d-inline-block rounded-circle mr-1"
                                style="width: 12px; height: 12px; background-color: #059669;"></span>
                            <small class="text-muted font-weight-bold">Total Pendapatan (Revenue):</small>
                            <p class="font-weight-bold text-success mb-0">Target: Rp
                                {{ number_format($result['target_sales'], 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Evaluasi Target Penjualan -->
            <div class="card shadow-sm mb-4 {{ $result['is_target_profitable'] ? 'border-success' : 'border-danger' }}">
                <div class="card-body">
                    <h5 class="font-weight-bold mb-3">
                        <i
                            class="fas {{ $result['is_target_profitable'] ? 'fa-check-circle text-success' : 'fa-exclamation-triangle text-danger' }} mr-1"></i>
                        Evaluasi Pencapaian Target Penjualan
                    </h5>

                    <div class="row align-items-center">
                        <div class="col-md-7">
                            <p class="mb-2">
                                Target Penjualan Apotek sebesar <b>Rp
                                    {{ number_format($result['target_sales'], 0, ',', '.') }}</b>
                                berada <b class="{{ $result['is_target_profitable'] ? 'text-success' : 'text-danger' }}">
                                    {{ $result['is_target_profitable'] ? 'DI ATAS TITIK IMPAS (PROFITABLE)' : 'DI BAWAH TITIK IMPAS (POTENSI RUGI)' }}
                                </b>.
                            </p>
                            <p class="text-sm text-muted mb-0">
                                Selisih Target terhadap BEP: <b>Rp
                                    {{ number_format(abs($result['target_difference']), 0, ',', '.') }}</b>
                                ({{ $result['is_target_profitable'] ? 'Surplus Penjualan Aman' : 'Perlu Tambahan Penjualan' }}).
                            </p>
                        </div>
                        <div class="col-md-5 text-md-right mt-3 mt-md-0">
                            <div class="bg-light p-3 rounded border">
                                <span class="text-xs text-muted text-uppercase font-weight-bold">Estimasi Laba Bersih pada
                                    Target</span>
                                <h4
                                    class="font-weight-bold {{ $result['is_target_profitable'] ? 'text-success' : 'text-danger' }} mb-0">
                                    {{ $result['is_target_profitable'] ? '+' : '-' }} Rp
                                    {{ number_format($result['estimated_profit'], 0, ',', '.') }}
                                </h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat Simulasi BEP Tersimpan -->
            <div class="card card-outline card-secondary shadow-sm">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold text-dark">
                        <i class="fas fa-history text-secondary mr-1"></i> Riwayat Simulasi BEP Tersimpan
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Judul Simulasi</th>
                                <th>Biaya Tetap</th>
                                <th>Target Omset</th>
                                <th>BEP (Rp)</th>
                                <th>BEP (Unit)</th>
                                <th style="width: 80px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($simulations as $sim)
                                <tr>
                                    <td>
                                        <span class="font-weight-bold text-dark">{{ $sim->title }}</span>
                                        <small class="d-block text-muted">{{ $sim->created_at->format('d/m/Y H:i') }}</small>
                                    </td>
                                    <td>Rp {{ number_format($sim->fixed_costs, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($sim->target_sales, 0, ',', '.') }}</td>
                                    <td class="font-weight-bold text-success">Rp
                                        {{ number_format($sim->bep_rupiah, 0, ',', '.') }}</td>
                                    <td>{{ number_format($sim->bep_units, 0, ',', '.') }} Unit</td>
                                    <td class="text-center">
                                        <form action="{{ route('bep.simulations.destroy', $sim->id) }}" method="POST"
                                            onsubmit="return confirm('Hapus simulasi ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-3 text-muted">Belum ada riwayat simulasi yang
                                        disimpan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Simpan Simulasi -->
    <div class="modal fade" id="saveSimulationModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Hasil Simulasi BEP</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('bep.simulations.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="fixed_costs" value="{{ $result['fixed_costs'] }}">
                    <input type="hidden" name="operational_costs" value="{{ $result['operational_costs'] }}">
                    <input type="hidden" name="target_sales" value="{{ $result['target_sales'] }}">
                    <input type="hidden" name="target_units" value="{{ $result['target_units'] }}">
                    <input type="hidden" name="profit_margin" value="{{ $result['profit_margin'] }}">

                    <div class="modal-body">
                        <div class="form-group">
                            <label class="font-weight-bold">Nama / Judul Simulasi <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control"
                                placeholder="Contoh: Rencana Target Semester II 2026" required>
                        </div>

                        <div class="bg-light p-3 rounded mb-3">
                            <div class="d-flex justify-content-between text-sm mb-1">
                                <span>BEP Rupiah Dihitung:</span>
                                <span class="font-weight-bold text-success">Rp
                                    {{ number_format($result['bep_rupiah'], 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between text-sm">
                                <span>BEP Unit Dihitung:</span>
                                <span class="font-weight-bold">{{ number_format($result['bep_units'], 0, ',', '.') }}
                                    Unit</span>
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label class="font-weight-bold">Catatan / Rencana Aksi</label>
                            <textarea name="notes" rows="2" class="form-control"
                                placeholder="Catatan strategi promosi / efisiensi biaya..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-emerald"><i class="fas fa-save mr-1"></i> Simpan ke
                            Riwayat</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var ctx = document.getElementById('bepChart').getContext('2d');
            var chartData = {!! json_encode($result['chart']) !!};

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Total Pendapatan (Revenue)',
                            data: chartData.total_revenues,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.08)',
                            fill: 'origin',
                            borderWidth: 3,
                            tension: 0.1,
                            pointRadius: 4,
                            pointHoverRadius: 6
                        },
                        {
                            label: 'Total Biaya (Total Costs = Fixed + Variable)',
                            data: chartData.total_costs,
                            borderColor: '#f59e0b',
                            backgroundColor: 'rgba(245, 158, 11, 0.05)',
                            fill: false,
                            borderWidth: 3,
                            tension: 0.1,
                            pointRadius: 4,
                            pointHoverRadius: 6
                        },
                        {
                            label: 'Biaya Tetap (Fixed Costs)',
                            data: chartData.fixed_costs,
                            borderColor: '#ef4444',
                            backgroundColor: 'transparent',
                            fill: false,
                            borderWidth: 2,
                            borderDash: [6, 6],
                            tension: 0,
                            pointRadius: 0
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (value) {
                                    return 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value);
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
@endpush