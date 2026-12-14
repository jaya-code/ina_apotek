<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Laba Rugi - {{ $data['period_label'] }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #1e293b;
            margin: 20px;
            font-size: 13px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #059669;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            color: #059669;
        }
        .header p {
            margin: 3px 0;
            color: #64748b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 8px 12px;
        }
        th {
            background-color: #f1f5f9;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .bg-gray {
            background-color: #f8fafc;
        }
        .bg-success {
            background-color: #d1fae5;
            color: #065f46;
        }
        .no-print-btn {
            margin-bottom: 20px;
            text-align: right;
        }
        @media print {
            .no-print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print-btn">
        <button onclick="window.print();" style="padding: 8px 16px; background-color: #059669; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
            🖨️ Cetak Dokumen / Simpan PDF
        </button>
    </div>

    <div class="header">
        <h2>{{ \App\Models\Setting::get('pharmacy_name', 'Apotek Sehat Sentosa') }}</h2>
        <p>{{ \App\Models\Setting::get('pharmacy_address', 'Jl. Sudirman No. 123, Jakarta') }} | Telp: {{ \App\Models\Setting::get('pharmacy_phone', '0812-3456-7890') }}</p>
        <p>SIA: {{ \App\Models\Setting::get('sia_number', '-') }} | Apoteker: {{ \App\Models\Setting::get('pharmacist_name', '-') }}</p>
        <h3 style="margin-top: 15px; margin-bottom: 5px;">LAPORAN LABA RUGI (INCOME STATEMENT)</h3>
        <p><b>{{ $data['period_label'] }}</b></p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 60%; text-align: left;">KOMPONEN KEUANGAN</th>
                <th style="width: 25%; text-align: right;">JUMLAH (RP)</th>
                <th style="width: 15%; text-align: center;">PERSENTASE</th>
            </tr>
        </thead>
        <tbody>
            <tr class="font-bold bg-gray">
                <td colspan="3">1. PENDAPATAN PENJUALAN</td>
            </tr>
            <tr>
                <td>Penjualan Kotor (Gross Sales)</td>
                <td class="text-right">Rp {{ number_format($data['summary']['total_sales'] + $data['summary']['total_sales_discount'], 2, ',', '.') }}</td>
                <td class="text-center">-</td>
            </tr>
            @if($data['summary']['total_sales_discount'] > 0)
                <tr>
                    <td>Diskon Penjualan</td>
                    <td class="text-right">- Rp {{ number_format($data['summary']['total_sales_discount'], 2, ',', '.') }}</td>
                    <td class="text-center">-</td>
                </tr>
            @endif
            <tr class="font-bold bg-gray">
                <td>TOTAL PENJUALAN BERSIH</td>
                <td class="text-right">Rp {{ number_format($data['summary']['total_sales'], 2, ',', '.') }}</td>
                <td class="text-center">100.00%</td>
            </tr>

            <tr class="font-bold bg-gray">
                <td colspan="3">2. HARGA POKOK PENJUALAN (HPP)</td>
            </tr>
            <tr>
                <td>HPP Obat Terjual (COGS)</td>
                <td class="text-right">- Rp {{ number_format($data['summary']['total_hpp'], 2, ',', '.') }}</td>
                <td class="text-center">{{ $data['summary']['total_sales'] > 0 ? number_format(($data['summary']['total_hpp'] / $data['summary']['total_sales']) * 100, 2) : 0 }}%</td>
            </tr>
            <tr class="font-bold bg-gray">
                <td>LABA KOTOR (GROSS PROFIT)</td>
                <td class="text-right">Rp {{ number_format($data['summary']['gross_profit'], 2, ',', '.') }}</td>
                <td class="text-center">{{ number_format($data['summary']['gross_profit_margin'], 2) }}%</td>
            </tr>

            <tr class="font-bold bg-gray">
                <td colspan="3">3. BIAYA OPERASIONAL & TETAP</td>
            </tr>
            @foreach($data['expenses_grouped'] as $exp)
                <tr>
                    <td>- {{ $exp->category }} ({{ $exp->type === 'fixed' ? 'Biaya Tetap' : 'Biaya Variabel' }})</td>
                    <td class="text-right">- Rp {{ number_format($exp->total, 2, ',', '.') }}</td>
                    <td class="text-center">{{ $data['summary']['total_sales'] > 0 ? number_format(($exp->total / $data['summary']['total_sales']) * 100, 2) : 0 }}%</td>
                </tr>
            @endforeach
            <tr class="font-bold">
                <td>TOTAL BIAYA PENGELUARAN</td>
                <td class="text-right">- Rp {{ number_format($data['summary']['total_expenses'], 2, ',', '.') }}</td>
                <td class="text-center">{{ $data['summary']['total_sales'] > 0 ? number_format(($data['summary']['total_expenses'] / $data['summary']['total_sales']) * 100, 2) : 0 }}%</td>
            </tr>

            <tr class="font-bold bg-success" style="font-size: 15px;">
                <td>LABA BERSIH (NET PROFIT)</td>
                <td class="text-right">Rp {{ number_format($data['summary']['net_profit'], 2, ',', '.') }}</td>
                <td class="text-center">{{ number_format($data['summary']['net_profit_margin'], 2) }}%</td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 50px; display: flex; justify-content: space-between;">
        <div style="text-align: center; width: 200px;">
            <p>Dibuat Oleh,</p>
            <br><br><br>
            <p><b>( Kasir / Admin )</b></p>
        </div>
        <div style="text-align: center; width: 200px;">
            <p>Mengetahui & Menyetujui,</p>
            <br><br><br>
            <p><b>( {{ \App\Models\Setting::get('pharmacist_name', 'Apoteker Pengelola Apotek') }} )</b></p>
        </div>
    </div>
</body>
</html>
