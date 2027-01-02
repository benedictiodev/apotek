@extends('layouts.index')

@section('main')
  @php
    $isExchange = old('return_type') === 'exchange';
  @endphp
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
          <li>
            <div class="flex items-center">
              <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
              <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Buat Retur</span>
            </div>
          </li>
        </ol>
      </nav>
      <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl mb-4">Buat Retur Order</h1>
      <a href="{{ route('dashboard.order.return.index') }}"
        class="w-fit shadow-lg justify-center rounded-lg bg-slate-400 px-5 py-2 text-center text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-300">
        Kembali
      </a>
    </div>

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

    {{-- Pencarian order --}}
    <div class="mb-4 p-4 bg-white rounded-lg shadow-lg sm:p-6">
      <form action="{{ route('dashboard.order.return.create') }}" method="GET" class="flex flex-wrap items-end gap-2">
        <div class="w-full sm:w-80">
          <label for="order_id_search" class="mb-1 block text-xs font-medium text-gray-700">Cari Order (No Order)</label>
          <input type="text" name="order_id" id="order_id_search" required
            class="block w-full rounded-lg border border-gray-300 p-2.5 text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
            placeholder="Masukkan No Order..." value="{{ old('order_id', request('order_id')) }}">
        </div>
        <button type="submit"
          class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
          Cari Order
        </button>
      </form>
    </div>

    @if ($selectedOrder)
      <form action="{{ route('dashboard.order.return.store') }}" method="POST" id="form-return">
        @csrf
        <input type="hidden" name="order_id" value="{{ $selectedOrder->id }}">
        <input type="hidden" id="max-refund" value="{{ $maxRefund }}">

        <div class="mb-4 p-4 bg-white rounded-lg shadow-lg sm:p-6">
          <dl class="grid grid-cols-1 gap-3 rounded-lg bg-gray-50 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
              <dt class="text-gray-500">No Order</dt>
              <dd class="font-semibold text-gray-900">{{ $selectedOrder->id_order }}</dd>
            </div>
            <div>
              <dt class="text-gray-500">Waktu</dt>
              <dd class="font-semibold text-gray-900">{{ $selectedOrder->date_time }}</dd>
            </div>
            <div>
              <dt class="text-gray-500">Total Pembayaran</dt>
              <dd class="font-semibold text-gray-900">{{ format_rupiah($selectedOrder->total_payment) }}</dd>
            </div>
            <div>
              <dt class="text-gray-500">Maksimal Nilai Retur</dt>
              <dd class="font-bold text-amber-700">{{ format_rupiah($maxRefund) }}</dd>
            </div>
          </dl>
        </div>

        <div class="p-4 bg-white rounded-lg shadow-lg sm:p-6 space-y-6">
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label for="return_type" class="mb-2 block text-sm font-medium text-gray-900">
                Jenis Retur <span class="text-red-500">*</span>
              </label>
              <select id="return_type" name="return_type" required onchange="handleReturnTypeChange()"
                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                <option value="cash" {{ !$isExchange ? 'selected' : '' }}>Uang Kembali</option>
                <option value="exchange" {{ $isExchange ? 'selected' : '' }}>Tukar Barang</option>
              </select>
            </div>
            <div id="refund_method_wrapper">
              <label for="refund_method" class="mb-2 block text-sm font-medium text-gray-900">
                <span id="refund_method_label">Metode Pengembalian Uang</span> <span id="refund_method_required_mark" class="text-red-500">*</span>
              </label>
              <select id="refund_method" name="refund_method"
                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                <option disabled {{ old('refund_method') ? '' : 'selected' }} value="">Pilih Metode Pembayaran</option>
                @foreach ($paymentMethods as $item)
                  <option value="{{ $item->name }}" {{ old('refund_method') == $item->name ? 'selected' : '' }}>
                    {{ $item->name }}
                  </option>
                @endforeach
              </select>
            </div>
          </div>

          {{-- Item yang dikembalikan --}}
          <div>
            <h2 class="mb-2 text-base font-semibold text-gray-900">Produk yang Dikembalikan</h2>
            <p class="mb-3 text-xs text-gray-500">Isi jumlah retur pada produk yang dikembalikan. Kosongkan / isi 0 untuk produk yang tidak diretur.</p>
            <div class="overflow-x-auto">
              <table class="min-w-max w-full table-auto divide-y divide-gray-200">
                <thead class="bg-sky-300">
                  <tr>
                    <th class="p-3 text-left text-xs font-bold uppercase text-white">Kode</th>
                    <th class="p-3 text-left text-xs font-bold uppercase text-white">Nama</th>
                    <th class="p-3 text-left text-xs font-bold uppercase text-white">Batch</th>
                    <th class="p-3 text-right text-xs font-bold uppercase text-white">Dibeli</th>
                    <th class="p-3 text-right text-xs font-bold uppercase text-white">Sudah Diretur</th>
                    <th class="p-3 text-right text-xs font-bold uppercase text-white">Sisa</th>
                    <th class="p-3 text-right text-xs font-bold uppercase text-white">Harga/Unit</th>
                    <th class="p-3 text-center text-xs font-bold uppercase text-white" width="110">Qty Retur</th>
                    <th class="p-3 text-right text-xs font-bold uppercase text-white">Nilai Retur</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                  @foreach ($selectedOrder->Orders as $detail)
                    @php
                      $prev = $returnedByDetail->get($detail->id);
                      $prevQty = (int) ($prev->returned_qty ?? 0);
                      $remainingQty = max(0, $detail->quantity - $prevQty);
                      $unitAmount = $detail->quantity > 0 ? (int) round($detail->fix_amount / $detail->quantity) : 0;
                    @endphp
                    <tr>
                      <td class="whitespace-nowrap p-3 text-sm text-gray-500">{{ $detail->Product->code ?? '-' }}</td>
                      <td class="whitespace-nowrap p-3 text-sm font-medium text-gray-900">{{ $detail->Product->name ?? '-' }}</td>
                      <td class="whitespace-nowrap p-3 text-sm text-gray-500">{{ $detail->Stock->batch ?? '-' }}</td>
                      <td class="whitespace-nowrap p-3 text-right text-sm text-gray-900">{{ $detail->quantity }} {{ $detail->uom }}</td>
                      <td class="whitespace-nowrap p-3 text-right text-sm text-gray-500">{{ $prevQty }}</td>
                      <td class="whitespace-nowrap p-3 text-right text-sm font-semibold text-amber-700">{{ $remainingQty }}</td>
                      <td class="whitespace-nowrap p-3 text-right text-sm text-gray-900">{{ format_rupiah($unitAmount) }}</td>
                      <td class="p-3 text-center">
                        <input type="number" min="0" max="{{ $remainingQty }}" step="1"
                          name="return_qty[{{ $detail->id }}]" id="return-qty-{{ $detail->id }}"
                          value="{{ old('return_qty.' . $detail->id, 0) }}"
                          data-detail-id="{{ $detail->id }}" data-max="{{ $remainingQty }}" data-unit-amount="{{ $unitAmount }}"
                          oninput="updateReturnTotals()"
                          class="return-qty block w-20 rounded-lg border border-gray-300 p-2 text-center text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                      </td>
                      <td class="whitespace-nowrap p-3 text-right text-sm font-medium text-gray-900 return-line-total"
                        id="return-total-{{ $detail->id }}">Rp 0</td>
                    </tr>
                  @endforeach
                </tbody>
                <tfoot class="bg-sky-100">
                  <tr>
                    <td colspan="8" class="p-3 text-right text-sm font-bold uppercase text-gray-900">Total Nilai Retur</td>
                    <td class="whitespace-nowrap p-3 text-right text-sm font-bold text-gray-900" id="total-refund-display">Rp 0</td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <div>
            <label for="reason" class="mb-2 block text-sm font-medium text-gray-900">
              Alasan Retur <span class="text-red-500">*</span>
            </label>
            <textarea id="reason" name="reason" rows="2" required
              placeholder="Tuliskan alasan retur..."
              class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">{{ old('reason') }}</textarea>
          </div>

          {{-- Tukar barang --}}
          <div id="exchange_section" class="{{ $isExchange ? '' : 'hidden' }} border-t border-gray-200 pt-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 class="text-base font-semibold text-gray-900">Produk Pengganti (Tukar Barang)</h2>
                <p class="text-xs text-gray-500">Jika nilai tukar lebih kecil, selisihnya dikembalikan ke pembeli. Jika lebih besar, pembeli membayar kekurangannya.</p>
              </div>
              <div class="flex items-center gap-2">
                <input type="text" id="exchange-product-search" autocomplete="off"
                  class="block w-64 rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                  placeholder="Cari Produk Pengganti"
                  onkeydown="if (event.key === 'Enter') { event.preventDefault(); searchExchangeProduct(event); }">
                <button type="button" onclick="searchExchangeProduct(event)"
                  class="rounded-lg bg-sky-500 px-3 py-2.5 text-sm font-medium text-white hover:bg-sky-600">
                  Cari
                </button>
              </div>
            </div>
            <div class="overflow-x-auto">
              <table class="min-w-max w-full table-auto divide-y divide-gray-200">
                <thead class="bg-sky-300">
                  <tr>
                    <th class="p-3 text-left text-xs font-bold uppercase text-white">Kode</th>
                    <th class="p-3 text-left text-xs font-bold uppercase text-white">Nama</th>
                    <th class="p-3 text-left text-xs font-bold uppercase text-white">Batch</th>
                    <th class="p-3 text-center text-xs font-bold uppercase text-white" width="100">Jumlah</th>
                    <th class="p-3 text-left text-xs font-bold uppercase text-white" width="120">Satuan</th>
                    <th class="p-3 text-right text-xs font-bold uppercase text-white">Harga</th>
                    <th class="p-3 text-right text-xs font-bold uppercase text-white">Total</th>
                    <th class="p-3 text-center text-xs font-bold uppercase text-white">Aksi</th>
                  </tr>
                </thead>
                <tbody id="exchange-body" class="divide-y divide-gray-200 bg-white"></tbody>
                <tfoot class="bg-sky-100">
                  <tr>
                    <td colspan="6" class="p-3 text-right text-sm font-bold uppercase text-gray-900">Total Nilai Tukar</td>
                    <td class="whitespace-nowrap p-3 text-right text-sm font-bold text-gray-900" id="exchange-total-display">Rp 0</td>
                    <td></td>
                  </tr>
                  <tr>
                    <td colspan="6" class="p-3 text-right text-sm font-bold uppercase text-gray-900" id="exchange-diff-label">Selisih Uang Kembali</td>
                    <td class="whitespace-nowrap p-3 text-right text-sm font-bold text-amber-700" id="exchange-diff-display">Rp 0</td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 pt-4">
            <p class="text-sm text-gray-600">
              Total Retur: <span class="font-bold text-gray-900" id="submit-refund-display">Rp 0</span>
            </p>
            <button type="submit"
              class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
              Simpan Retur
            </button>
          </div>
        </div>
      </form>
    @elseif (request('order_id'))
      <div class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800">
        Order dengan nomor <strong>{{ request('order_id') }}</strong> tidak ditemukan atau tidak dapat diretur.
      </div>
    @endif
  </div>

  <div id="exchange-product-modal" tabindex="-1"
    class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative p-4 w-full max-w-lg max-h-full">
      <div class="relative bg-white rounded-lg shadow">
        <div class="flex items-center justify-between p-4 border-b rounded-t">
          <h3 class="text-lg font-semibold text-gray-900">Pilih Produk Pengganti</h3>
          <button type="button" onclick="closeExchangeProductModal()"
            class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 inline-flex justify-center items-center">
            <span class="sr-only">Tutup</span> &times;
          </button>
        </div>
        <div id="exchange-product-modal-list" class="p-4 space-y-2 max-h-96 overflow-y-auto"></div>
      </div>
    </div>
  </div>
@endsection

@push('script')
  <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
  <script type="text/javascript">
    let exchangeSequence = 0;
    let exchangeProducts = [];
    let exchangeSelectedIndex = 0;
    const exchangeProductData = {};
    const exchangeStockData = {};

    const handleReturnTypeChange = () => {
      const isExchange = document.getElementById('return_type').value === 'exchange';
      document.getElementById('exchange_section').classList.toggle('hidden', !isExchange);
      updateExchangeTotals();
      syncRefundMethodRequirement();
    };

    const syncRefundMethodRequirement = () => {
      const isExchange = document.getElementById('return_type').value === 'exchange';
      const refund = calculateTotalRefund();
      const exchange = calculateExchangeTotal();
      const diff = refund - exchange;
      const required = !isExchange || diff !== 0;
      const label = document.getElementById('refund_method_label');
      if (!isExchange) {
        label.textContent = 'Metode Pengembalian Uang';
      } else if (diff > 0) {
        label.textContent = 'Metode Pengembalian Uang (selisih ke pembeli)';
      } else if (diff < 0) {
        label.textContent = 'Metode Pembayaran Kekurangan (dari pembeli)';
      } else {
        label.textContent = 'Metode Pembayaran (tidak ada selisih)';
      }
      document.getElementById('refund_method').required = required;
      document.getElementById('refund_method_required_mark').classList.toggle('hidden', !required);
    };

    const calculateTotalRefund = () => {
      let total = 0;
      document.querySelectorAll('.return-qty').forEach((input) => {
        const qty = Math.min(Math.max(0, Number(input.value) || 0), Number(input.dataset.max || 0));
        total += qty * Number(input.dataset.unitAmount || 0);
      });
      return total;
    };

    const calculateExchangeTotal = () => {
      let total = 0;
      document.querySelectorAll('.exchange-row').forEach((row) => {
        const seq = row.dataset.seq;
        const qty = Math.max(0, Number(document.getElementById(`exchange-qty-${seq}`)?.value) || 0);
        const detail = (exchangeProductData[seq] || []).find(
          (item) => String(item.id) === String(document.getElementById(`exchange-detail-${seq}`)?.value)
        );
        total += qty * Number(detail?.price || 0);
      });
      return total;
    };

    const updateReturnTotals = () => {
      document.querySelectorAll('.return-qty').forEach((input) => {
        const qty = Math.min(Math.max(0, Number(input.value) || 0), Number(input.dataset.max || 0));
        const lineTotal = document.getElementById(`return-total-${input.dataset.detailId}`);
        if (lineTotal) lineTotal.textContent = format_rupiah(qty * Number(input.dataset.unitAmount || 0));
      });

      const total = calculateTotalRefund();
      document.getElementById('total-refund-display').textContent = format_rupiah(total);
      document.getElementById('submit-refund-display').textContent = format_rupiah(total);
      updateExchangeTotals();
      syncRefundMethodRequirement();
    };

    const updateExchangeRow = (seq) => {
      const qty = Math.max(0, Number(document.getElementById(`exchange-qty-${seq}`)?.value) || 0);
      const detail = (exchangeProductData[seq] || []).find(
        (item) => String(item.id) === String(document.getElementById(`exchange-detail-${seq}`)?.value)
      );
      const price = Number(detail?.price || 0);
      document.getElementById(`exchange-price-${seq}`).textContent = format_rupiah(price);
      document.getElementById(`exchange-total-${seq}`).textContent = format_rupiah(qty * price);
      updateExchangeTotals();
    };

    const updateExchangeTotals = () => {
      const total = calculateExchangeTotal();
      const refund = calculateTotalRefund();
      const diff = refund - total;
      const label = document.getElementById('exchange-diff-label');
      const display = document.getElementById('exchange-diff-display');
      document.getElementById('exchange-total-display').textContent = format_rupiah(total);
      if (diff >= 0) {
        label.textContent = 'Selisih Uang Kembali';
        display.textContent = format_rupiah(diff);
        display.className = 'whitespace-nowrap p-3 text-right text-sm font-bold text-amber-700';
      } else {
        label.textContent = 'Kekurangan Dibayar Pembeli';
        display.textContent = format_rupiah(Math.abs(diff));
        display.className = 'whitespace-nowrap p-3 text-right text-sm font-bold text-rose-700';
      }
      syncRefundMethodRequirement();
    };

    const deleteExchangeRow = (seq) => {
      document.getElementById(`exchange-row-${seq}`)?.remove();
      updateExchangeTotals();
      syncRefundMethodRequirement();
    };

    const addExchangeProduct = (data) => {
      if (!data.product_detail.length || !data.stock.length) {
        alert('Produk tidak memiliki satuan atau stok yang tersedia.');
        return;
      }

      const seq = exchangeSequence++;
      exchangeProductData[seq] = data.product_detail;
      exchangeStockData[seq] = data.stock;

      const uomOptions = data.product_detail.map((item, index) =>
        `<option value="${item.id}" ${index === 0 ? 'selected' : ''}>${item.uom.name}</option>`
      ).join('');

      const batchOptions = data.stock.map((item, index) =>
        `<option value="${item.id}" ${index === 0 ? 'selected' : ''}>${item.batch} (Stok: ${item.stock})</option>`
      ).join('');

      const row = `
        <tr class="exchange-row" id="exchange-row-${seq}" data-seq="${seq}">
          <td class="whitespace-nowrap p-3 text-sm text-gray-500">${data.code}
            <input type="hidden" name="exchange[${seq}][product_id]" value="${data.id}">
          </td>
          <td class="whitespace-nowrap p-3 text-sm font-medium text-gray-900">${data.name}</td>
          <td class="whitespace-nowrap p-3 text-sm text-gray-500">
            <input type="hidden" name="exchange[${seq}][batch_id]" id="exchange-batch-${seq}" value="${data.stock[0].id}">
            <select onchange="updateExchangeBatch(this, ${seq})"
              class="block w-full rounded-lg border border-gray-300 p-2 text-sm text-gray-900">
              ${batchOptions}
            </select>
          </td>
          <td class="p-3 text-center">
            <input type="number" min="1" step="1" value="1" name="exchange[${seq}][quantity]" id="exchange-qty-${seq}"
              oninput="updateExchangeRow(${seq})"
              class="block w-20 rounded-lg border border-gray-300 p-2 text-center text-sm text-gray-900">
          </td>
          <td class="p-3 text-sm text-gray-900">
            <input type="hidden" name="exchange[${seq}][product_detail_id]" id="exchange-detail-${seq}" value="${data.product_detail[0].id}">
            <select onchange="updateExchangeUom(this, ${seq})"
              class="block w-full rounded-lg border border-gray-300 p-2 text-sm text-gray-900">
              ${uomOptions}
            </select>
          </td>
          <td class="whitespace-nowrap p-3 text-right text-sm text-gray-900" id="exchange-price-${seq}">${format_rupiah(data.product_detail[0].price)}</td>
          <td class="whitespace-nowrap p-3 text-right text-sm font-medium text-gray-900" id="exchange-total-${seq}">${format_rupiah(data.product_detail[0].price)}</td>
          <td class="p-3 text-center">
            <button type="button" onclick="deleteExchangeRow(${seq})"
              class="inline-flex items-center rounded-lg bg-red-700 px-3 py-2 text-xs font-medium text-white hover:bg-red-800">
              Hapus
            </button>
          </td>
        </tr>
      `;
      document.getElementById('exchange-body').insertAdjacentHTML('beforeend', row);
      updateExchangeTotals();
      syncRefundMethodRequirement();
    };

    const updateExchangeUom = (event, seq) => {
      document.getElementById(`exchange-detail-${seq}`).value = event.value;
      updateExchangeRow(seq);
    };

    const updateExchangeBatch = (event, seq) => {
      document.getElementById(`exchange-batch-${seq}`).value = event.value;
    };

    const closeExchangeProductModal = () => {
      const modal = document.getElementById('exchange-product-modal');
      modal.classList.add('hidden');
      modal.classList.remove('flex');
      exchangeProducts = [];
      exchangeSelectedIndex = 0;
      document.getElementById('exchange-product-search').focus();
    };

    const selectExchangeProduct = (index) => {
      addExchangeProduct(exchangeProducts[index]);
      closeExchangeProductModal();
    };

    const renderExchangeProductModal = () => {
      const list = document.getElementById('exchange-product-modal-list');
      list.innerHTML = exchangeProducts.map((product, index) => `
        <button type="button" onclick="selectExchangeProduct(${index})"
          class="flex w-full items-center rounded-lg border px-4 py-2 text-left transition ${index === exchangeSelectedIndex ? 'border-blue-600 bg-blue-50' : 'border-gray-200 hover:bg-gray-50'}">
          <span class="font-semibold text-gray-900">${product.code}</span>
          <span class="text-gray-400 mx-2">-</span>
          <span class="text-gray-700">${product.name}</span>
        </button>
      `).join('');
    };

    const searchExchangeProduct = async (event) => {
      if (event) event.preventDefault();
      const keyword = document.getElementById('exchange-product-search').value.trim();
      if (!keyword) return;

      try {
        const response = await axios.get('/dashboard/product/search', { params: { search: keyword } });
        const result = JSON.parse(response.data.data);

        if (result.length === 1) {
          addExchangeProduct(result[0]);
        } else if (result.length > 1) {
          exchangeProducts = result;
          exchangeSelectedIndex = 0;
          const modal = document.getElementById('exchange-product-modal');
          modal.classList.remove('hidden');
          modal.classList.add('flex');
          renderExchangeProductModal();
        } else {
          alert('Produk tidak ditemukan.');
        }

        document.getElementById('exchange-product-search').value = '';
      } catch (error) {
        console.error(error);
        alert('Gagal mencari produk. Silakan coba lagi.');
      }
    };

    document.addEventListener('keydown', (event) => {
      const modal = document.getElementById('exchange-product-modal');
      if (modal.classList.contains('hidden')) return;

      if (event.key === 'ArrowDown') {
        event.preventDefault();
        exchangeSelectedIndex = Math.min(exchangeSelectedIndex + 1, exchangeProducts.length - 1);
        renderExchangeProductModal();
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        exchangeSelectedIndex = Math.max(exchangeSelectedIndex - 1, 0);
        renderExchangeProductModal();
      } else if (event.key === 'Enter') {
        event.preventDefault();
        selectExchangeProduct(exchangeSelectedIndex);
      } else if (event.key === 'Escape') {
        closeExchangeProductModal();
      }
    });

    window.addEventListener('DOMContentLoaded', () => {
      updateReturnTotals();
      handleReturnTypeChange();
    });
  </script>
@endpush
