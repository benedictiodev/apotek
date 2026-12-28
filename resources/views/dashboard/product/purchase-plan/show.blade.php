@extends('layouts.index')

@push('style')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
  .select2-container { width: 100% !important; display: block; }
  .select2-container .select2-selection--single {
    height: 42px;
    border: 1px solid #d1d5db;
    border-radius: 0.5rem;
    background-color: #fff;
    box-sizing: border-box;
  }
  .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 40px;
    padding-left: 0.75rem;
    padding-right: 2rem;
    font-size: 0.875rem;
    color: #111827;
  }
  .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 40px;
    right: 8px;
  }
  .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #6b7280; }
  .select2-container--default.select2-container--focus .select2-selection--single,
  .select2-container--default.select2-container--open .select2-selection--single {
    border-color: #2563eb;
    outline: none;
    box-shadow: 0 0 0 1px #2563eb;
  }
  .select2-dropdown { border-color: #d1d5db; border-radius: 0.5rem; overflow: hidden; }
  .select2-container--default .select2-search--dropdown .select2-search__field {
    border: 1px solid #d1d5db; border-radius: 0.5rem; padding: 0.5rem 0.75rem; font-size: 0.875rem; outline: none;
  }
  .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable { background-color: #2563eb; }
</style>
@endpush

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
            <a href="{{ route('dashboard.product.purchase-plan') }}" class="ml-1 text-gray-700 hover:text-primary-600 md:ml-2">Rencana Pembelian</a>
          </div>
        </li>
        <li>
          <div class="flex items-center">
            <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
            <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Detail</span>
          </div>
        </li>
      </ol>
    </nav>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Detail Rencana Pembelian</h1>
        <p class="mt-1 text-sm text-gray-500">
          @if($plan->status === 'DRAFT')
            Tahap 1: Tambahkan produk dan stok yang masih tersedia, lalu submit untuk memilih supplier.
          @elseif($plan->status === 'SUPPLIER_SELECTION')
            Tahap 2: Pilih supplier, isi jumlah yang akan dibeli dan satuan untuk setiap produk, lalu selesaikan.
          @else
            Rencana selesai. Anda dapat mencetak data ini.
          @endif
        </p>
      </div>
      <div class="flex gap-2">
        <a href="{{ route('dashboard.product.purchase-plan') }}" class="rounded-lg bg-slate-400 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-700">Kembali</a>
        @if($plan->status === 'DONE')
          <a href="{{ route('dashboard.product.purchase-plan.print', $plan->id) }}" target="_blank" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-800">Cetak Semua</a>
        @endif
      </div>
    </div>
  </div>

  @php
    $statusLabel = $plan->status === 'DONE' ? 'Selesai' : ($plan->status === 'SUPPLIER_SELECTION' ? 'Pilih Supplier' : 'Draf');
    $statusClass = $plan->status === 'DONE' ? 'text-green-800 bg-green-100' : ($plan->status === 'SUPPLIER_SELECTION' ? 'text-blue-800 bg-blue-100' : 'text-yellow-800 bg-yellow-100');
  @endphp

  <div class="p-4 bg-white rounded-lg shadow-lg sm:p-6 mb-4">
    <div class="overflow-hidden shadow rounded-lg mb-6">
      <table class="table-fixed divide-y divide-gray-200 w-full">
        <thead class="divide-y divide-gray-200">
          <tr class="bg-sky-300">
            <td colspan="4" class="p-4 text-center text-lg font-bold uppercase text-white">Rencana Pembelian</td>
          </tr>
          <tr>
            <th class="p-4 text-left text-base font-bold uppercase text-gray-500 w-1/4">Judul</th>
            <td class="p-4 text-sm font-normal text-gray-900">{{ $plan->title }}</td>
            <th class="p-4 text-left text-base font-bold uppercase text-gray-500 w-1/4">Tanggal Rencana</th>
            <td class="p-4 text-sm font-normal text-gray-900">{{ optional($plan->plan_date)->format('Y-m-d') }}</td>
          </tr>
          <tr>
            <th class="p-4 text-left text-base font-bold uppercase text-gray-500">Status</th>
            <td class="p-4 text-sm font-normal text-gray-900">
              <span class="inline-flex items-center rounded-full px-4 py-0.5 text-xs font-medium {{ $statusClass }}">{{ $statusLabel }}</span>
            </td>
            <th class="p-4 text-left text-base font-bold uppercase text-gray-500">Total Item</th>
            <td class="p-4 text-sm font-normal text-gray-900">{{ $items->count() }}</td>
          </tr>
        </thead>
      </table>
    </div>

    @if($plan->status === 'DRAFT')
      <div class="mb-6 border border-gray-200 rounded-lg p-4 bg-gray-50">
        <h2 class="text-base font-semibold text-gray-900 mb-4">Tambah Produk ke Rencana</h2>
        <form action="{{ route('dashboard.product.purchase-plan.items.store', $plan->id) }}" method="POST" id="form-add-item">
          @csrf
          <input type="hidden" name="product_id" id="product_id">
          <input type="hidden" name="product_code" id="product_code">

          <div class="mb-4">
            <label class="mb-2 block text-sm font-medium text-gray-900">Cari Produk (master)</label>
            <div class="flex gap-2">
              <input type="text" id="product_search"
                class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                placeholder="Ketik kode/nama produk lalu klik Cari" autocomplete="off">
              <button type="button" onclick="searchProduct()"
                class="inline-flex items-center rounded-lg bg-slate-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-700 whitespace-nowrap">
                Cari
              </button>
            </div>
            <p class="mt-1 text-xs text-gray-500">Pilih dari hasil pencarian, atau isi nama produk manual untuk produk baru.</p>
            <div id="search-result" class="mt-3 hidden">
              <div class="text-sm font-medium text-gray-700 mb-2">Hasil pencarian (klik untuk memilih):</div>
              <div id="search-result-list" class="divide-y divide-gray-200 border rounded-lg bg-white max-h-56 overflow-y-auto"></div>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 md:grid-cols-12 md:items-end">
            <div class="md:col-span-3">
              <label for="product_name" class="mb-2 block text-sm font-medium text-gray-900">Nama Produk</label>
              <input type="text" name="product_name" id="product_name" required
                class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                placeholder="Nama produk">
            </div>
            <div class="md:col-span-2">
              <label for="stock_available" class="mb-2 block text-sm font-medium text-gray-900">Stok Tersedia</label>
              <input type="number" step="0.01" min="0" name="stock_available" id="stock_available" required
                class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                placeholder="0">
            </div>
            <div class="md:col-span-2">
              <label for="uom" class="mb-2 block text-sm font-medium text-gray-900">Satuan</label>
              <select name="uom" id="uom"
                class="block w-full rounded-lg border border-gray-300 bg-white p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                <option value="">Pilih Satuan</option>
                @foreach($uoms as $uom)
                  <option value="{{ $uom->name }}">{{ $uom->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="md:col-span-3">
              <label for="notes" class="mb-2 block text-sm font-medium text-gray-900">Catatan</label>
              <input type="text" name="notes" id="notes"
                class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                placeholder="Catatan (opsional)">
            </div>
            <div class="md:col-span-2">
              <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800">Tambah</button>
            </div>
          </div>
        </form>
      </div>
    @endif

    <div class="overflow-hidden shadow rounded-lg">
      <div class="overflow-x-auto">
        <table class="min-w-full table-fixed divide-y divide-gray-200">
          <thead class="bg-sky-300">
            <tr>
              <th class="p-4 text-left text-base font-bold uppercase text-white w-12">No</th>
              <th class="p-4 text-left text-base font-bold uppercase text-white">Produk</th>
              <th class="p-4 text-left text-base font-bold uppercase text-white">Kode</th>
              <th class="p-4 text-left text-base font-bold uppercase text-white">Stok Tersedia</th>
              @if($plan->status === 'DRAFT')
                <th class="p-4 text-left text-base font-bold uppercase text-white">Satuan</th>
                <th class="p-4 text-left text-base font-bold uppercase text-white">Catatan</th>
              @else
                <th class="p-4 text-left text-base font-bold uppercase text-white">Jumlah Beli</th>
                <th class="p-4 text-left text-base font-bold uppercase text-white">Satuan</th>
                <th class="p-4 text-left text-base font-bold uppercase text-white" style="min-width:300px;">Supplier</th>
                <th class="p-4 text-left text-base font-bold uppercase text-white">Catatan</th>
              @endif
              <th class="p-4 text-center text-base font-bold uppercase text-white">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200 bg-white">
            @forelse ($items as $index => $item)
              @php
                $stockAvailable = $item->stock_available ?? $item->quantity;
                $purchaseQty = $item->purchase_quantity ?? ($plan->status === 'DONE' ? $item->quantity : null);
              @endphp
              <tr class="hover:bg-gray-50 align-top">
                <td class="p-4 text-sm text-gray-900">{{ $index + 1 }}</td>
                <td class="p-4 text-sm text-gray-900">
                  <div class="font-medium">{{ $item->product_name }}</div>
                  @if(!$item->product_id)
                    <span class="text-xs text-amber-700 bg-amber-100 px-2 py-0.5 rounded">Produk manual/baru</span>
                  @endif
                </td>
                <td class="p-4 text-sm text-gray-900">{{ $item->product_code ?? '-' }}</td>
                <td class="p-4 text-sm text-gray-900">{{ rtrim(rtrim(number_format((float)($stockAvailable ?? 0), 2, '.', ''), '0'), '.') }}</td>

                @if($plan->status === 'DRAFT')
                  <td class="p-4 text-sm text-gray-900">{{ $item->uom ?? '-' }}</td>
                  <td class="p-4 text-sm text-gray-900">{{ $item->notes ?? '-' }}</td>
                @else
                  <td class="p-4 text-sm text-gray-900">
                    @if($plan->status === 'SUPPLIER_SELECTION')
                      <input type="number" step="0.01" min="0.01" name="items[{{ $item->id }}][purchase_quantity]" form="form-finalize"
                        value="{{ old("items.$item->id.purchase_quantity", $purchaseQty) }}"
                        class="block w-full min-w-[100px] rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                        placeholder="0" required>
                    @else
                      {{ $purchaseQty !== null ? rtrim(rtrim(number_format((float)$purchaseQty, 2, '.', ''), '0'), '.') : '-' }}
                    @endif
                  </td>
                  <td class="p-4 text-sm text-gray-900">
                    @if($plan->status === 'SUPPLIER_SELECTION')
                      <select name="items[{{ $item->id }}][uom]" form="form-finalize"
                        class="block w-full min-w-[110px] rounded-lg border border-gray-300 bg-white p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                        <option value="">Pilih Satuan</option>
                        @foreach($uoms as $uom)
                          <option value="{{ $uom->name }}" {{ ($item->uom == $uom->name) ? 'selected' : '' }}>{{ $uom->name }}</option>
                        @endforeach
                        @if($item->uom && !$uoms->pluck('name')->contains($item->uom))
                          <option value="{{ $item->uom }}" selected>{{ $item->uom }}</option>
                        @endif
                      </select>
                    @else
                      {{ $item->uom ?? '-' }}
                    @endif
                  </td>
                  <td class="p-4 text-sm text-gray-900">
                    @if($plan->status === 'SUPPLIER_SELECTION')
                      <div class="flex flex-col gap-2">
                        <select name="items[{{ $item->id }}][supplier_id]" form="form-finalize"
                          class="select2-supplier block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                          <option value="">-- Pilih Supplier --</option>
                          @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ $item->supplier_id == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                          @endforeach
                        </select>
                        <input type="text" name="items[{{ $item->id }}][supplier_name]" form="form-finalize" value="{{ $item->supplier_id ? '' : ($item->supplier_name ?? '') }}"
                          class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                          placeholder="Atau ketik supplier baru">
                        <p class="text-xs text-gray-500">Pilih dari master (bisa dicari) atau isi nama baru jika belum terdaftar.</p>
                      </div>
                    @else
                      <span class="font-medium">{{ $item->supplier_name ?? '-' }}</span>
                    @endif
                  </td>
                  <td class="p-4 text-sm text-gray-900">{{ $item->notes ?? '-' }}</td>
                @endif

                <td class="p-4 text-center text-sm">
                  <div class="flex flex-col gap-2 items-center">
                    @if($item->product_id)
                      <button type="button" onclick="showHistory({{ $item->product_id }}, @js($item->product_name))"
                        class="inline-flex items-center rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-amber-600">
                        Riwayat Pembelian
                      </button>
                    @endif
                    @if($plan->status === 'DRAFT')
                      <form id="form-delete-item-{{ $item->id }}" action="{{ route('dashboard.product.purchase-plan.items.delete', ['id' => $plan->id, 'itemId' => $item->id]) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="button"
                          onclick="openConfirmDrawer('form-delete-item-{{ $item->id }}', 'Hapus Item', 'Apakah anda yakin akan menghapus item ini dari rencana?', 'danger')"
                          class="inline-flex items-center rounded-lg bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700">
                          Hapus
                        </button>
                      </form>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="{{ $plan->status === 'DRAFT' ? 7 : 9 }}" class="p-4 text-center text-sm text-gray-500">Belum ada produk dalam rencana.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
      <div class="text-sm text-gray-500">
        @if($plan->status === 'DRAFT')
          Pastikan semua produk dan stok tersedia sudah diisi sebelum submit.
        @elseif($plan->status === 'SUPPLIER_SELECTION')
          Pilih supplier, isi jumlah beli, dan satuan untuk setiap produk sebelum menyelesaikan rencana.
        @else
          Rencana ini sudah selesai.
        @endif
      </div>
      <div class="flex gap-2">
        @if($plan->status === 'DRAFT')
          <form id="form-submit-plan" action="{{ route('dashboard.product.purchase-plan.submit', $plan->id) }}" method="POST">
            @csrf
            <button type="button"
              onclick="openConfirmDrawer('form-submit-plan', 'Submit Rencana', 'Submit daftar produk dan lanjut ke tahap pilih supplier?', 'primary')"
              class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800">
              Submit & Pilih Supplier
            </button>
          </form>
        @elseif($plan->status === 'SUPPLIER_SELECTION')
          <form action="{{ route('dashboard.product.purchase-plan.finalize', $plan->id) }}" method="POST" id="form-finalize">
            @csrf
            <button type="button" onclick="handleFinalizeClick()"
              class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-800">
              Simpan & Selesaikan
            </button>
          </form>
        @endif
      </div>
    </div>
  </div>

  @if($plan->status === 'DONE')
    <div class="p-4 bg-white rounded-lg shadow-lg sm:p-6 mb-4">
      <h2 class="text-base font-semibold text-gray-900 mb-3">Cetak Per Supplier</h2>
      <p class="text-sm text-gray-500 mb-4">Cetak daftar belanja yang sudah difilter per supplier.</p>
      <div class="flex flex-wrap gap-2">
        @php $supplierGroups = $items->filter(fn($i) => $i->supplier_id)->groupBy('supplier_id'); @endphp
        @forelse($supplierGroups as $supplierId => $group)
          <a href="{{ route('dashboard.product.purchase-plan.print', ['id' => $plan->id, 'supplier_id' => $supplierId]) }}" target="_blank"
            class="inline-flex items-center rounded-lg bg-slate-700 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
            Cetak: {{ $group->first()->supplier_name ?? 'Supplier' }}
          </a>
        @empty
          <span class="text-sm text-gray-500">Tidak ada supplier terdaftar.</span>
        @endforelse
      </div>
    </div>
  @endif
</div>

<!-- History Modal -->
<div id="modal-history" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
  <div class="w-full max-w-4xl rounded-xl bg-white shadow-2xl">
    <div class="flex items-center justify-between border-b p-5">
      <div>
        <h2 class="text-xl font-bold text-gray-900">Riwayat Pembelian Terakhir</h2>
        <p id="history-product-name" class="mt-1 text-sm text-gray-500"></p>
      </div>
      <button type="button" onclick="closeHistory()" class="rounded-lg px-3 py-2 text-gray-500 hover:bg-gray-100">✕</button>
    </div>
    <div class="p-4 max-h-[450px] overflow-y-auto">
      <div id="history-loading" class="text-sm text-gray-500">Memuat...</div>
      <div id="history-empty" class="hidden text-sm text-gray-500">Belum ada riwayat pembelian selesai untuk produk ini.</div>
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 hidden" id="history-table">
          <thead class="bg-gray-50">
            <tr>
              <th class="p-3 text-left text-xs font-bold uppercase text-gray-500">Tanggal</th>
              <th class="p-3 text-left text-xs font-bold uppercase text-gray-500">No Invoice</th>
              <th class="p-3 text-left text-xs font-bold uppercase text-gray-500">Supplier</th>
              <th class="p-3 text-left text-xs font-bold uppercase text-gray-500">Qty</th>
              <th class="p-3 text-left text-xs font-bold uppercase text-gray-500">Satuan</th>
              <th class="p-3 text-left text-xs font-bold uppercase text-gray-500">Harga</th>
              <th class="p-3 text-left text-xs font-bold uppercase text-gray-500">Total</th>
            </tr>
          </thead>
          <tbody id="history-body" class="divide-y divide-gray-200 bg-white"></tbody>
        </table>
      </div>
    </div>
    <div class="border-t p-4 text-right">
      <button type="button" onclick="closeHistory()" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-100">Tutup</button>
    </div>
  </div>
</div>

{{-- Confirm Drawer --}}
<div id="drawer-confirm-plan"
  class="fixed right-0 top-0 z-40 h-screen w-full max-w-xs translate-x-full overflow-y-auto bg-white p-4 transition-transform border-l border-gray-200 shadow-xl"
  tabindex="-1" aria-labelledby="drawer-confirm-plan-label" aria-hidden="true">
  <h5 id="drawer-confirm-plan-label" class="inline-flex items-center text-sm font-semibold uppercase text-gray-500">Konfirmasi</h5>
  <button type="button" onclick="closeConfirmDrawer()" aria-controls="drawer-confirm-plan"
    class="absolute right-2.5 top-2.5 inline-flex items-center rounded-lg bg-transparent p-1.5 text-sm text-gray-400 hover:bg-gray-200 hover:text-gray-900">
    <x-fas-info-circle aria-hidden="true" class="h-5 w-5" />
    <span class="sr-only">Tutup</span>
  </button>
  <x-fas-circle-exclamation id="confirm-drawer-icon" class="mb-4 mt-8 h-10 w-10 text-red-600" />
  <h3 id="confirm-drawer-title" class="mb-2 text-lg font-semibold text-gray-900">Konfirmasi</h3>
  <p id="confirm-drawer-message" class="mb-6 text-sm text-gray-500"></p>
  <div class="flex gap-2">
    <button type="button" id="confirm-drawer-yes"
      class="inline-flex items-center rounded-lg bg-red-600 px-3 py-2.5 text-center text-sm font-medium text-white hover:bg-red-800 focus:ring-4 focus:ring-red-300">
      Ya, Lanjutkan
    </button>
    <button type="button" onclick="closeConfirmDrawer()"
      class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-medium text-gray-900 hover:bg-gray-100 focus:ring-4 focus:ring-primary-300">
      Batal
    </button>
  </div>
</div>
<div id="drawer-confirm-plan-backdrop" onclick="closeConfirmDrawer()" class="fixed inset-0 z-30 hidden bg-gray-900/50"></div>

{{-- Alert Drawer --}}
@php
  $hasAlert = session('success') || session('failed') || $errors->any();
  $alertSuccess = session('success') ? true : false;
@endphp
<div id="drawer-alert-plan"
  class="fixed right-0 top-0 z-40 h-screen w-full max-w-xs translate-x-full overflow-y-auto bg-white p-4 transition-transform border-l border-gray-200 shadow-xl"
  tabindex="-1" aria-labelledby="drawer-alert-plan-label" aria-hidden="true"
  data-has-alert="{{ $hasAlert ? '1' : '0' }}">
  <h5 id="drawer-alert-plan-label"
    class="inline-flex items-center text-sm font-semibold uppercase {{ $alertSuccess ? 'text-green-600' : 'text-red-600' }}">
    {{ $alertSuccess ? 'Berhasil' : 'Gagal' }}
  </h5>
  <button type="button" onclick="closeAlertDrawer()" aria-controls="drawer-alert-plan"
    class="absolute right-2.5 top-2.5 inline-flex items-center rounded-lg bg-transparent p-1.5 text-sm text-gray-400 hover:bg-gray-200 hover:text-gray-900">
    <x-fas-info-circle aria-hidden="true" class="h-5 w-5" />
    <span class="sr-only">Tutup</span>
  </button>
  <div id="drawer-alert-icon-success" class="{{ $alertSuccess ? '' : 'hidden' }}">
    <x-fas-circle-check class="mb-4 mt-8 h-10 w-10 text-green-600" />
  </div>
  <div id="drawer-alert-icon-error" class="{{ $alertSuccess ? 'hidden' : '' }}">
    <x-fas-circle-exclamation class="mb-4 mt-8 h-10 w-10 text-red-600" />
  </div>
  <div id="drawer-alert-message" class="mb-6 text-sm text-gray-600">
    @if (session('success')) <p>{{ session('success') }}</p> @endif
    @if (session('failed')) <p>{{ session('failed') }}</p> @endif
    @if ($errors->any())
      <ul class="list-disc pl-5 mt-2 space-y-1">
        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
      </ul>
    @endif
  </div>
  <button type="button" onclick="closeAlertDrawer()"
    class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-center text-sm font-medium text-gray-900 hover:bg-gray-100 focus:ring-4 focus:ring-primary-300">
    Tutup
  </button>
</div>
<div id="drawer-alert-plan-backdrop" onclick="closeAlertDrawer()" class="fixed inset-0 z-30 hidden bg-gray-900/50"></div>
@endsection

@push('script')
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
  async function searchProduct() {
    const keyword = document.getElementById('product_search').value.trim();
    const box = document.getElementById('search-result');
    const list = document.getElementById('search-result-list');
    list.innerHTML = '<div class="p-3 text-sm text-gray-500">Mencari...</div>';
    box.classList.remove('hidden');

    try {
      const response = await axios.get('/dashboard/product/search', { params: { search: keyword } });
      const resultData = JSON.parse(response.data.data);

      if (!resultData || resultData.length === 0) {
        list.innerHTML = '<div class="p-3 text-sm text-gray-500">Produk tidak ditemukan. Anda bisa isi nama produk manual.</div>';
        return;
      }

      list.innerHTML = resultData.map(p => {
        const uom = (p.product_detail && p.product_detail[0] && p.product_detail[0].uom) ? p.product_detail[0].uom.name : '';
        const stockTotal = Array.isArray(p.stock) ? p.stock.reduce((sum, s) => sum + (parseFloat(s.stock) || 0), 0) : null;
        return `
          <button type="button" class="w-full text-left p-3 hover:bg-sky-50"
            onclick='selectProduct(${JSON.stringify(p.id)}, ${JSON.stringify(p.name)}, ${JSON.stringify(p.code || "")}, ${JSON.stringify(uom)}, ${JSON.stringify(stockTotal)})'>
            <div class="text-sm font-medium text-gray-900">${escapeHtml(p.name)}</div>
            <div class="text-xs text-gray-500">${escapeHtml(p.code || '-')} ${uom ? '• ' + escapeHtml(uom) : ''}${stockTotal !== null ? ' • Stok: ' + escapeHtml(stockTotal) : ''}</div>
          </button>`;
      }).join('');
    } catch (e) {
      list.innerHTML = '<div class="p-3 text-sm text-red-600">Gagal mencari produk.</div>';
    }
  }

  function selectProduct(id, name, code, uom, stockTotal = null) {
    document.getElementById('product_id').value = id;
    document.getElementById('product_name').value = name;
    document.getElementById('product_code').value = code;
    setUomValue(uom);
    if (stockTotal !== null && stockTotal !== undefined) {
      const stockInput = document.getElementById('stock_available');
      if (stockInput) stockInput.value = stockTotal;
    }
    document.getElementById('search-result').classList.add('hidden');
    document.getElementById('search-result-list').innerHTML = '';
    document.getElementById('product_search').value = '';
  }

  function setUomValue(uom) {
    if (!uom) return;
    const select = document.getElementById('uom');
    if (!select) return;
    let exists = Array.from(select.options).some(opt => opt.value === uom);
    if (!exists) {
      const opt = document.createElement('option');
      opt.value = uom;
      opt.textContent = uom;
      select.appendChild(opt);
    }
    select.value = uom;
  }

  document.getElementById('product_name')?.addEventListener('input', function() {
    document.getElementById('product_id').value = '';
    document.getElementById('product_code').value = '';
  });
  document.getElementById('product_search')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); searchProduct(); }
  });

  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
  }

  async function showHistory(productId, productName) {
    const modal = document.getElementById('modal-history');
    const body = document.getElementById('history-body');
    const loading = document.getElementById('history-loading');
    const empty = document.getElementById('history-empty');
    const table = document.getElementById('history-table');
    document.getElementById('history-product-name').textContent = productName;
    body.innerHTML = '';
    loading.classList.remove('hidden');
    empty.classList.add('hidden');
    table.classList.add('hidden');
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    try {
      const res = await axios.get(`/dashboard/product/purchase-plan/history/${productId}`);
      const history = res.data.history || [];
      loading.classList.add('hidden');
      if (history.length === 0) { empty.classList.remove('hidden'); return; }
      table.classList.remove('hidden');
      body.innerHTML = history.map(h => `
        <tr>
          <td class="p-3 text-sm text-gray-900">${escapeHtml(h.date || '-')}</td>
          <td class="p-3 text-sm text-gray-900">${escapeHtml(h.no_invoice || '-')}</td>
          <td class="p-3 text-sm text-gray-900">${escapeHtml(h.supplier || '-')}</td>
          <td class="p-3 text-sm text-gray-900">${escapeHtml(h.quantity ?? '-')}</td>
          <td class="p-3 text-sm text-gray-900">${escapeHtml(h.uom || '-')}</td>
          <td class="p-3 text-sm text-gray-900">${formatRupiah(h.price)}</td>
          <td class="p-3 text-sm text-gray-900">${formatRupiah(h.amount)}</td>
        </tr>
      `).join('');
    } catch (e) {
      loading.classList.add('hidden');
      empty.textContent = 'Gagal memuat riwayat pembelian.';
      empty.classList.remove('hidden');
    }
  }

  function closeHistory() {
    const modal = document.getElementById('modal-history');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }

  function formatRupiah(n) {
    const num = Number(n || 0);
    return 'Rp ' + num.toLocaleString('id-ID');
  }

  function openAlertDrawer() {
    const drawer = document.getElementById('drawer-alert-plan');
    const backdrop = document.getElementById('drawer-alert-plan-backdrop');
    if (!drawer) return;
    drawer.classList.remove('translate-x-full');
    drawer.setAttribute('aria-hidden', 'false');
    if (backdrop) backdrop.classList.remove('hidden');
  }
  function closeAlertDrawer() {
    const drawer = document.getElementById('drawer-alert-plan');
    const backdrop = document.getElementById('drawer-alert-plan-backdrop');
    if (!drawer) return;
    drawer.classList.add('translate-x-full');
    drawer.setAttribute('aria-hidden', 'true');
    if (backdrop) backdrop.classList.add('hidden');
  }
  function showAlertDrawer(type, message) {
    const label = document.getElementById('drawer-alert-plan-label');
    const msg = document.getElementById('drawer-alert-message');
    const iconSuccess = document.getElementById('drawer-alert-icon-success');
    const iconError = document.getElementById('drawer-alert-icon-error');
    const isSuccess = type === 'success';
    label.textContent = isSuccess ? 'Berhasil' : 'Gagal';
    label.className = 'inline-flex items-center text-sm font-semibold uppercase ' + (isSuccess ? 'text-green-600' : 'text-red-600');
    iconSuccess.classList.toggle('hidden', !isSuccess);
    iconError.classList.toggle('hidden', isSuccess);
    msg.innerHTML = `<p>${escapeHtml(message)}</p>`;
    openAlertDrawer();
  }

  let pendingConfirmFormId = null;
  function openConfirmDrawer(formId, title, message, type = 'danger') {
    pendingConfirmFormId = formId;
    document.getElementById('confirm-drawer-title').textContent = title;
    document.getElementById('confirm-drawer-message').textContent = message;
    const yesBtn = document.getElementById('confirm-drawer-yes');
    const icon = document.getElementById('confirm-drawer-icon');
    yesBtn.className = 'inline-flex items-center rounded-lg px-3 py-2.5 text-center text-sm font-medium text-white focus:ring-4 ';
    icon.className = 'mb-4 mt-8 h-10 w-10 ';
    if (type === 'primary') {
      yesBtn.classList.add('bg-blue-700', 'hover:bg-blue-800', 'focus:ring-blue-300');
      icon.classList.add('text-blue-600');
      yesBtn.textContent = 'Ya, Submit';
    } else if (type === 'success') {
      yesBtn.classList.add('bg-green-700', 'hover:bg-green-800', 'focus:ring-green-300');
      icon.classList.add('text-green-600');
      yesBtn.textContent = 'Ya, Selesaikan';
    } else {
      yesBtn.classList.add('bg-red-600', 'hover:bg-red-800', 'focus:ring-red-300');
      icon.classList.add('text-red-600');
      yesBtn.textContent = 'Ya, Lanjutkan';
    }
    const drawer = document.getElementById('drawer-confirm-plan');
    const backdrop = document.getElementById('drawer-confirm-plan-backdrop');
    drawer.classList.remove('translate-x-full');
    drawer.setAttribute('aria-hidden', 'false');
    backdrop.classList.remove('hidden');
  }
  function closeConfirmDrawer() {
    pendingConfirmFormId = null;
    const drawer = document.getElementById('drawer-confirm-plan');
    const backdrop = document.getElementById('drawer-confirm-plan-backdrop');
    drawer.classList.add('translate-x-full');
    drawer.setAttribute('aria-hidden', 'true');
    backdrop.classList.add('hidden');
  }

  function validateFinalizeSuppliers() {
    const selects = Array.from(document.querySelectorAll('#form-finalize select[name^="items["][name$="[supplier_id]"]'));
    const missing = [];
    selects.forEach((select) => {
      const nameAttr = select.getAttribute('name');
      const match = nameAttr.match(/^items\[(.+)\]\[supplier_id\]$/);
      const itemId = match ? match[1] : null;
      const manualInput = itemId ? document.querySelector(`#form-finalize input[name="items[${itemId}][supplier_name]"]`) : null;
      const qtyInput = itemId ? document.querySelector(`#form-finalize input[name="items[${itemId}][purchase_quantity]"]`) : null;
      const supplierId = (select.value || '').trim();
      const supplierName = manualInput ? (manualInput.value || '').trim() : '';
      const qty = qtyInput ? parseFloat(qtyInput.value) : NaN;
      if (!supplierId && !supplierName) {
        const row = select.closest('tr');
        const productName = row?.querySelector('td:nth-child(2) .font-medium')?.textContent?.trim() || `Item #${itemId}`;
        missing.push(`${productName} (supplier)`);
      }
      if (!qty || qty <= 0) {
        const row = select.closest('tr');
        const productName = row?.querySelector('td:nth-child(2) .font-medium')?.textContent?.trim() || `Item #${itemId}`;
        missing.push(`${productName} (jumlah beli)`);
      }
    });
    return { ok: missing.length === 0, missing };
  }

  function handleFinalizeClick() {
    const result = validateFinalizeSuppliers();
    if (!result.ok) {
      const preview = result.missing.slice(0, 3).join(', ');
      const more = result.missing.length > 3 ? `, dan ${result.missing.length - 3} lainnya` : '';
      showAlertDrawer('error', `Lengkapi data sebelum menyelesaikan rencana. Belum lengkap: ${preview}${more}.`);
      return;
    }
    openConfirmDrawer('form-finalize', 'Selesaikan Rencana', 'Simpan pilihan supplier, jumlah beli, dan selesaikan rencana ini?', 'success');
  }

  document.getElementById('confirm-drawer-yes').addEventListener('click', function() {
    if (pendingConfirmFormId) {
      const formId = pendingConfirmFormId;
      if (formId === 'form-finalize') {
        const result = validateFinalizeSuppliers();
        if (!result.ok) {
          closeConfirmDrawer();
          const preview = result.missing.slice(0, 3).join(', ');
          const more = result.missing.length > 3 ? `, dan ${result.missing.length - 3} lainnya` : '';
          showAlertDrawer('error', `Lengkapi data sebelum menyelesaikan rencana. Belum lengkap: ${preview}${more}.`);
          return;
        }
      }
      const form = document.getElementById(formId);
      if (form) form.submit();
    }
  });

  function initSupplierSelect2() {
    if (typeof window.jQuery === 'undefined' || typeof jQuery.fn.select2 === 'undefined') return;
    jQuery('.select2-supplier').each(function() {
      const $el = jQuery(this);
      if ($el.hasClass('select2-hidden-accessible')) return;
      $el.select2({
        width: '100%',
        placeholder: '-- Pilih Supplier --',
        allowClear: true,
        language: {
          noResults: function() { return 'Supplier tidak ditemukan'; },
          searching: function() { return 'Mencari...'; }
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function() {
    initSupplierSelect2();
    const alertDrawer = document.getElementById('drawer-alert-plan');
    if (alertDrawer?.dataset?.hasAlert === '1') {
      openAlertDrawer();
    }
  });
</script>
@endpush
