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
                <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">{{ $listTitle }}</span>
              </div>
            </li>
          </ol>
        </nav>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">{{ $listTitle }}</h1>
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

    <div class="p-4 bg-white rounded-lg shadow-lg 2xl:col-span-2 sm:p-6 mb-4">
      <div class="block items-center justify-between sm:flex md:divide-x md:divide-gray-100 mb-4">
        <div class="mb-4 flex items-center sm:mb-0">
          <form class="sm:pr-3 flex items-end gap-2" action="{{ $listRoute }}" method="GET" id="form-search">
            <div class="relative mt-1 w-48 sm:w-56">
              <label for="order-search" class="mb-1 block text-xs font-medium text-gray-700">Tanggal</label>
              <input type="date" name="periode" id="order-search"
                class="block w-full rounded-lg border border-gray-300 p-2.5 text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                value="{{ request('periode', $isSupplier ? '' : \Carbon\Carbon::now()->format('Y-m-d')) }}"
                onchange="change_search()">
            </div>
            <div class="relative mt-1 w-48 sm:w-64">
              <label for="order-id-search" class="mb-1 block text-xs font-medium text-gray-700">Cari Order ID</label>
              <input type="text" name="q" id="order-id-search"
                class="block w-full rounded-lg border border-gray-300 p-2.5 text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                placeholder="Cari Order ID..."
                value="{{ request('q') }}">
            </div>
            <div class="mt-1">
              <button type="submit"
                class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
                Cari
              </button>
            </div>
            @if (request('periode') || request('q'))
              <div class="mt-1">
                <a href="{{ $listRoute }}"
                  class="inline-block rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100">
                  Reset
                </a>
              </div>
            @endif
          </form>
        </div>
        {{-- @can('master data-produk-tambah') --}}
          <a id="createProductButton"
            class="rounded-lg shadow-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-primary-300"
            href="{{ route('dashboard.order.create') }}">
            Tambahkan Order Baru
          </a>
        {{-- @endcan --}}
      </div>
      <div class="flex flex-col">
        <div class="overflow-x-auto">
          <div class="inline-block min-w-full align-middle">
            <div class="overflow-hidden shadow rounded-t-lg">
              <table class="min-w-max w-full table-auto divide-y divide-gray-200">
                <thead class="bg-sky-300">
                  <tr>
                    <th scope="col" class="p-4">
                      <div class="flex items-center">
                        <input id="checkbox-all" aria-describedby="checkbox-1" type="checkbox"
                          class="focus:ring-3 h-4 w-4 rounded border-gray-300 bg-gray-50 focus:ring-primary-300">
                        <label for="checkbox-all" class="sr-only">checkbox</label>
                      </div>
                    </th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">
                      Order ID
                    </th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">
                      Waktu
                    </th>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">
                      Kasir
                    </th>
                    @if ($isSupplier)
                      <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">
                        Pelanggan
                      </th>
                      <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">
                        Jatuh Tempo
                      </th>
                    @endif
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">
                      Metode Pembayaran
                    </th>
                    <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">
                      Total
                    </th>
                    @if ($isSupplier && $isCreditList)
                      <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">
                        Sisa Tagihan
                      </th>
                    @endif
                    <th scope="col" class="p-4 text-center text-base font-bold uppercase text-white">
                      Aksi
                    </th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                  @forelse ($data as $item)
                    <tr class="hover:bg-gray-100">
                      <td class="w-4 p-4">
                        <div class="flex items-center">
                          <input id="checkbox-" aria-describedby="checkbox-1" type="checkbox"
                            class="focus:ring-3 h-4 w-4 rounded border-gray-300 bg-gray-50 focus:ring-primary-300">
                          <label for="checkbox-" class="sr-only">checkbox</label>
                        </div>
                      </td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                        <p class="text-sm font-normal text-gray-900">{{ $item->id_order }}
                        </p>
                      </td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                        <p class="text-sm font-normal text-gray-900">{{ $item->date_time }}
                        </p>
                      </td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                        <p class="text-sm font-normal text-gray-900">{{ $item->User->name }}
                        </p>
                      </td>
                      @if ($isSupplier)
                        <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                          <p class="text-sm font-normal text-gray-900">{{ $item->Customer?->name ?? '-' }}
                          </p>
                        </td>
                        <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                          <p class="text-sm font-normal text-gray-900">{{ $item->due_date ? \Carbon\Carbon::parse($item->due_date)->format('d-m-Y') : '-' }}
                          </p>
                        </td>
                      @endif
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                        <p class="text-sm font-normal text-gray-900">{{ $item->payment_method === '-' ? '-' : $item->payment_method }}
                        </p>
                        @if ($isSupplier)
                          <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ ($item->payment_type ?? 'cash') === 'credit' ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800' }}">
                            {{ ($item->payment_type ?? 'cash') === 'credit' ? 'Kredit' : 'Tunai' }}
                          </span>
                          @if ($isCreditList && $item->payment > 0)
                            <p class="mt-1 text-xs text-gray-500">DP: {{ format_rupiah($item->payment) }}</p>
                          @endif
                        @endif
                      </td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                        <p class="text-sm font-normal text-gray-900">{{ format_rupiah($item->total_payment) }}
                        </p>
                      </td>
                      @if ($isSupplier && $isCreditList)
                        <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                          <p class="text-sm font-medium text-amber-800">{{ format_rupiah(max(0, $item->total_payment - $item->payment)) }}
                          </p>
                        </td>
                      @endif
                      <td class="text-center space-x-2 whitespace-nowrap p-4">
                        {{-- @can('master data-produk-perbarui') --}}
                          <a href="{{ route('dashboard.order.detail', ['id' => $item->id]) }}"
                            id="updateProductButton" data-drawer-target="drawer-update-product-default"
                            data-drawer-show="drawer-update-product-default" aria-controls="drawer-update-product-default"
                            data-drawer-placement="right"
                            class="inline-flex items-center rounded-lg bg-blue-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-blue-800 focus:ring-4 focus:ring-primary-300">
                            <x-fas-eye class="mr-2 h-4 w-4" />
                            Detail
                          </a>
                          @if ($isSupplier && $isCreditList)
                            <a href="{{ route('dashboard.order.settle', ['id' => $item->id]) }}"
                                class="inline-flex items-center rounded-lg bg-green-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-green-800 focus:ring-4 focus:ring-green-300">
                                <x-fas-money-bill class="mr-2 h-4 w-4" />
                                Lunasi
                            </a>
                          @endif
                          @if (! $isSupplier && ($item->orders_sum_quantity ?? 0) > ($item->returned_qty ?? 0))
                            <a href="{{ route('dashboard.order.return.form', ['id' => $item->id]) }}"
                                class="inline-flex items-center rounded-lg bg-amber-600 px-3 py-2 text-center text-sm font-medium text-white hover:bg-amber-700 focus:ring-4 focus:ring-amber-300">
                                <x-fas-repeat class="mr-2 h-4 w-4" />
                                Retur
                            </a>
                          @endif
                        {{-- @endcan --}}
                        {{-- @can('master data-produk-hapus') --}}
                          {{-- <button type="button" id="deleteProductButton"
                            data-drawer-target="drawer-delete-product-default"
                            data-drawer-show="drawer-delete-product-default" aria-controls="drawer-delete-product-default"
                            data-drawer-placement="right"
                            class="inline-flex items-center rounded-lg bg-red-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-red-800 focus:ring-4 focus:ring-red-300"
                            data-id="{{ $item->id }}">
                            <x-fas-trash-alt class="mr-2 h-4 w-4" />
                            Hapus
                          </button> --}}
                        {{-- @endcan --}}
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td class="text-center text-base font-light p-4" colspan="{{ $isSupplier ? ($isCreditList ? 10 : 9) : 8 }}">Data Kosong</td>
                    </tr>
                  @endforelse
                </tbody>
                @if ($isOwner)
                  <tfoot class="bg-sky-300">
                    <tr>
                      <th scope="col" colspan="{{ $isSupplier ? ($isCreditList ? 8 : 7) : 5 }}"
                        class="p-4 text-left text-base font-bold uppercase text-white">
                        Jumlah Total
                      </th>
                      <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">
                        {{ format_rupiah($total) }}
                      </th>
                      <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">
                      </th>
                    </tr>
                  </tfoot>
                @endif
              </table>
            </div>
          </div>
        </div>
      </div>

      <div
        class="sticky bottom-0 right-0 w-full items-center border-t border-gray-200 bg-white p-4 sm:flex sm:justify-between">
        {{ $data->withQueryString()->links('vendor.pagination.tailwind') }}
      </div>
    </div>

    <!-- Delete Product Drawer -->
    <div id="drawer-delete-product-default"
      class="fixed right-0 top-0 z-40 h-screen w-full max-w-xs translate-x-full overflow-y-auto bg-white p-4 transition-transform"
      tabindex="-1" aria-labelledby="drawer-label" aria-hidden="true">
      <h5 id="drawer-label" class="inline-flex items-center text-sm font-semibold uppercase text-gray-500">Hapus Data
      </h5>
      <button type="button" data-drawer-dismiss="drawer-delete-product-default"
        aria-controls="drawer-delete-product-default"
        class="absolute right-2.5 top-2.5 inline-flex items-center rounded-lg bg-transparent p-1.5 text-sm text-gray-400 hover:bg-gray-200 hover:text-gray-900">
        <x-fas-info-circle aria-hidden="true" class="h-5 w-5" />
        <span class="sr-only">Tutup</span>
      </button>
      <form id="form-delete">
        @csrf
        @method('DELETE')
        <input type="text" id="delete-id" value="" hidden>
        <x-fas-circle-exclamation class="mb-4 mt-8 h-10 w-10 text-red-600" />
        <h3 class="mb-6 text-lg text-gray-500">Apakah anda yakin akan menghapus data ini?</h3>
        <button type="button" data-type="button-delete"
          class="mr-2 inline-flex items-center rounded-lg bg-red-600 px-3 py-2.5 text-center text-sm font-medium text-white hover:bg-red-800 focus:ring-4 focus:ring-red-300">
          Ya, Saya Yakin
        </button>
        <button type="button"
          class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-medium text-gray-900 hover:bg-gray-100 focus:ring-4 focus:ring-primary-300"
          data-drawer-hide="drawer-delete-product-default">
          Tidak, Batalkan
        </button>
      </form>
    </div>
  </div>
@endsection

@push('script')
  <script type="text/javascript">
    window.onload = () => {
      document.addEventListener('click', async (event) => {
        // DELETE DATA
        if (event.target.getAttribute('data-drawer-target') == "drawer-delete-product-default") {
          const id = event.target.getAttribute("data-id");
          document.querySelector("#delete-id").value = id;
        }
        if (event.target.getAttribute('data-type') == "button-delete") {
          const id = document.querySelector("#delete-id").value;
          document.querySelector("#form-delete").method = "POST";
          document.querySelector("#form-delete").action =
            `/dashboard/product/${id}`;
          document.querySelector("#form-delete").submit();
        }
      })
    }

    function change_search() {
      let value = document.querySelector("#order-search").value;
      document.querySelector("#form-search").action = '{{ $listRoute }}';
      document.querySelector("#form-search").submit();
    }
  </script>
@endpush
