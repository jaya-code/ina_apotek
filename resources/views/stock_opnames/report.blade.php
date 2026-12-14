<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Stok Opname #{{ $stockOpname->opname_number }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111;
            background-color: #fff;
            padding: 15mm 15mm;
            line-height: 1.35;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .pharmacy-name {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .pharmacy-info {
            font-size: 10px;
            color: #333;
        }

        .document-title {
            font-size: 13.5px;
            font-weight: bold;
            margin-top: 6px;
            text-decoration: underline;
            text-transform: uppercase;
        }

        .meta-table {
            width: 100%;
            margin-bottom: 10px;
            font-size: 10.5px;
        }

        .meta-table td {
            padding: 2px 4px;
            vertical-align: top;
        }

        .summary-box {
            border: 1px solid #000;
            background-color: #f9f9f9;
            padding: 8px 10px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
        }

        .summary-col {
            width: 24%;
        }

        .opname-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 15px;
        }

        .opname-table th,
        .opname-table td {
            border: 1px solid #333;
            padding: 4px 5px;
        }

        .opname-table th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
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

        .signatures {
            width: 100%;
            margin-top: 25px;
            page-break-inside: avoid;
        }

        .sig-box {
            width: 45%;
            text-align: center;
            vertical-align: top;
        }

        .sig-space {
            height: 55px;
        }

        .no-print {
            text-align: center;
            margin-bottom: 15px;
        }

        .btn-print {
            background-color: #059669;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        @media print {
            body {
                padding: 0;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print();">🖨️ Cetak Berita Acara Stok Opname</button>
    </div>

    <div class="header">
        <div class="pharmacy-name">{{ \App\Models\Setting::get('pharmacy_name', 'APOTEK SEHAT SENTOSA') }}</div>
        <div class="pharmacy-info">{{ \App\Models\Setting::get('pharmacy_address', 'Jl. Sudirman No. 123, Jakarta') }} | Telp: {{ \App\Models\Setting::get('pharmacy_phone', '0812-3456-7890') }} | SIA: {{ \App\Models\Setting::get('sia_number', '-') }}</div>
        <div class="document-title">BERITA ACARA HASIL STOK OPNAME & PENYESUAIAN INVENTORI</div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 20%;"><b>Nomor Berita Acara:</b></td>
            <td style="width: 30%;">{{ $stockOpname->opname_number }}</td>
            <td style="width: 20%;"><b>Petugas Pemeriksa:</b></td>
            <td style="width: 30%;">{{ $stockOpname->user?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td><b>Tanggal Pelaksanaan:</b></td>
            <td>{{ $stockOpname->opname_date->format('d F Y') }}</td>
            <td><b>Status Dokumen:</b></td>
            <td><b>{{ strtoupper($stockOpname->status_label) }}</b></td>
        </tr>
        @if($stockOpname->adjusted_at)
            <tr>
                <td><b>Tanggal Penyesuaian:</b></td>
                <td>{{ $stockOpname->adjusted_at->format('d/m/Y H:i') }}</td>
                <td><b>Disetujui Oleh:</b></td>
                <td>{{ $stockOpname->adjuster?->name ?? 'Manager' }}</td>
            </tr>
        @endif
        @if($stockOpname->notes)
            <tr>
                <td><b>Keterangan:</b></td>
                <td colspan="3">{{ $stockOpname->notes }}</td>
            </tr>
        @endif
    </table>

    <div class="summary-box">
        <div class="summary-col">
            <span>Total Item Diperiksa:</span><br>
            <b>{{ $stockOpname->total_items }} Obat</b>
        </div>
        <div class="summary-col">
            <span>Stok Cocok (Pas):</span><br>
            <b style="color: #059669;">{{ $stockOpname->matched_items }} Obat</b>
        </div>
        <div class="summary-col">
            <span>Item Mengalami Selisih:</span><br>
            <b style="color: #dc2626;">{{ $stockOpname->difference_items }} Obat</b>
        </div>
        <div class="summary-col">
            <span>Valuasi Selisih Netto (HPP):</span><br>
            <b style="color: {{ $stockOpname->total_difference_value < 0 ? '#dc2626' : '#059669' }};">
                {{ $stockOpname->total_difference_value < 0 ? '-' : ($stockOpname->total_difference_value > 0 ? '+' : '') }}Rp {{ number_format(abs($stockOpname->total_difference_value), 0, ',', '.') }}
            </b>
        </div>
    </div>

    <table class="opname-table">
        <thead>
            <tr>
                <th style="width: 25px;">No</th>
                <th style="width: 75px;">Kode</th>
                <th>Nama Obat</th>
                <th style="width: 75px;">Kategori</th>
                <th style="width: 50px;">Satuan</th>
                <th style="width: 55px;">Sistem</th>
                <th style="width: 55px;">Fisik</th>
                <th style="width: 55px;">Selisih</th>
                <th style="width: 75px;">HPP (Rp)</th>
                <th style="width: 85px;">Valuasi (Rp)</th>
                <th style="width: 110px;">Alasan Selisih</th>
            </tr>
        </thead>
        <tbody>
            @foreach($stockOpname->items as $idx => $item)
                @php
                    $prod = $item->product;
                    $unitShort = $prod?->unit?->short_name ?? $prod?->unit?->name ?? 'Pcs';
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><code>{{ $prod?->code }}</code></td>
                    <td class="font-bold">{{ $prod?->name }}</td>
                    <td>{{ $prod?->category?->name ?? 'Umum' }}</td>
                    <td class="text-center">{{ $unitShort }}</td>
                    <td class="text-right">{{ $item->system_stock }}</td>
                    <td class="text-right font-bold">{{ $item->physical_stock }}</td>
                    <td class="text-center font-bold" style="color: {{ $item->difference_qty < 0 ? '#dc2626' : ($item->difference_qty > 0 ? '#059669' : '#333') }};">
                        {{ $item->difference_qty > 0 ? '+' . $item->difference_qty : $item->difference_qty }}
                    </td>
                    <td class="text-right">{{ number_format($item->hpp, 0, ',', '.') }}</td>
                    <td class="text-right font-bold" style="color: {{ $item->difference_value < 0 ? '#dc2626' : ($item->difference_value > 0 ? '#059669' : '#333') }};">
                        {{ $item->difference_value < 0 ? '-' : ($item->difference_value > 0 ? '+' : '') }}{{ number_format(abs($item->difference_value), 0, ',', '.') }}
                    </td>
                    <td>
                        {{ $item->reason ?? ($item->difference_qty == 0 ? 'Sesuai (Pas)' : '-') }}
                        @if($item->notes)
                            <br><small style="color: #666;">({{ $item->notes }})</small>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #f9f9f9; font-weight: bold;">
                <td colspan="7" class="text-right">TOTAL VALUASI SELISIH BERDASARKAN HPP:</td>
                <td class="text-center" style="color: {{ $stockOpname->total_difference_qty < 0 ? '#dc2626' : ($stockOpname->total_difference_qty > 0 ? '#059669' : '#333') }};">
                    {{ $stockOpname->total_difference_qty > 0 ? '+' . $stockOpname->total_difference_qty : $stockOpname->total_difference_qty }}
                </td>
                <td></td>
                <td class="text-right" style="color: {{ $stockOpname->total_difference_value < 0 ? '#dc2626' : ($stockOpname->total_difference_value > 0 ? '#059669' : '#333') }};">
                    {{ $stockOpname->total_difference_value < 0 ? '-' : ($stockOpname->total_difference_value > 0 ? '+' : '') }}Rp {{ number_format(abs($stockOpname->total_difference_value), 0, ',', '.') }}
                </td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <table class="signatures">
        <tr>
            <td class="sig-box">
                <p>Petugas Pelaksana Opname,</p>
                <div class="sig-space"></div>
                <p><b>( {{ $stockOpname->user?->name ?? '............................' }} )</b></p>
            </td>
            <td class="sig-box">
                <p>Apoteker Penanggung Jawab / Manager,</p>
                <div class="sig-space"></div>
                <p><b>( {{ $stockOpname->adjuster?->name ?? '............................' }} )</b></p>
            </td>
        </tr>
    </table>
</body>

</html>
