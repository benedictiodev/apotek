@extends('layouts.index')

@section('main')
  <div>
    <div class="mb-4">
      <nav class="mb-5 flex" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 text-sm font-medium md:space-x-2">
          <li class="inline-flex items-center">
            <a href="#" class="inline-flex items-center text-gray-700 hover:text-primary-600">
              Beranda
            </a>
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
              <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Daftar Retur</span>
            </div>
          </li>
        </ol>
      </nav>
      <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl mb-4">Daftar Retur Order</h1>
      <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('dashboard.order.list') }}"
          class="w-fit shadow-lg justify-center rounded-lg bg-slate-400 px-5 py-2 text-center text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-300">
          Kembali
        </a>
        <a href="{{ route('dashboard.order.return.create') }}"
          class="w-fit shadow-lg justify-center rounded-lg bg-blue-700 px-5 py-2 text-center text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
          Buat Retur
        </a>
      </div>
    </div>

    @if (session('success'))
      <div class="mb-4 rounded-lg bg-green-50 p-4 text-sm text-green-800" role="alert">
        <span class="font-medium">{{ session('success') }}</span>
      </div>
    @endif
    @if (session('failed'))
      <div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
        <span class="font-medium">{{ session('failed') }}</span>
      </div>
    @endif

    <div class="p-4 bg-white rounded-lg shadow-lg sm:p-6 mb-4">
      <form class="flex flex-wrap items-end gap-2" action="{{ route('dashboard.order.return.index') }}" method="GET"
        id="form-search">
        <div>
          <label for="return-periode" class="mb-1 block text-xs font-medium text-gray-700">Tanggal</label>
          <input type="date" name="periode" id="return-periode"
            class="block w-full rounded-lg border border-gray-300 p-2.5 text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
            value="{{ request('periode') }}">
        </div>
        <div>
          <label for="return-q" class="mb-1 block text-xs font-medium text-gray-700">Cari No Retur / Order</label>
          <input type="text" name="q" id="return-q"
            class="block w-full rounded-lg border border-gray-300 p-2.5 text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
            placeholder="Cari..." value="{{ request('q') }}">
        </div>
        <button type="submit"
          class="rounded-lg bg-primary-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-primary-800 focus:outline-none focus:ring-4 focus:ring-primary-300">
          Cari
        </button>
        @if (request('periode') || request('q'))
          <a href="{{ route('dashboard.order.return.index') }}"
            class="inline-block rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100">
            Reset
          </a>
        @endif
      </form>
    </div>

    <div class="p-4 bg-white rounded-lg shadow-lg sm:p-6">
      <div class="flex flex-col">
        <div class="overflow-x-auto">
          <div class="inline-block min-w-full align-middle">
            <div class="overflow-hidden shadow rounded-lg">
              <table class="min-w-max w-full table-auto divide-y divide-gray-200">
                <thead class="bg-sky-300">
                  <tr>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">No Retur</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Waktu</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">No Order</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Jenis Retur</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Alasan</th>
                    <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">Nilai Retur</th>
                    <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">Nilai Tukar</th>
                    <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">Uang Kembali</th>
                    <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">Kekurangan Bayar</th>
                    <th scope="col" class="p-4 text-center text-base font-bold uppercase text-white">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                  @forelse ($data as $item)
                    <tr class="hover:bg-gray-100">
                      <td class="whitespace-nowrap p-4 text-sm font-medium text-gray-900">{{ $item->return_number }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">{{ $item->date_time }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->Order?->id_order ?? '-' }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">
                        {{ $item->return_type === 'exchange' ? 'Tukar Barang' : 'Uang Kembali' }}
                      </td>
                      <td class="p-4 text-sm font-normal text-gray-500 max-w-xs truncate" title="{{ $item->reason }}">
                        {{ $item->reason }}
                      </td>
                      <td class="whitespace-nowrap p-4 text-right text-sm font-normal text-gray-900">{{ format_rupiah($item->total_refund) }}</td>
                      <td class="whitespace-nowrap p-4 text-right text-sm font-normal text-gray-900">{{ $item->exchange_total ? format_rupiah($item->exchange_total) : '-' }}</td>
                      <td class="whitespace-nowrap p-4 text-right text-sm font-normal text-gray-900">{{ $item->cash_refund ? format_rupiah($item->cash_refund) : '-' }}</td>
                      <td class="whitespace-nowrap p-4 text-right text-sm font-normal text-gray-900">{{ $item->cash_topup ? format_rupiah($item->cash_topup) : '-' }}</td>
                      <td class="text-center space-x-2 whitespace-nowrap p-4">
                        <a href="{{ route('dashboard.order.return.show', ['id' => $item->id]) }}"
                          class="inline-flex items-center rounded-lg bg-blue-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-blue-800 focus:ring-4 focus:ring-blue-300">
                          <x-fas-eye class="mr-2 h-4 w-4" />
                          Detail
                        </a>
                        <a href="{{ route('dashboard.order.return.print', ['id' => $item->id]) }}"
                          target="_blank"
                          class="inline-flex items-center rounded-lg bg-slate-600 px-3 py-2 text-center text-sm font-medium text-white hover:bg-slate-800 focus:ring-4 focus:ring-slate-300">
                          <x-fas-file class="mr-2 h-4 w-4" />
                          Cetak
                        </a>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td class="text-center text-base font-light p-4" colspan="9">Data Kosong</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="sticky bottom-0 right-0 w-full items-center border-t border-gray-200 bg-white p-4 sm:flex sm:justify-between">
        {{ $data->links('vendor.pagination.tailwind') }}
      </div>
    </div>
  </div>
@endsection
