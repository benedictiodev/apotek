<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Faktur {{ $order->id_order }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 4mm 5mm;
            font-family: "Courier New", Courier, monospace;
            font-size: 11px;
            line-height: 1.3;
            color: #000;
            width: 240mm;
        }

        table {
            width: 100%;
            border-collapse: collapse;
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
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }

        .company-info {
            margin: 0;
            font-size: 10px;
        }

        .meta-table td {
            padding: 1px 2px;
            vertical-align: top;
            font-size: 10px;
        }

        .meta-label {
            width: 70px;
            white-space: nowrap;
        }

        .meta-sep {
            width: 10px;
        }

        .items {
            margin-top: 6px;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
        }

        .items th,
        .items td {
            padding: 3px 3px;
            vertical-align: top;
            font-size: 10px;
        }

        .items thead th {
            border-bottom: 1px solid #000;
            font-weight: bold;
        }

        .items .col-no {
            width: 28px;
            text-align: center;
        }

        .items .col-name {
            text-align: left;
        }

        .items .col-qty {
            width: 70px;
            text-align: right;
        }

        .items .col-batch {
            width: 110px;
            text-align: left;
        }

        .items .col-price {
            width: 85px;
            text-align: right;
        }

        .items .col-disc {
            width: 45px;
            text-align: right;
        }

        .items .col-total {
            width: 95px;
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
            font-size: 10px;
        }

        .summary-totals {
            width: 45%;
        }

        .totals-table td {
            padding: 2px 3px;
            font-size: 10px;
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
            font-size: 10px;
        }

        .footer-left,
        .footer-mid,
        .footer-right {
            display: table-cell;
            vertical-align: top;
        }

        .footer-left {
            width: 30%;
            text-align: center;
        }

        .footer-mid {
            width: 35%;
            text-align: center;
            padding: 0 8px;
        }

        .footer-right {
            width: 35%;
            text-align: center;
        }

        .sign-space {
            height: 55px;
        }

        .signature-line {
            margin-top: 0;
        }

        .copy-mark {
            text-align: right;
            font-size: 10px;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .terbilang {
            margin-top: 4px;
            font-size: 10px;
            font-style: italic;
        }

        @media print {
            @page {
                size: 241mm 140mm;
                margin: 4mm 5mm;
            }

            body {
                width: auto;
                padding: 0;
            }
        }
    </style>
</head>

<body>
    @php
        $company = Auth::user()->company;
        $customer = $order->Customer;
        $subtotal = (int) $order->total_price_item;
        $totalDiscountOrder = (int) $order->total_discount;
        $totalSupplierDiscount = (int) $order->orders->sum('total_supplier_discount');
        $ppnPercent = (float) $order->tax;
        $ppnAmount = (int) $order->total_tax;
        $grandTotal = (int) $order->total_payment;
        $tempoDays = null;
        if ($order->due_date && $order->date_time) {
            try {
                $tempoDays = \Carbon\Carbon::parse($order->date_time)->startOfDay()->diffInDays(\Carbon\Carbon::parse($order->due_date)->startOfDay(), false);
            } catch (\Throwable $e) {
                $tempoDays = null;
            }
        }
        $dueDateFormatted = $order->due_date ? \Carbon\Carbon::parse($order->due_date)->format('d-m-Y') : '-';
        $orderDateFormatted = $order->date_time ? \Carbon\Carbon::parse($order->date_time)->format('d-m-Y') : '-';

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

    <div class="copy-mark">COPY</div>

    <div class="header">
        <div class="header-left">
            <p class="company-name">{{ $company->name ?? '-' }}</p>
            <p class="company-info">{{ $company->address ?? '' }}</p>
            @if (!empty($company->phone_number))
                <p class="company-info">Telp. {{ $company->phone_number }}</p>
            @endif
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
                <tr>
                    <td class="meta-label">No. Faktur</td>
                    <td class="meta-sep">:</td>
                    <td>{{ $order->id_order }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Tanggal</td>
                    <td class="meta-sep">:</td>
                    <td>{{ $orderDateFormatted }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Tempo</td>
                    <td class="meta-sep">:</td>
                    <td>
                        @if (!is_null($tempoDays) && $tempoDays >= 0)
                            {{ $tempoDays }} Hari ({{ $dueDateFormatted }})
                        @else
                            {{ $dueDateFormatted }}
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th class="col-no">No.</th>
                <th class="col-name">NAMA BARANG</th>
                <th class="col-qty">QTY</th>
                <th class="col-batch">Batch No. / ED</th>
                <th class="col-price">HARGA</th>
                <th class="col-disc">Disc.%</th>
                <th class="col-total">JUMLAH</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->orders as $index => $item)
                @php
                    $batch = $item->Stock->batch ?? '-';
                    $ed = $item->Stock->expired_date ?? null;
                    $edFormatted = $ed ? \Carbon\Carbon::parse($ed)->format('m/y') : '-';
                    $disc = $item->supplier_discount ?? $item->discount ?? 0;
                @endphp
                <tr>
                    <td class="col-no">{{ $index + 1 }}</td>
                    <td class="col-name">{{ $item->Product->name ?? '-' }}</td>
                    <td class="col-qty">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',') }} {{ $item->uom }}</td>
                    <td class="col-batch">{{ $batch }} / {{ $edFormatted }}</td>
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
            <div style="margin-top: 10px;">
                <strong>SERTAKAN SP ASLI</strong>
            </div>
        </div>
        <div class="summary-totals">
            <table class="totals-table">
                <tr>
                    <td class="label">Jumlah</td>
                    <td class="value">{{ number_format($subtotal, 0, ',', '.') }}</td>
                </tr>
                @if ($totalDiscountOrder > 0)
                    <tr>
                        <td class="label">Diskon Order ({{ rtrim(rtrim(number_format((float) $order->discount, 2, ',', '.'), '0'), ',') }}%)</td>
                        <td class="value">{{ number_format($totalDiscountOrder, 0, ',', '.') }}</td>
                    </tr>
                @endif
                @if ($totalSupplierDiscount > 0)
                    <tr>
                        <td class="label">Diskon Item</td>
                        <td class="value">{{ number_format($totalSupplierDiscount, 0, ',', '.') }}</td>
                    </tr>
                @endif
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
            </table>
        </div>
    </div>

    <div class="footer">
        <div class="footer-left">
            <div>Telah diterima dengan baik,</div>
            <div class="sign-space"></div>
            <div class="signature-line">( ............................ )</div>
            <div style="margin-top:4px; text-align:left;">Tanda tangan / nama jelas / stempel</div>
            <div style="text-align:left;">Tgl .......... Jam ..........</div>
        </div>
        <div class="footer-mid">
            <div style="font-weight:bold;">PERHATIAN</div>
            <div style="margin-top:4px;">Klaim selambat-lambatnya 5 hari setelah</div>
            <div>barang diterima.</div>
        </div>
        <div class="footer-right">
            <div>Hormat kami,</div>
            <div class="sign-space"></div>
            <div class="signature-line">( {{ $order->User->name ?? '....................' }} )</div>
        </div>
    </div>

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>

</html>
