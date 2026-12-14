<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lembar Kerja Stok Opname #{{ $stockOpname->opname_number }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11.5px;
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
            letter-spacing: 0.5px;
        }

        .pharmacy-info {
            font-size: 10.5px;
            color: #333;
        }

        .document-title {
            font-size: 14px;
            font-weight: bold;
            margin-top: 6px;
            text-decoration: underline;
        }

        .meta-table {
            width: 100%;
            margin-bottom: 12px;
            font-size: 11px;
        }

        .meta-table td {
            padding: 2px 4px;
            vertical-align: top;
        }

        .opname-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
            margin-bottom: 15px;
        }

        .opname-table th,
        .opname-table td {
            border: 1px solid #333;
            padding: 5px 6px;
        }

        .opname-table th {
            background-color: #f2f2f2;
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

        .empty-box {
            height: 24px;
            background-color: #fff;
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
        <button class="btn-print" onclick="window.print();">🖨️ Cetak Lembar Kerja Opname</button>
    </div>

    <div class="header">
        <div class="pharmacy-name">{{ \App\Models\Setting::get('pharmacy_name', 'APOTEK SEHAT SENTOSA') }}</div>
        <div class="pharmacy-info">{{ \App\Models\Setting::get('pharmacy_address', 'Jl. Sudirman No. 123, Jakarta') }} | Telp: {{ \App\Models\Setting::get('pharmacy_phone', '0812-3456-7890') }}</div>
        <div class="document-title">LEMBAR KERJA PEMERIKSAAN FISIK STOK (STOCKTAKE WORKSHEET)</div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 18%;"><b>Nomor Sesi:</b></td>
            <td style="width: 32%;">{{ $stockOpname->opname_number }}</td>
            <td style="width: 18%;"><b>Petugas:</b></td>
            <td style="width: 32%;">{{ $stockOpname->user?->name ?? 'Petugas' }}</td>
        </tr>
        <tr>
            <td><b>Tanggal Opname:</b></td>
            <td>{{ $stockOpname->opname_date->format('d F Y') }}</td>
            <td><b>Lingkup / Kategori:</b></td>
            <td>{{ $stockOpname->category?->name ?? 'Semua Obat Aktif' }} ({{ $stockOpname->total_items }} Obat)</td>
        </tr>
        @if($stockOpname->notes)
            <tr>
                <td><b>Catatan Sesi:</b></td>
                <td colspan="3">{{ $stockOpname->notes }}</td>
            </tr>
        @endif
    </table>

    <table class="opname-table">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 75px;">Kode</th>
                <th>Nama Obat & Kemasan</th>
                <th style="width: 85px;">Kategori</th>
                <th style="width: 65px;">Satuan</th>
                <th style="width: 70px;">Stok Sistem</th>
                <th style="width: 80px;">Hitung Fisik</th>
                <th style="width: 65px;">Selisih</th>
                <th style="width: 120px;">Kondisi / Catatan Rak</th>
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
                    <td>
                        <span class="font-bold">{{ $prod?->name }}</span>
                        @if(count($prod?->available_units ?? []) > 1)
                            <small style="display: block; color: #555;">{{ $prod?->formatted_stock_breakdown }}</small>
                        @endif
                    </td>
                    <td>{{ $prod?->category?->name ?? 'Umum' }}</td>
                    <td class="text-center">{{ $unitShort }}</td>
                    <td class="text-right font-bold">{{ $item->system_stock }}</td>
                    <td class="empty-box"></td>
                    <td class="empty-box"></td>
                    <td class="empty-box"></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td class="sig-box">
                <p>Petugas Penghitung Fisik,</p>
                <div class="sig-space"></div>
                <p><b>( {{ $stockOpname->user?->name ?? '............................' }} )</b></p>
            </td>
            <td class="sig-box">
                <p>Apoteker Penanggung Jawab / Manager,</p>
                <div class="sig-space"></div>
                <p><b>( .................................................. )</b></p>
            </td>
        </tr>
    </table>
</body>

</html>
