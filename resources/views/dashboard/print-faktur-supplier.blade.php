<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" translate="no" class="notranslate">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="google" content="notranslate">
    <title>Faktur {{ $order->id_order }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 4mm 5mm;
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            font-size: 15px;
            line-height: 1.45;
            color: #000;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            word-wrap: break-word;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .bold {
            font-weight: bold;
        }

        .header {
            display: table;
            width: 100%;
            margin-bottom: 6px;
        }

        .header-left,
        .header-right {
            display: table-cell;
            vertical-align: top;
        }

        .header-left {
            width: 55%;
            padding-right: 10px;
        }

        .header-right {
            width: 45%;
        }

        .company-name {
            font-size: 22px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }

        .company-info {
            margin: 0;
            font-size: 13px;
        }

        .meta-table td {
            padding: 1px 2px;
            vertical-align: top;
            font-size: 13px;
        }

        .meta-label {
            width: 70px;
            white-space: nowrap;
        }

        .meta-sep {
            width: 10px;
        }

        .invoice-meta {
            display: table;
            width: 100%;
            margin-top: 8px;
            margin-bottom: 2px;
            font-size: 13px;
        }

        .invoice-meta > div {
            display: table-cell;
            vertical-align: top;
        }

        .invoice-meta .meta-left {
            width: 40%;
            text-align: left;
        }

        .invoice-meta .meta-center {
            width: 30%;
            text-align: center;
        }

        .invoice-meta .meta-right {
            width: 30%;
            text-align: right;
        }

        .invoice-submeta {
            margin-bottom: 4px;
            font-size: 13px;
        }

        .items {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
        }

        .items th,
        .items td {
            padding: 3px 2px;
            vertical-align: top;
            font-size: 13px;
            font-weight: bold;
        }

        .items thead th {
            border-bottom: 1px solid #000;
            font-weight: bold;
        }

        .items .col-no {
            width: 4%;
            text-align: center;
        }

        .items .col-name {
            width: 35%;
            text-align: left;
        }

        .items .col-qty {
            width: 12%;
            text-align: right;
            padding-right: 16px;
        }

        .items .col-batch {
            width: 13%;
            text-align: left;
            padding-left: 12px;
        }

        .items .col-price {
            width: 12%;
            text-align: right;
        }

        .items .col-disc {
            width: 8%;
            text-align: right;
        }

        .items .col-total {
            width: 16%;
            text-align: right;
        }

        .summary-wrap {
            display: table;
            width: 100%;
            margin-top: 6px;
        }

        .summary-note,
        .summary-totals {
            display: table-cell;
            vertical-align: top;
        }

        .summary-note {
            width: 55%;
            padding-right: 10px;
            font-size: 13px;
        }

        .summary-totals {
            width: 45%;
        }

        .totals-table td {
            padding: 2px 3px;
            font-size: 13px;
        }

        .totals-table .label {
            text-align: left;
        }

        .totals-table .value {
            text-align: right;
            white-space: nowrap;
        }

        .totals-table .grand td {
            border-top: 1px solid #000;
            font-weight: bold;
            padding-top: 4px;
        }

        .footer {
            display: table;
            width: 100%;
            margin-top: 18px;
            font-size: 13px;
        }

        .footer-left,
        .footer-right {
            display: table-cell;
            vertical-align: top;
        }

        .footer-left {
            width: 50%;
            text-align: center;
        }

        .footer-right {
            width: 50%;
            text-align: center;
        }

        .sign-space {
            height: 55px;
        }

        .signature-line {
            margin-top: 0;
        }

        .terbilang {
            margin-top: 4px;
            font-size: 13px;
            font-style: italic;
        }

        @media print {
            @page {
                size: portrait;
                margin: 8mm 10mm;
            }

            html, body {
                width: 100%;
                margin: 0;
                padding: 0;
            }

            .meta-table td,
            .invoice-meta,
            .invoice-submeta,
            .summary-note,
            .totals-table td,
            .footer,
            .terbilang {
                font-weight: bold;
            }
        }
    </style>
</head>

<body>
    @php
        $company = Auth::user()->company;
        $customer = $order->Customer;
        $subtotal = (int) $order->total_price_item;
        $grossTotal = (int) $order->orders->sum('total_price');
        $totalDiscountOrder = (int) $order->total_discount;
        $totalSupplierDiscount = (int) $order->orders->sum('total_supplier_discount');
        $totalItemDiscount = (int) $order->orders->sum('total_discount');
        $totalDiscount = $totalDiscountOrder + $totalSupplierDiscount + $totalItemDiscount;
        $ppnPercent = (float) $order->tax;
        $ppnAmount = (int) $order->total_tax;
        $grandTotal = (int) $order->total_payment;
        $dueDateFormatted = $order->due_date ? \Carbon\Carbon::parse($order->due_date)->format('d-m-Y') : '-';
        $deliveryDateFormatted = $order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('d-m-Y') : '-';
        $paymentTypeLabel = ($order->payment_type ?? 'cash') === 'credit' ? 'Kredit' : 'Tunai';
        $orderDateFormatted = $order->date_time ? \Carbon\Carbon::parse($order->date_time)->format('d-m-Y') : '-';
        $orderDateTimeFormatted = $order->date_time ? \Carbon\Carbon::parse($order->date_time)->format('d/m/Y G:i') : '-';

        $terbilang = function ($number) {
            $number = abs((int) $number);
            $words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
            $toWords = function ($n) use (&$toWords, $words) {
                if ($n < 12) return $words[$n];
                if ($n < 20) return $toWords($n - 10) . ' belas';
                if ($n < 100) return trim($toWords(intdiv($n, 10)) . ' puluh ' . $toWords($n % 10));
                if ($n < 200) return trim('seratus ' . $toWords($n - 100));
                if ($n < 1000) return trim($toWords(intdiv($n, 100)) . ' ratus ' . $toWords($n % 100));
                if ($n < 2000) return trim('seribu ' . $toWords($n - 1000));
                if ($n < 1000000) return trim($toWords(intdiv($n, 1000)) . ' ribu ' . $toWords($n % 1000));
                if ($n < 1000000000) return trim($toWords(intdiv($n, 1000000)) . ' juta ' . $toWords($n % 1000000));
                if ($n < 1000000000000) return trim($toWords(intdiv($n, 1000000000)) . ' milyar ' . $toWords($n % 1000000000));
                return trim($toWords(intdiv($n, 1000000000000)) . ' triliun ' . $toWords($n % 1000000000000));
            };
            if ($number === 0) return 'nol';
            return trim($toWords($number));
        };
    @endphp

    <div class="header">
        <div class="header-left">
        </div>
        <div class="header-right">
            <table class="meta-table">
                <tr>
                    <td class="meta-label">Kepada Yth</td>
                    <td class="meta-sep">:</td>
                    <td class="bold">{{ $customer->name ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Alamat</td>
                    <td class="meta-sep">:</td>
                    <td>{{ $customer->address ?? '-' }}</td>
                </tr>
                @if (!empty($customer?->phone_number))
                    <tr>
                        <td class="meta-label">Telp</td>
                        <td class="meta-sep">:</td>
                        <td>{{ $customer->phone_number }}</td>
                    </tr>
                @endif
            </table>
        </div>
    </div>

    <div class="invoice-meta">
        <div class="meta-left"><strong>No. Faktur</strong> : {{ $order->id_order }}</div>
        <div class="meta-center"><strong>Tanggal</strong> : {{ $orderDateFormatted }}</div>
        <div class="meta-right">
            @if ($order->due_date)
                <strong>Jatuh Tempo</strong> : {{ $dueDateFormatted }}
            @else
                <strong>Pembayaran</strong> : {{ $paymentTypeLabel }}
            @endif
        </div>
    </div>
    <div class="invoice-submeta">{{ $orderDateTimeFormatted }} / {{ $order->User->name ?? '-' }}</div>
    <div class="invoice-submeta"><strong>Jenis Pembayaran</strong> : {{ $paymentTypeLabel }} &nbsp;|&nbsp; <strong>Tanggal Pengiriman</strong> : {{ $deliveryDateFormatted }}</div>

    <table class="items">
        <thead>
            <tr>
                <th class="col-no">No.</th>
                <th class="col-name">NAMA BARANG</th>
                <th class="col-qty">QTY</th>
                <th class="col-batch">Batch No.</th>
                <th class="col-price">HARGA</th>
                <th class="col-disc">Disc.%</th>
                <th class="col-total">JUMLAH</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->orders as $index => $item)
                @php
                    $batch = $item->Stock->batch ?? '-';
                    $disc = $item->supplier_discount ?? $item->discount ?? 0;
                @endphp
                <tr>
                    <td class="col-no">{{ $index + 1 }}</td>
                    <td class="col-name">{{ $item->Product->name ?? '-' }}</td>
                    <td class="col-qty">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',') }} {{ $item->uom }}</td>
                    <td class="col-batch">{{ $batch }}</td>
                    <td class="col-price">{{ number_format((float) $item->price, 0, ',', '.') }}</td>
                    <td class="col-disc">{{ rtrim(rtrim(number_format((float) $disc, 2, ',', '.'), '0'), ',') }}</td>
                    <td class="col-total">{{ number_format((float) $item->amount, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-wrap">
        <div class="summary-note">
            <div class="terbilang">
                <strong>Terbilang :</strong> # {{ ucwords($terbilang($grandTotal)) }} rupiah #
            </div>
        </div>
        <div class="summary-totals">
            <table class="totals-table">
                <tr>
                    <td class="label">Total Sebelum Diskon</td>
                    <td class="value">{{ number_format($grossTotal > 0 ? $grossTotal : $subtotal, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="label">Total Diskon</td>
                    <td class="value">{{ number_format($totalDiscount, 0, ',', '.') }}</td>
                </tr>
                @if ($ppnAmount > 0 || $ppnPercent > 0)
                    <tr>
                        <td class="label">PPN {{ rtrim(rtrim(number_format($ppnPercent, 2, ',', '.'), '0'), ',') }}%</td>
                        <td class="value">{{ number_format($ppnAmount, 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr class="grand">
                    <td class="label">TOTAL</td>
                    <td class="value">Rp {{ number_format($grandTotal, 0, ',', '.') }}</td>
                </tr>
                @if (($order->payment_type ?? 'cash') === 'credit')
                    <tr>
                        <td class="label">Dibayar (Uang Muka)</td>
                        <td class="value">{{ number_format((int) $order->payment, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="grand">
                        <td class="label">Sisa Tagihan</td>
                        <td class="value">Rp {{ number_format(max(0, $grandTotal - (int) $order->payment), 0, ',', '.') }}</td>
                    </tr>
                @endif
            </table>
        </div>
    </div>

    <div class="footer">
        <div class="footer-left">
            <div>Telah diterima dengan baik,</div>
            <div class="sign-space"></div>
            <div class="signature-line">( ............................ )</div>
            <div style="margin-top:8px;">Tanda tangan / nama jelas / stempel</div>
            <div>Tgl .......... Jam ..........</div>
        </div>
        <div class="footer-right">
            <div>Hormat kami,</div>
            <div class="sign-space"></div>
            <div class="signature-line">( ............................ )</div>
        </div>
    </div>

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>

</html>
