<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Shift #{{ $shift->id }} - {{ $shift->user?->name }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        /* POS-58 Thermal Printer Layout (44mm Printable Content Area) */
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            font-weight: 500;
            line-height: 1.25;
            color: #000;
            background-color: #fff;
            width: 44mm;
            max-width: 44mm;
            margin: 0 auto;
            padding: 2px 0;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .no-print-btn {
            text-align: center;
            margin-bottom: 10px;
            width: 100%;
        }

        .no-print-btn button {
            padding: 7px 12px;
            background-color: #059669;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            font-size: 12px;
            width: 100%;
        }

        .receipt-container {
            width: 44mm;
            max-width: 44mm;
            margin: 0 auto;
            padding-right: 2px;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 5px;
        }

        .pharmacy-name {
            font-size: 13.5px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .pharmacy-info {
            font-size: 10.5px;
        }

        .title-box {
            text-align: center;
            font-weight: bold;
            font-size: 12px;
            margin: 4px 0;
        }

        .dashed-line {
            border-top: 1px dashed #000;
            margin: 5px 0;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            margin-bottom: 2px;
        }

        .info-row span:last-child {
            padding-right: 1px;
            text-align: right;
        }

        .bold {
            font-weight: bold;
        }

        .section-title {
            font-weight: bold;
            font-size: 11.5px;
            margin: 4px 0 2px 0;
            text-transform: uppercase;
        }

        .signature-section {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            text-align: center;
        }

        .signature-box {
            width: 48%;
        }

        .signature-space {
            height: 25px;
        }

        .footer-note {
            text-align: center;
            font-size: 9.5px;
            margin-top: 8px;
            color: #444;
        }

        @media print {
            @page {
                size: 58mm auto;
                margin: 0mm;
            }

            body {
                width: 44mm !important;
                max-width: 44mm !important;
                margin: 0 auto !important;
                padding: 1mm 0 !important;
            }

            .receipt-container {
                width: 44mm !important;
                max-width: 44mm !important;
                padding-right: 2px !important;
            }

            .no-print-btn {
                display: none !important;
            }
        }
    </style>
</head>

<body onload="window.print();">
    <div class="no-print-btn">
        <button onclick="window.print();">🖨️ Cetak Rekap Shift POS-58</button>
    </div>

    <div class="receipt-container">
        <div class="receipt-header">
            <div class="pharmacy-name">{{ \App\Models\Setting::get('pharmacy_name', 'APOTEK SEHAT SENTOSA') }}</div>
            <div class="pharmacy-info">
                {{ \App\Models\Setting::get('pharmacy_address', 'Jl. Sudirman No. 123, Jakarta') }}</div>
            <div class="pharmacy-info">Telp: {{ \App\Models\Setting::get('pharmacy_phone', '0812-3456-7890') }}</div>
        </div>

        <div class="dashed-line"></div>

        <div class="title-box">
            BERITA ACARA TUTUP SHIFT<br>
            <span style="font-weight: normal; font-size: 10.5px;">Shift #{{ $shift->id }}
                ({{ strtoupper($shift->status) }})</span>
        </div>

        <div class="dashed-line"></div>

        <div class="info-row">
            <span>Kasir:</span>
            <span class="bold">{{ $shift->user?->name ?? 'Kasir' }}</span>
        </div>
        <div class="info-row">
            <span>Buka:</span>
            <span>{{ $shift->start_time->format('d/m/y H:i') }}</span>
        </div>
        <div class="info-row">
            <span>Tutup:</span>
            <span>{{ $shift->end_time ? $shift->end_time->format('d/m/y H:i') : '-' }}</span>
        </div>
        <div class="info-row">
            <span>Transaksi:</span>
            <span class="bold">{{ $shift->transactions_count }} Struk</span>
        </div>

        <div class="dashed-line"></div>
        <div class="section-title">RINCIAN REKAP KAS</div>

        <div class="info-row">
            <span>Modal Awal:</span>
            <span>Rp {{ number_format($shift->starting_cash, 0, ',', '.') }}</span>
        </div>
        <div class="info-row">
            <span>Sales Cash:</span>
            <span>Rp {{ number_format($shift->cash_sales, 0, ',', '.') }}</span>
        </div>
        <div class="info-row">
            <span>Sales QR/Trf:</span>
            <span>Rp {{ number_format($shift->non_cash_sales, 0, ',', '.') }}</span>
        </div>
        <div class="info-row bold">
            <span>Total Sales:</span>
            <span>Rp {{ number_format($shift->total_sales, 0, ',', '.') }}</span>
        </div>

        <div class="dashed-line"></div>

        <div class="info-row bold">
            <span>Kas Seharusnya:</span>
            <span>Rp {{ number_format($shift->expected_cash, 0, ',', '.') }}</span>
        </div>
        @if($shift->actual_cash !== null)
            <div class="info-row bold">
                <span>Kas Fisik:</span>
                <span>Rp {{ number_format($shift->actual_cash, 0, ',', '.') }}</span>
            </div>
            <div class="info-row bold">
                <span>Selisih Kas:</span>
                <span>
                    @if($shift->cash_difference == 0)
                        PAS (Rp 0)
                    @elseif($shift->cash_difference > 0)
                        +Rp {{ number_format($shift->cash_difference, 0, ',', '.') }}
                    @else
                        -Rp {{ number_format(abs($shift->cash_difference), 0, ',', '.') }}
                    @endif
                </span>
            </div>
        @endif

        @if($shift->notes || $shift->closing_notes)
            <div class="dashed-line"></div>
            @if($shift->notes)
                <div style="font-size: 10.5px; margin-bottom: 2px;"><b>Catatan Buka:</b> {{ $shift->notes }}</div>
            @endif
            @if($shift->closing_notes)
                <div style="font-size: 10.5px;"><b>Catatan Tutup:</b> {{ $shift->closing_notes }}</div>
            @endif
        @endif

        <div class="signature-section">
            <div class="signature-box">
                <div>Kasir</div>
                <div class="signature-space"></div>
                <div>({{ $shift->user?->name ?? 'Kasir' }})</div>
            </div>
            <div class="signature-box">
                <div>Manager</div>
                <div class="signature-space"></div>
                <div>( Spv/MGR )</div>
            </div>
        </div>

        <div class="dashed-line"></div>
        <div class="footer-note">
            -- Printer: {{ \App\Models\Setting::get('printer_name', 'POS-58') }} --
        </div>
    </div>
</body>

</html>