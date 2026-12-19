@extends('layouts.index')

@section('main')
  <div class="">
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
              <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Produk</span>
            </div>
          </li>
        </ol>
      </nav>
      <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl mb-4">Perbarui Stok Produk</h1>
      <a href="{{ route('dashboard.product.master.detail', ['id' => $data->id]) }}"
        class="w-fit shadow-lg justify-center rounded-lg bg-slate-400 px-5 py-1.5 text-center text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-300">
        Kembali
      </a>
    </div>

    <div class="p-4 bg-white rounded-lg shadow-lg 2xl:col-span-2 sm:p-6">
      <div class="mb-4 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <div class="grid grid-cols-6 mb-2">
              <label class="block text-sm font-medium text-gray-900 col-span-2">Kode Produk</label>
              <div class="text-gray-500 font-semibold col-span-4">: {{ $data->code }}</div>
            </div>
            <div class="grid grid-cols-6 mb-2">
              <label class="block text-sm font-medium text-gray-900 col-span-2">Nama Produk</label>
              <div class="text-gray-500 font-semibold col-span-4">: {{ $data->name }}</div>
            </div>
          </div>
          <div>
            <div class="grid grid-cols-6 mb-2">
              <label class="block text-sm font-medium text-gray-900 col-span-2">Kategori</label>
              <div class="text-gray-500 font-semibold col-span-4">: {{ $data->Category->name ?? '-' }}</div>
            </div>
            <div class="grid grid-cols-6 mb-2">
              <label class="block text-sm font-medium text-gray-900 col-span-2">Satuan Dasar</label>
              <div class="text-gray-500 font-semibold col-span-4">: {{ $data->BaseUom->name ?? '-' }}</div>
            </div>
          </div>
        </div>

        @if ($errors->any())
          <div class="p-3 rounded-lg bg-red-50 text-red-700 text-sm">
            <ul class="list-disc pl-5">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form action="{{ route('dashboard.product.master.update-stock', ['id' => $data->id]) }}" method="POST">
          @csrf
          @method('PUT')

          <div class="flex flex-col">
            <div class="overflow-x-auto">
              <div class="inline-block min-w-full align-middle">
                <div class="flex items-center justify-between mb-2">
                  <label class="block text-sm font-medium text-gray-900">Data Batch / Stok</label>
                  <button type="button" id="add-stock-row"
                    class="w-fit shadow-lg cursor-pointer justify-center rounded-lg bg-green-500 px-4 py-1.5 text-center text-sm font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-4 focus:ring-green-300">
                    + Tambah Baris
                  </button>
                </div>
                <div class="overflow-hidden shadow rounded-t-lg">
                  <table class="min-w-full table-fixed divide-y divide-gray-200">
                    <thead class="bg-sky-300">
                      <tr>
                        <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">No Batch</th>
                        <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Stok</th>
                        <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Tanggal Kadaluarsa</th>
                        <th scope="col" class="p-4 text-start text-base font-bold uppercase text-white">Aksi</th>
                      </tr>
                    </thead>
                    <tbody id="stock-rows" class="divide-y divide-gray-200 bg-white">
                      @forelse ($stockDetail as $index => $item)
                        <tr class="stock-row">
                          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                            <input type="hidden" name="stock_id[]" value="{{ $item->id }}">
                            <input type="text" name="batch[]" value="{{ old('batch.' . $index, $item->batch) }}"
                              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                              placeholder="No Batch">
                          </td>
                          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                            <input type="number" min="0" step="any" name="stock[]" value="{{ old('stock.' . $index, $item->stock + 0) }}"
                              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                              placeholder="Stok">
                          </td>
                          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                            <input type="date" name="expired_date[]" value="{{ old('expired_date.' . $index, $item->expired_date ? \Illuminate\Support\Carbon::parse($item->expired_date)->format('Y-m-d') : '') }}"
                              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                          </td>
                          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                            <button type="button" class="remove-row rounded-lg bg-red-100 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-200">
                              Hapus
                            </button>
                          </td>
                        </tr>
                      @empty
                        <tr class="stock-row">
                          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                            <input type="hidden" name="stock_id[]" value="">
                            <input type="text" name="batch[]" value=""
                              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                              placeholder="No Batch">
                          </td>
                          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                            <input type="number" min="0" step="any" name="stock[]" value=""
                              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                              placeholder="Stok">
                          </td>
                          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                            <input type="date" name="expired_date[]" value=""
                              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                          </td>
                          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
                            <button type="button" class="cursor-pointer remove-row rounded-lg bg-red-100 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-200">
                              Hapus
                            </button>
                          </td>
                        </tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
                <p class="mt-2 text-xs text-gray-500">
                  Catatan: Anda dapat memperbarui batch/stok/tanggal kadaluarsa yang sudah ada, menambah baris baru, atau menghapus baris dari form (data batch yang sudah ada tidak dihapus dari database, hanya tidak ikut diperbarui).
                </p>
              </div>
            </div>
          </div>

          <div class="mt-6">
            <button type="submit"
              class="w-fit shadow-lg justify-center rounded-lg bg-sky-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-sky-800 focus:outline-none focus:ring-4 focus:ring-sky-300 cursor-pointer">
              Simpan Perubahan Stok
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('script')
  <script>
    (function () {
      const tbody = document.getElementById('stock-rows');
      const addBtn = document.getElementById('add-stock-row');

      function bindRemoveButtons(scope) {
        (scope || document).querySelectorAll('.remove-row').forEach(function (btn) {
          if (btn.dataset.bound === '1') return;
          btn.dataset.bound = '1';
          btn.addEventListener('click', function () {
            const rows = tbody.querySelectorAll('.stock-row');
            const row = btn.closest('tr');
            if (rows.length <= 1) {
              // Clear the last remaining row instead of removing it
              row.querySelectorAll('input').forEach(function (input) {
                if (input.type === 'hidden') input.value = '';
                else input.value = '';
              });
              return;
            }
            row.remove();
          });
        });
      }

      addBtn.addEventListener('click', function () {
        const tr = document.createElement('tr');
        tr.className = 'stock-row';
        tr.innerHTML = `
          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
            <input type="hidden" name="stock_id[]" value="">
            <input type="text" name="batch[]" value=""
              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
              placeholder="No Batch">
          </td>
          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
            <input type="number" min="0" step="any" name="stock[]" value=""
              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
              placeholder="Stok">
          </td>
          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
            <input type="date" name="expired_date[]" value=""
              class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
          </td>
          <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-500">
            <button type="button" class="remove-row rounded-lg bg-red-100 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-200">
              Hapus
            </button>
          </td>
        `;
        tbody.appendChild(tr);
        bindRemoveButtons(tr);
      });

      bindRemoveButtons(document);
    })();
  </script>
@endpush
