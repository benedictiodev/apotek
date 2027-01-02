@extends('layouts.index')

@section('main')
  <div>
    <div class="mb-4">
      <nav class="mb-5 flex" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 text-sm font-medium md:space-x-2">
          <li class="inline-flex items-center">
            <a href="#" class="inline-flex items-center text-gray-700 hover:text-primary-600">Beranda</a>
          </li>
          <li>
            <div class="flex items-center">
              <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
              <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Order</span>
            </div>
          </li>
          <li>
            <div class="flex items-center">
              <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
              <a href="{{ route('dashboard.order.return.index') }}" class="ml-1 text-gray-400 md:ml-2 hover:text-primary-600">Daftar Retur</a>
            </div>
          </li>
          <li>
            <div class="flex items-center">
              <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
              <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Detail Retur</span>
            </div>
          </li>
        </ol>
      </nav>
      <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl mb-4">Detail Retur {{ $orderReturn->return_number }}</h1>
      <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('dashboard.order.return.index') }}"
          class="w-fit shadow-lg justify-center rounded-lg bg-slate-400 px-5 py-2 text-center text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-300">
          Kembali
        </a>
        <a href="{{ route('dashboard.order.return.print', ['id' => $orderReturn->id]) }}" target="_blank"
          class="w-fit shadow-lg justify-center rounded-lg bg-blue-700 px-5 py-2 text-center text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
          Cetak Struk Retur
        </a>
      </div>
    </div>

    @if (session('success'))
      <div class="mb-4 rounded-lg bg-green-50 p-4 text-sm text-green-800" role="alert">
        <span class="font-medium">{{ session('success') }}</span>
      </div>
    @endif

    <div class="p-4 bg-white rounded-lg shadow-lg sm:p-6 space-y-6">
      <dl class="grid grid-cols-1 gap-3 rounded-lg bg-gray-50 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div>
          <dt class="text-gray-500">No Retur</dt>
          <dd class="font-semibold text-gray-900">{{ $orderReturn->return_number }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">No Order</dt>
          <dd class="font-semibold text-gray-900">{{ $orderReturn->Order?->id_order ?? '-' }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">Waktu</dt>
          <dd class="font-semibold text-gray-900">{{ $orderReturn->date_time }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">Kasir</dt>
          <dd class="font-semibold text-gray-900">{{ $orderReturn->User?->name ?? '-' }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">Jenis Retur</dt>
          <dd class="font-semibold text-gray-900">{{ $orderReturn->return_type === 'exchange' ? 'Tukar Barang' : 'Uang Kembali' }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">Metode Pengembalian</dt>
          <dd class="font-semibold text-gray-900">{{ $orderReturn->refund_method ?? '-' }}</dd>
        </div>
        <div class="sm:col-span-2">
          <dt class="text-gray-500">Alasan Retur</dt>
          <dd class="font-semibold text-gray-900">{{ $orderReturn->reason }}</dd>
        </div>
      </dl>

      <div>
        <h2 class="mb-3 text-base font-semibold text-gray-900">Produk Dikembalikan</h2>
        <div class="overflow-x-auto">
          <table class="min-w-max w-full table-auto divide-y divide-gray-200">
            <thead class="bg-sky-300">
              <tr>
                <th class="p-3 text-left text-xs font-bold uppercase text-white">Kode</th>
                <th class="p-3 text-left text-xs font-bold uppercase text-white">Nama</th>
                <th class="p-3 text-left text-xs font-bold uppercase text-white">Batch</th>
                <th class="p-3 text-right text-xs font-bold uppercase text-white">Qty</th>
                <th class="p-3 text-left text-xs font-bold uppercase text-white">Satuan</th>
                <th class="p-3 text-right text-xs font-bold uppercase text-white">Nilai Retur</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
              @forelse ($orderReturn->Details as $item)
                <tr>
                  <td class="whitespace-nowrap p-3 text-sm text-gray-500">{{ $item->Product->code ?? '-' }}</td>
                  <td class="whitespace-nowrap p-3 text-sm font-medium text-gray-900">{{ $item->Product->name ?? '-' }}</td>
                  <td class="whitespace-nowrap p-3 text-sm text-gray-500">{{ $item->Stock->batch ?? '-' }}</td>
                  <td class="whitespace-nowrap p-3 text-right text-sm text-gray-900">{{ $item->quantity }}</td>
                  <td class="whitespace-nowrap p-3 text-sm text-gray-900">{{ $item->uom }}</td>
                  <td class="whitespace-nowrap p-3 text-right text-sm font-medium text-gray-900">{{ format_rupiah($item->refund_amount) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="p-4 text-center text-sm text-gray-500">Tidak ada data.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      @if ($orderReturn->ExchangeDetails->isNotEmpty())
        <div>
          <h2 class="mb-3 text-base font-semibold text-gray-900">Produk Pengganti (Tukar Barang)</h2>
          <div class="overflow-x-auto">
            <table class="min-w-max w-full table-auto divide-y divide-gray-200">
              <thead class="bg-sky-300">
                <tr>
                  <th class="p-3 text-left text-xs font-bold uppercase text-white">Kode</th>
                  <th class="p-3 text-left text-xs font-bold uppercase text-white">Nama</th>
                  <th class="p-3 text-left text-xs font-bold uppercase text-white">Batch</th>
                  <th class="p-3 text-right text-xs font-bold uppercase text-white">Qty</th>
                  <th class="p-3 text-left text-xs font-bold uppercase text-white">Satuan</th>
                  <th class="p-3 text-right text-xs font-bold uppercase text-white">Harga</th>
                  <th class="p-3 text-right text-xs font-bold uppercase text-white">Total</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 bg-white">
                @foreach ($orderReturn->ExchangeDetails as $item)
                  <tr>
                    <td class="whitespace-nowrap p-3 text-sm text-gray-500">{{ $item->Product->code ?? '-' }}</td>
                    <td class="whitespace-nowrap p-3 text-sm font-medium text-gray-900">{{ $item->Product->name ?? '-' }}</td>
                    <td class="whitespace-nowrap p-3 text-sm text-gray-500">{{ $item->Stock->batch ?? '-' }}</td>
                    <td class="whitespace-nowrap p-3 text-right text-sm text-gray-900">{{ $item->quantity }}</td>
                    <td class="whitespace-nowrap p-3 text-sm text-gray-900">{{ $item->uom }}</td>
                    <td class="whitespace-nowrap p-3 text-right text-sm text-gray-900">{{ format_rupiah($item->price) }}</td>
                    <td class="whitespace-nowrap p-3 text-right text-sm font-medium text-gray-900">{{ format_rupiah($item->total_price) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif

      <dl class="grid grid-cols-1 gap-3 rounded-lg bg-gray-50 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div>
          <dt class="text-gray-500">Total Nilai Retur</dt>
          <dd class="font-bold text-gray-900">{{ format_rupiah($orderReturn->total_refund) }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">Nilai Tukar Barang</dt>
          <dd class="font-bold text-gray-900">{{ format_rupiah($orderReturn->exchange_total) }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">Uang Kembali</dt>
          <dd class="font-bold text-amber-700">{{ format_rupiah($orderReturn->cash_refund) }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">Kekurangan Dibayar Pembeli</dt>
          <dd class="font-bold text-rose-700">{{ format_rupiah($orderReturn->cash_topup ?? 0) }}</dd>
        </div>
      </dl>
    </div>
  </div>
@endsection
