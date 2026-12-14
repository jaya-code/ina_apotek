<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Cetak Laporan Tagihan Konsinyasi PBF</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11pt;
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
            font-size: 18pt;
            text-transform: uppercase;
        }

        .header p {
            margin: 3px 0 0 0;
            font-size: 10pt;
            color: #64748b;
        }

        .meta-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            font-size: 10pt;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 9pt;
        }

        .table-data th,
        .table-data td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
        }

        .table-data th {
            background-color: #f1f5f9;
            text-transform: uppercase;
            font-size: 8pt;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .font-bold {
            font-weight: bold;
        }

        .pbf-title {
            background-color: #e2e8f0;
            font-weight: bold;
            padding: 8px;
            font-size: 11pt;
            margin-top: 15px;
            border: 1px solid #cbd5e1;
        }

        .summary-box {
            margin-top: 20px;
            width: 50%;
            float: right;
            border: 1px solid #0f172a;
            padding: 10px;
            font-size: 10pt;
        }

        .clear {
            clear: both;
        }

        @media print {
            @page {
                size: A4 landscape;
                margin: 15mm;
            }

            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body onload="window.print()">
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()"
            style="padding: 8px 16px; background: #059669; color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer;">
            🖨️ Cetak Dokumen
        </button>
    </div>

    <div class="header">
        <h2>{{ \App\Models\Setting::get('pharmacy_name', 'APOTEK SEHAT SENTOSA') }}</h2>
        <p>REKAPITULASI TAGIHAN OBAT KONSINYASI PBF (PENITIPAN SUPPLIER)</p>
        <p>{{ \App\Models\Setting::get('pharmacy_address', 'Jl. Raya Utama No. 123') }} | Telp:
            {{ \App\Models\Setting::get('pharmacy_phone', '0812-3456-7890') }}
        </p>
    </div>

    <div class="meta-info">
        <div>
            <strong>Periode Laporan:</strong> {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d
            {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
        </div>
        <div>
            <strong>Tanggal Cetak:</strong> {{ date('d/m/Y H:i:s') }}
        </div>
    </div>

    @foreach($reportData as $data)
        <div class="pbf-title">
            PBF PENITIP: {{ $data['pbf_code'] }} - {{ $data['pbf_name'] }}
        </div>
        <table class="table-data">
            <thead>
                <tr>
                    <th style="width: 12%;">No. Nota</th>
                    <th style="width: 14%;">Tanggal Trax</th>
                    <th style="width: 10%;">Kode</th>
                    <th>Nama Obat Konsinyasi</th>
                    <th style="width: 10%;">No. Batch</th>
                    <th style="width: 6%;" class="text-center">Qty</th>
                    <th style="width: 12%;" class="text-right">HPP Satuan</th>
                    <th style="width: 12%;" class="text-right">Harga Jual</th>
                    <th style="width: 14%;" class="text-right">Total Tagihan HPP</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['items'] as $item)
                    <tr>
                        <td>{{ $item->sale?->receipt_number }}</td>
                        <td>{{ $item->sale?->transaction_date?->format('d/m/Y H:i') }}</td>
                        <td>{{ $item->product?->code }}</td>
                        <td class="font-bold">{{ $item->product?->name }}</td>
                        <td class="text-center">{{ $item->batch?->batch_no ?? '-' }}</td>
                        <td class="text-center font-bold">{{ $item->qty }}</td>
                        <td class="text-right">Rp {{ number_format($item->hpp, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                        <td class="text-right font-bold">Rp {{ number_format($item->subtotal_hpp, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="5" class="text-right">TOTAL {{ $data['pbf_name'] }}:</td>
                    <td class="text-center">{{ number_format($data['total_qty'], 0, ',', '.') }}</td>
                    <td colspan="2"></td>
                    <td class="text-right" style="font-size: 10pt; color: #dc2626;">Rp
                        {{ number_format($data['total_hpp'], 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    @endforeach

    <div class="summary-box">
        <h4
            style="margin: 0 0 10px 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 5px; text-transform: uppercase;">
            RINGKASAN TAGIHAN KESELURUHAN</h4>
        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
            <span>Total Qty Obat Terjual:</span>
            <strong>{{ number_format($summary['grand_total_qty'], 0, ',', '.') }} Pcs</strong>
        </div>
        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
            <span>Total Omset Penjualan:</span>
            <strong>Rp {{ number_format($summary['grand_total_sales'], 0, ',', '.') }}</strong>
        </div>
        <div
            style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 11pt; color: #dc2626;">
            <span><strong>TOTAL TAGIHAN HARUS DIBAYAR:</strong></span>
            <strong>Rp {{ number_format($summary['grand_total_hpp'], 0, ',', '.') }}</strong>
        </div>
        <div style="display: flex; justify-content: space-between; font-size: 10pt; color: #0284c7;">
            <span>Margin / Komisi Apotek:</span>
            <strong>Rp {{ number_format($summary['grand_total_profit'], 0, ',', '.') }}</strong>
        </div>
    </div>

    <div class="clear"></div>

    <div style="margin-top: 50px; display: flex; justify-content: space-between; text-align: center; font-size: 10pt;">
        <div style="width: 30%;">
            <p>Dibuat Oleh,</p>
            <br><br><br>
            <p><strong>( Manager / Staff Apotek )</strong></p>
        </div>
        <div style="width: 30%;">
            <p>Disetujui Oleh,</p>
            <br><br><br>
            <p><strong>( PBF Supplier Penitip )</strong></p>
        </div>
    </div>
</body>

</html>