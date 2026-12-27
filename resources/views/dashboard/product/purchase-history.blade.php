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
                <a href="{{ route('dashboard.product.master.detail', $product->id) }}" class="ml-1 text-gray-700 hover:text-primary-600 md:ml-2">
                  Produk
                </a>
              </div>
            </li>
            <li>
              <div class="flex items-center">
                <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
                <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Riwayat Pembelian</span>
              </div>
            </li>
          </ol>
        </nav>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Riwayat Pembelian Produk</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $product->code }} - {{ $product->name }}</p>
      </div>
    </div>

    <div class="p-4 bg-white rounded-lg shadow-lg 2xl:col-span-2 sm:p-6 mb-4">
      <div class="mb-4 flex items-center justify-between">
        <a href="{{ route('dashboard.product.master.detail', $product->id) }}"
          class="w-fit shadow-lg justify-center rounded-lg bg-slate-400 px-5 py-2 text-center text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-300">
          Kembali
        </a>
        <div class="text-sm text-gray-500">Hanya menampilkan pembelian dengan status selesai.</div>
      </div>

      <div class="flex flex-col">
        <div class="overflow-x-auto">
          <div class="inline-block min-w-full align-middle">
            <div class="overflow-hidden shadow rounded-t-lg">
              <table class="min-w-full table-fixed divide-y divide-gray-200">
                <thead class="bg-sky-300">
                  <tr>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Tanggal</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">No Invoice</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Supplier</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Batch</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Qty</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Satuan</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Harga</th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Total</th>
                    <th scope="col" class="p-4 text-center text-base font-bold uppercase text-white">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                  @forelse ($details as $item)
                    <tr class="hover:bg-gray-100">
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ optional($item->Purchase)->date ?? '-' }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ optional($item->Purchase)->no_invoice ?? '-' }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ optional(optional($item->Purchase)->Supplier)->name ?? '-' }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ optional($item->Stock)->batch ?? '-' }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->quantity }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->uom }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ format_rupiah($item->price) }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ format_rupiah($item->amount) }}</td>
                      <td class="text-center whitespace-nowrap p-4">
                        @if ($item->Purchase)
                          <a href="{{ route('dashboard.product.purchase.show', ['id' => $item->Purchase->id]) }}"
                            class="inline-flex items-center rounded-lg bg-primary-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-primary-800 focus:ring-4 focus:ring-primary-300">
                            <x-fas-eye class="mr-2 h-4 w-4" />
                            Detail Pembelian
                          </a>
                        @endif
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="9" class="text-center text-base font-light p-4">Belum ada riwayat pembelian selesai untuk produk ini.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
