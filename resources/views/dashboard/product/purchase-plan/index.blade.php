@extends('layouts.index')

@section('main')
<div>
  <div class="mb-1 w-full">
    <div class="mb-4">
      <nav class="mb-5 flex" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 text-sm font-medium md:space-x-2">
          <li class="inline-flex items-center">
            <a href="#" class="inline-flex items-center text-gray-700 hover:text-primary-600">Beranda</a>
          </li>
          <li>
            <div class="flex items-center">
              <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
              <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Rencana Pembelian Produk</span>
            </div>
          </li>
        </ol>
      </nav>
      <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Rencana Pembelian Produk</h1>
      <p class="mt-1 text-sm text-gray-500">Buat rencana, kumpulkan produk yang akan dibeli, lalu tentukan supplier sebelum dicetak.</p>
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
  @if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
      <ul class="list-disc pl-5">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="p-4 bg-white rounded-lg shadow-lg sm:p-6 mb-4">
    <div class="block items-center justify-between sm:flex md:divide-x md:divide-gray-100 mb-4">
      <div class="mb-4 flex items-center sm:mb-0">
        <form class="sm:pr-3" action="{{ route('dashboard.product.purchase-plan') }}" method="GET">
          <label for="plans-search" class="sr-only">Search</label>
          <div class="relative mt-1 w-48 sm:w-64 xl:w-96">
            <input type="text" name="search" id="plans-search"
              class="block w-full rounded-lg border border-gray-300 p-2.5 text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
              placeholder="Cari judul rencana" value="{{ request('search') }}">
          </div>
        </form>
      </div>
      <button data-modal-target="modal-create-plan" data-modal-toggle="modal-create-plan" type="button"
        class="rounded-lg shadow-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-primary-300">
        Buat Rencana Baru
      </button>
    </div>

    <div class="flex flex-col">
      <div class="overflow-x-auto">
        <div class="inline-block min-w-full align-middle">
          <div class="overflow-hidden shadow rounded-t-lg">
            <table class="min-w-full table-fixed divide-y divide-gray-200">
              <thead class="bg-sky-300">
                <tr>
                  <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Judul</th>
                  <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Tanggal Rencana</th>
                  <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Jumlah Item</th>
                  <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Status</th>
                  <th scope="col" class="p-4 text-center text-base font-bold uppercase text-white">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 bg-white">
                @forelse ($data as $item)
                  @php
                    $statusLabel = $item->status === 'DONE' ? 'Selesai' : ($item->status === 'SUPPLIER_SELECTION' ? 'Pilih Supplier' : 'Draf');
                    $statusClass = $item->status === 'DONE' ? 'text-green-800 bg-green-100' : ($item->status === 'SUPPLIER_SELECTION' ? 'text-blue-800 bg-blue-100' : 'text-yellow-800 bg-yellow-100');
                  @endphp
                  <tr class="hover:bg-gray-100">
                    <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->title }}</td>
                    <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ optional($item->plan_date)->format('Y-m-d') }}</td>
                    <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->items_count }}</td>
                    <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                      <span class="inline-flex items-center rounded-full px-4 py-0.5 text-xs font-medium {{ $statusClass }}">
                        {{ $statusLabel }}
                      </span>
                    </td>
                    <td class="text-center space-x-2 whitespace-nowrap p-4">
                      <a href="{{ route('dashboard.product.purchase-plan.show', $item->id) }}"
                        class="inline-flex items-center rounded-lg bg-blue-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-blue-800 focus:ring-4 focus:ring-primary-300">
                        <x-fas-info class="mr-2 h-4 w-4" />
                        Detail
                      </a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td class="text-center text-base font-light p-4" colspan="5">Belum ada rencana pembelian.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="sticky bottom-0 right-0 w-full items-center border-t border-gray-200 bg-white p-4 sm:flex sm:justify-between">
      {{ $data->withQueryString()->links() }}
    </div>
  </div>
</div>

<div id="modal-create-plan" tabindex="-1" aria-hidden="true"
  class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
  <div class="relative p-4 w-full max-w-2xl max-h-full">
    <div class="relative bg-white rounded-lg shadow">
      <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t">
        <h3 class="text-xl font-semibold text-gray-900">Buat Rencana Pembelian</h3>
        <button type="button" class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center" data-modal-hide="modal-create-plan">
          <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
          </svg>
          <span class="sr-only">Tutup</span>
        </button>
      </div>
      <div class="p-4 md:p-5 space-y-4">
        <form action="{{ route('dashboard.product.purchase-plan.store') }}" id="form-create-plan" method="POST">
          @csrf
          <div class="mb-3">
            <label for="title" class="mb-2 block text-sm font-medium text-gray-900">Judul Rencana</label>
            <input type="text" name="title" id="title" required
              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
              placeholder="Contoh: Rencana Belanja Mingguan">
          </div>
          <div class="mb-3">
            <label for="plan_date" class="mb-2 block text-sm font-medium text-gray-900">Tanggal Rencana Pembelian</label>
            <input type="date" name="plan_date" id="plan_date" required value="{{ date('Y-m-d') }}"
              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
          </div>
        </form>
      </div>
      <div class="flex items-center p-4 md:p-5 border-t border-gray-200 rounded-b">
        <button form="form-create-plan" type="submit" class="text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">
          Simpan & Lanjut Isi Produk
        </button>
        <button data-modal-hide="modal-create-plan" type="button" class="py-2.5 px-5 ms-3 text-sm font-medium text-gray-900 focus:outline-none bg-white rounded-lg border border-gray-200 hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:ring-gray-100">Batal</button>
      </div>
    </div>
  </div>
</div>
@endsection
