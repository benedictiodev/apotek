@extends('layouts.index')

@section('main')
  <div>
    <div class="mb-1 w-full">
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
                <a href="{{ route('dashboard.product.master') }}"
                  class="ml-1 text-gray-500 hover:text-primary-600 md:ml-2">Produk</a>
              </div>
            </li>
            <li>
              <div class="flex items-center">
                <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
                <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Stok Kadaluarsa</span>
              </div>
            </li>
          </ol>
        </nav>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Stok Kadaluarsa</h1>
        <p class="mt-1 text-sm text-gray-500">Daftar batch produk yang memiliki tanggal kadaluarsa (hanya batch dengan stok tersedia).</p>
      </div>
    </div>

    <div class="p-4 bg-white rounded-lg shadow-lg 2xl:col-span-2 sm:p-6 mb-4">
      <div class="mb-4">
        <form class="flex flex-wrap items-end gap-2" action="{{ route('dashboard.product.expired-stock') }}" method="GET">
          <div class="w-48 sm:w-64">
            <label for="products-search" class="mb-1 block text-xs font-medium text-gray-700">Cari (nama/kode/batch)</label>
            <input type="text" name="search" id="products-search"
              class="block w-full rounded-lg border border-gray-300 p-2.5 text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
              placeholder="Cari produk / batch" value="{{ request('search') }}">
          </div>
          <div class="w-48 sm:w-56">
            <label for="status" class="mb-1 block text-xs font-medium text-gray-700">Status Kadaluarsa</label>
            <select name="status" id="status"
              class="block w-full rounded-lg border border-gray-300 p-2.5 text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm">
              <option value="">Semua Status</option>
              <option value="1_week" {{ $selectedStatus == '1_week' ? 'selected' : '' }}>Expired dalam 1 Minggu</option>
              <option value="2_weeks" {{ $selectedStatus == '2_weeks' ? 'selected' : '' }}>Expired dalam 2 Minggu</option>
              <option value="1_month" {{ $selectedStatus == '1_month' ? 'selected' : '' }}>Expired dalam 1 Bulan</option>
              <option value="2_months" {{ $selectedStatus == '2_months' ? 'selected' : '' }}>Expired dalam 2 Bulan</option>
              <option value="expired" {{ $selectedStatus == 'expired' ? 'selected' : '' }}>Sudah Expired</option>
            </select>
          </div>
          <button type="submit"
            class="rounded-lg bg-primary-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-primary-800 focus:outline-none focus:ring-4 focus:ring-primary-300">
            Filter
          </button>
          @if (request('search') || request('status'))
            <a href="{{ route('dashboard.product.expired-stock') }}"
              class="inline-block rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100">
              Reset
            </a>
          @endif
        </form>
      </div>

      <div class="flex flex-col">
        <div class="overflow-x-auto">
          <div class="inline-block min-w-full align-middle">
            <div class="overflow-hidden shadow rounded-t-lg">
              <table class="min-w-full table-fixed divide-y divide-gray-200">
                <thead class="bg-sky-300">
                  <tr>
                    <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Kode Produk</th>
                    <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Nama Produk</th>
                    <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Kategori</th>
                    <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Batch</th>
                    <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Stok Batch</th>
                    <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Tgl Kadaluarsa</th>
                    <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Status</th>
                    <th scope="col" class="p-4 text-center text-base font-bold uppercase text-white">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                  @forelse ($data as $item)
                    <tr class="hover:bg-gray-100">
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->product_code }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->product_name }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->category_name ?? '-' }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->batch }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->stock }} {{ $item->uom_name ?? '' }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ \Carbon\Carbon::parse($item->expired_date)->format('d-m-Y') }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal">
                        <span class="inline-flex items-center rounded-full px-3 py-0.5 text-xs font-medium {{ $item->expiry_badge }}">
                          {{ $item->expiry_label }}
                        </span>
                        <div class="text-xs text-gray-500 mt-1">
                          @if ($item->days_left < 0)
                            {{ abs($item->days_left) }} hari lalu
                          @elseif ($item->days_left == 0)
                            hari ini
                          @else
                            {{ $item->days_left }} hari lagi
                          @endif
                        </div>
                      </td>
                      <td class="text-center whitespace-nowrap p-4">
                        <a href="{{ route('dashboard.product.master.detail', ['id' => $item->product_id]) }}"
                          class="inline-flex items-center rounded-lg bg-blue-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-blue-800 focus:ring-4 focus:ring-primary-300">
                          <x-fas-info class="mr-2 h-4 w-4" />
                          Detail Produk
                        </a>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td class="text-center text-base font-light p-4" colspan="8">Data Kosong</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="sticky bottom-0 right-0 w-full items-center border-t border-gray-200 bg-white p-4 sm:flex sm:justify-between">
        {{ $data->withQueryString()->links('vendor.pagination.tailwind') }}
      </div>
    </div>
  </div>
@endsection
