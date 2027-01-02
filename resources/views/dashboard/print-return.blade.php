<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" translate="no" class="notranslate">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="google" content="notranslate">
    <title>Struk Retur</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            @page {
                size: auto;
                margin: 1mm 2mm 0 0;
            }
        }
    </style>
</head>

<body class="box-border text-sm/4 w-[58mm] mx-auto font-mono">
    <p class="text-base font-semibold text-center">{{ Auth::user()->company->name }}</p>
    <p class="text-center capitalize text-xs">{{ Auth::user()->company->address }}</p>

    <hr class="border-t border-black border-dashed my-1.5" />

    <p class="text-center font-semibold">STRUK RETUR</p>

    <table class="table table-auto border-collapse w-full">
        <tbody>
            <tr>
                <td class="text-left">Retur</td>
                <td class="px-2">:</td>
                <td>{{ $return->return_number }}</td>
            </tr>
            <tr>
                <td class="text-left">Faktur</td>
                <td class="px-2">:</td>
                <td>{{ $return->Order->id_order ?? '-' }}</td>
            </tr>
            <tr>
                <td class="text-left">Tgl</td>
                <td class="px-2">:</td>
                <td>{{ $return->date_time }}</td>
            </tr>
            <tr>
                <td class="text-left">Kasir</td>
                <td class="px-2">:</td>
                <td>{{ $return->User->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="text-left">Jenis</td>
                <td class="px-2">:</td>
                <td>{{ $return->return_type === 'exchange' ? 'Tukar Barang' : 'Uang Kembali' }}</td>
            </tr>
        </tbody>
    </table>

    <hr class="border-t border-black border-dashed my-1.5" />

    <p class="font-semibold">Barang Dikembalikan</p>
    @foreach ($return->Details as $item)
        <p>{{ $item->Product->name ?? '-' }}</p>
        <table class="table table-auto border-collapse w-full">
            <tbody>
                <tr>
                    <td class="text-left">{{ $item->quantity }} {{ $item->uom }}</td>
                    <td class="text-right pe-2">{{ number_format($item->refund_amount, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @endforeach

    @if ($return->ExchangeDetails->isNotEmpty())
        <hr class="border-t border-black border-dashed my-1.5" />
        <p class="font-semibold">Barang Pengganti</p>
        @foreach ($return->ExchangeDetails as $item)
            <p>{{ $item->Product->name ?? '-' }}</p>
            <table class="table table-auto border-collapse w-full">
                <tbody>
                    <tr>
                        <td class="text-left">{{ $item->quantity }} {{ $item->uom }}</td>
                        <td class="text-right pe-2">{{ number_format($item->total_price, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        @endforeach
    @endif

    <hr class="border-t border-black border-dashed my-1.5" />

    <table class="table table-auto border-collapse ml-auto me-2">
        <tbody>
            <tr>
                <td class="text-left">Total Retur</td>
                <td class="px-2">:</td>
                <td class="text-right">Rp {{ number_format($return->total_refund, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-left">Tukar Barang</td>
                <td class="px-2">:</td>
                <td class="text-right">Rp {{ number_format($return->exchange_total, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="text-left">Uang Kembali</td>
                <td class="px-2">:</td>
                <td class="text-right">Rp {{ number_format($return->cash_refund, 0, ',', '.') }}</td>
            </tr>
            @if ($return->refund_method)
                <tr>
                    <td class="text-left">Metode</td>
                    <td class="px-2">:</td>
                    <td class="text-right">{{ $return->refund_method }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <p class="text-xs mt-2">Alasan: {{ $return->reason }}</p>

    <hr class="border-t border-black border-dashed my-1.5" />

    <p class="text-center">TERIMA KASIH</p>
    <p class="text-center mt-2">Support by Cresca</p>

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>

</html>
