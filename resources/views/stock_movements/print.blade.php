<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan Mutasi & Pergerakan Stok</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #1e293b;
            margin: 0;
            padding: 20px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .header h2 {
            margin: 0;
            font-size: 16pt;
            text-transform: uppercase;
        }

        .header p {
            margin: 3px 0 0 0;
            font-size: 9pt;
            color: #64748b;
        }

        .meta-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 9.5pt;
        }

        .summary-boxes {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .summary-card {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background-color: #f8fafc;
        }

        .summary-card .label {
            font-size: 8pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
        }

        .summary-card .val {
            font-size: 12pt;
            font-weight: bold;
            margin-top: 3px;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 8.5pt;
        }

        .table-data th,
        .table-data td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
        }

        .table-data th {
            background-color: #f1f5f9;
            text-transform: uppercase;
            font-size: 7.5pt;
            text-align: left;
        }

        .badge-in {
            color: #15803d;
            font-weight: bold;
        }

        .badge-out {
            color: #b91c1c;
            font-weight: bold;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        @media print {
            @page {
                size: A4 landscape;
                margin: 10mm;
            }

            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
            }
        }
    </style>
</head>

<body>
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()"
            style="padding: 8px 16px; background-color: #0284c7; color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer;">
            Cetak / Simpan PDF
        </button>
    </div>

    <div class="header">
        <h2>{{ \App\Models\Setting::get('pharmacy_name', 'APOTEK SYSTEM') }}</h2>
        <p>{{ \App\Models\Setting::get('pharmacy_address', 'Jl. Kesehatan No. 123, Denpasar, Bali') }} | Telp: {{ \App\Models\Setting::get('pharmacy_phone', '08123456789') }}</p>
        <h3 style="margin: 10px 0 0 0; font-size: 13pt;">LAPORAN BUKU MUTASI & KARTU PERGERAKAN STOK</h3>
    </div>

    <div class="meta-info">
        <div>
            <strong>Periode:</strong> {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}<br>
            @if($selectedProduct)
                <strong>Obat:</strong> {{ $selectedProduct->name }} (Kode: {{ $selectedProduct->code }})
            @else
                <strong>Cakupan:</strong> Seluruh Katalog Obat
            @endif
        </div>
        <div class="text-right">
            <strong>Tanggal Cetak:</strong> {{ date('d/m/Y H:i') }}<br>
            <strong>Petugas:</strong> {{ auth()->user()->name ?? 'Administrator' }}
        </div>
    </div>

    <div class="summary-boxes">
        <div class="summary-card">
            <div class="label">Total Barang Masuk</div>
            <div class="val" style="color: #15803d;">+{{ number_format($totalIn) }} Unit Dasar</div>
        </div>
        <div class="summary-card">
            <div class="label">Total Barang Keluar</div>
            <div class="val" style="color: #b91c1c;">-{{ number_format($totalOut) }} Unit Dasar</div>
        </div>
        <div class="summary-card">
            <div class="label">Net Perubahan Saldo</div>
            <div class="val" style="color: {{ $netChange >= 0 ? '#0284c7' : '#d97706' }};">
                {{ ($netChange >= 0 ? '+' : '') . number_format($netChange) }} Unit Dasar
            </div>
        </div>
        <div class="summary-card">
            <div class="label">Total Entri Transaksi</div>
            <div class="val">{{ number_format(count($movements)) }} Entri</div>
        </div>
    </div>

    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 100px;">Tanggal & Jam</th>
                <th>Kode & Nama Obat</th>
                <th class="text-center" style="width: 60px;">Tipe</th>
                <th>Sumber & No. Bukti</th>
                <th class="text-right">Qty Trax</th>
                <th class="text-right">Qty Terkecil</th>
                <th class="text-center" style="width: 90px;">Saldo Stok</th>
                <th>No. Batch</th>
                <th>Petugas</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movements as $m)
                <tr>
                    <td>{{ $m->date ? $m->date->format('d/m/Y H:i') : '-' }}</td>
                    <td>
                        <strong>{{ $m->product?->name ?? 'Produk Dihapus' }}</strong><br>
                        <small style="color: #64748b;">{{ $m->product?->code ?? '' }}</small>
                    </td>
                    <td class="text-center">
                        <span class="{{ $m->type === 'in' ? 'badge-in' : 'badge-out' }}">
                            {{ $m->type === 'in' ? 'Masuk' : 'Keluar' }}
                        </span>
                    </td>
                    <td>
                        <strong>{{ $m->reference_number ?: '-' }}</strong><br>
                        <small style="color: #64748b;">{{ $m->reference_type_label }}</small>
                    </td>
                    <td class="text-right">
                        {{ $m->qty }} {{ $m->unit?->short_name ?? ($m->unit?->name ?? 'Pcs') }}
                        @if($m->conversion_factor > 1)
                            <br><small style="color: #64748b;">(@ {{ $m->conversion_factor }})</small>
                        @endif
                    </td>
                    <td class="text-right {{ $m->type === 'in' ? 'badge-in' : 'badge-out' }}">
                        {{ $m->type === 'in' ? '+' : '-' }}{{ $m->base_qty }} {{ $m->product?->unit?->short_name ?? 'pcs' }}
                    </td>
                    <td class="text-center">
                        {{ $m->stock_before !== null ? $m->stock_before : '-' }} &rarr; <strong>{{ $m->stock_after !== null ? $m->stock_after : '-' }}</strong>
                    </td>
                    <td>
                        <code>{{ $m->productBatch?->batch_no ?? '-' }}</code>
                    </td>
                    <td>{{ $m->user?->name ?? 'Sistem' }}</td>
                    <td><small>{{ $m->notes ?: '-' }}</small></td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 20px; color: #94a3b8;">
                        Tidak ada catatan mutasi stok untuk kriteria yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 40px; display: flex; justify-content: flex-end;">
        <div style="text-align: center; width: 220px;">
            <p>Petugas Penanggung Jawab,</p>
            <div style="height: 60px;"></div>
            <p style="border-top: 1px solid #1e293b; padding-top: 5px; font-weight: bold;">
                {{ auth()->user()->name ?? 'Apoteker Penanggung Jawab' }}
            </p>
        </div>
    </div>
</body>

</html>
