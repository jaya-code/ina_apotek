<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk POS-58 #{{ $sale->receipt_number }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        /* 
          POS-58 Printer Specs:
          Paper Roll Width = 58mm
          Physical Printable Head Width = ~44mm
          Using crisp Arial sans-serif typography with 11px-13.5px font size for high legibility on thermal print paper.
        */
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

        .item-name {
            font-weight: bold;
            display: block;
            font-size: 11.5px;
            word-break: break-word;
            margin-bottom: 1px;
        }

        .item-detail {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
        }

        .totals-section {
            font-size: 11px;
        }

        .totals-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            font-weight: 600;
        }

        .info-row span:last-child,
        .item-detail span:last-child,
        .totals-row span:last-child {
            padding-right: 1px;
            text-align: right;
        }

        .grand-total {
            font-weight: bold;
            font-size: 13.5px;
            margin: 3px 0;
        }

        .footer-note {
            text-align: center;
            font-size: 10px;
            margin-top: 8px;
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
        <button onclick="window.print();">🖨️ Cetak Struk POS-58</button>
    </div>

    <div class="receipt-container">
        <div class="receipt-header">
            <div class="pharmacy-name">{{ \App\Models\Setting::get('pharmacy_name', 'APOTEK SEHAT SENTOSA') }}</div>
            <div class="pharmacy-info">
                {{ \App\Models\Setting::get('pharmacy_address', 'Jl. Sudirman No. 123, Jakarta') }}</div>
            <div class="pharmacy-info">Telp: {{ \App\Models\Setting::get('pharmacy_phone', '0812-3456-7890') }}</div>
            @if(\App\Models\Setting::get('sia_number'))
                <div class="pharmacy-info">SIA: {{ \App\Models\Setting::get('sia_number') }}</div>
            @endif
        </div>

        <div class="dashed-line"></div>

        <div class="info-row">
            <span>No: {{ $sale->receipt_number }}</span>
        </div>
        <div class="info-row">
            <span>Tgl: {{ $sale->transaction_date->format('d/m/Y H:i') }}</span>
        </div>
        <div class="info-row">
            <span>Kasir: {{ $sale->user?->name ?? 'Kasir' }}</span>
        </div>
        <div class="info-row">
            <span>Plg: {{ $sale->customer_name }}{{ $sale->customer_phone ? ' ('.$sale->customer_phone.')' : '' }}{{ $sale->isForeigner() ? ' [WNA]' : '' }} ({{ strtoupper($sale->payment_method) }})</span>
        </div>

        <div class="dashed-line"></div>

        <div class="items-section">
            @foreach($sale->items as $item)
                <div style="margin-bottom: 4px;">
                    <div class="item-name">{{ $item->product?->name }}</div>
                    <div class="item-detail">
                        <span>{{ $item->qty }} {{ $item->unit?->short_name ?? $item->product?->unit?->short_name ?? '' }} x {{ number_format($item->price, 0, ',', '.') }}</span>
                        <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="dashed-line"></div>

        <div class="totals-section">
            <div class="totals-row">
                <span>Subtotal:</span>
                <span>Rp {{ number_format($sale->total_amount + $sale->discount_amount, 0, ',', '.') }}</span>
            </div>
            @if($sale->discount_amount > 0)
                <div class="totals-row">
                    <span>Diskon:</span>
                    <span>-Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="dashed-line"></div>
            <div class="totals-row grand-total">
                <span>TOTAL:</span>
                <span>Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="totals-row">
                <span>Bayar:</span>
                <span>Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</span>
            </div>
            <div class="totals-row">
                <span>Kembali:</span>
                <span>Rp {{ number_format($sale->change_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="dashed-line"></div>

        <div class="footer-note">
            <p style="font-weight: bold;">Terima kasih atas kunjungan Anda</p>
            <p>Semoga Lekas Sembuh!</p>
            <p style="margin-top: 4px; font-size: 9px; color: #555;">--
                {{ \App\Models\Setting::get('printer_name', 'POS-58') }} --</p>
        </div>
    </div>
</body>

</html>