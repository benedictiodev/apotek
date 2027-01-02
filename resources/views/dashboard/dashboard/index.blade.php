@extends('layouts.index')

@section('main')
  @php
    $isOwner = Auth::user()->is_owner;
    $companyName = Auth::user()->company?->name ?? 'Perusahaan';
    $companyType = $isSupplier ? 'Supplier' : 'Retail';
  @endphp

  <div class="mb-6">
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-sky-600 via-cyan-500 to-emerald-400 p-6 text-white shadow-lg">
      <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10"></div>
      <div class="absolute -bottom-12 right-20 h-48 w-48 rounded-full bg-white/10"></div>
      <div class="relative flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
          <p class="text-sm font-medium text-sky-100">Dashboard {{ $companyType }}</p>
          <h1 class="mt-1 text-2xl font-bold sm:text-3xl">Halo, {{ Auth::user()->name }} 👋</h1>
          <p class="mt-2 max-w-2xl text-sm text-sky-50/90">
            Ringkasan aktivitas <span class="font-semibold">{{ $companyName }}</span>. Pantau penjualan, stok, dan performa bisnis Anda di satu tempat.
          </p>
        </div>
        <div class="rounded-xl bg-white/15 px-4 py-3 backdrop-blur-sm">
          <p class="text-xs uppercase tracking-wide text-sky-100">Hari ini</p>
          <p class="text-sm font-semibold">{{ $todayLabel }}</p>
        </div>
      </div>
    </div>
  </div>

  @if (!$isOwner)
    <div class="mb-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-100">
      <div class="flex items-start gap-4">
        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
          <x-fas-circle-info class="h-6 w-6" />
        </div>
        <div>
          <h2 class="text-lg font-semibold text-gray-900">Siap melayani hari ini</h2>
          <p class="mt-1 text-sm text-gray-600">Gunakan menu pintasan di bawah untuk membuat transaksi baru atau cek stok produk. Ringkasan penjualan detail tersedia untuk pemilik.</p>
        </div>
      </div>
    </div>
  @endif

  {{-- Quick actions --}}
  <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
    <a href="{{ route('dashboard.order.create') }}"
      class="group flex items-center gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-100 transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-sky-100 text-sky-600 group-hover:bg-sky-600 group-hover:text-white transition">
        <x-fas-cart-shopping class="h-5 w-5" />
      </div>
      <div>
        <p class="text-sm font-semibold text-gray-900">Transaksi Baru</p>
        <p class="text-xs text-gray-500">Buat order</p>
      </div>
    </a>
    <a href="{{ route('dashboard.product.master') }}"
      class="group flex items-center gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-100 transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition">
        <x-fas-box class="h-5 w-5" />
      </div>
      <div>
        <p class="text-sm font-semibold text-gray-900">Produk</p>
        <p class="text-xs text-gray-500">Kelola master</p>
      </div>
    </a>
    <a href="{{ route('dashboard.product.low-stock') }}"
      class="group flex items-center gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-100 transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-100 text-amber-600 group-hover:bg-amber-500 group-hover:text-white transition">
        <x-fas-triangle-exclamation class="h-5 w-5" />
      </div>
      <div>
        <p class="text-sm font-semibold text-gray-900">Stok Menipis</p>
        <p class="text-xs text-gray-500">{{ $lowStockCount }} produk</p>
      </div>
    </a>
    <a href="{{ route('dashboard.product.expired-stock') }}"
      class="group flex items-center gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-100 transition hover:-translate-y-0.5 hover:shadow-md">
      <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-rose-100 text-rose-600 group-hover:bg-rose-500 group-hover:text-white transition">
        <x-fas-clock class="h-5 w-5" />
      </div>
      <div>
        <p class="text-sm font-semibold text-gray-900">Expired / Dekat</p>
        <p class="text-xs text-gray-500">{{ $expiredStockCount }} batch</p>
      </div>
    </a>
  </div>

  @if ($isOwner)
    {{-- KPI cards --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Penjualan Hari Ini</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ format_rupiah($order_date_now) }}</p>
            <p class="mt-2 text-xs text-gray-500"><span class="font-medium text-sky-600">{{ $todayOrdersCount }}</span> transaksi selesai</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
            <x-fas-calendar-day class="h-6 w-6" />
          </div>
        </div>
      </div>

      <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Penjualan Bulan Ini</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ format_rupiah($order_month_now) }}</p>
            <p class="mt-2 text-xs text-gray-500"><span class="font-medium text-emerald-600">{{ $monthOrdersCount }}</span> transaksi • {{ $monthLabel }}</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
            <x-fas-chart-line class="h-6 w-6" />
          </div>
        </div>
      </div>

      <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Produk Terjual</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($order_item, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs text-gray-500">Item terjual bulan ini (bersih retur)</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
            <x-fas-bag-shopping class="h-6 w-6" />
          </div>
        </div>
      </div>

      <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-gray-500">Laba Bersih Bulan Ini</p>
            <p class="mt-2 text-2xl font-bold {{ $netProfitMonth >= 0 ? 'text-gray-900' : 'text-rose-600' }}">{{ format_rupiah($netProfitMonth) }}</p>
            <p class="mt-2 text-xs text-gray-500">Setelah retur & tukar barang</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
            <x-fas-coins class="h-6 w-6" />
          </div>
        </div>
      </div>
    </div>
  @endif

  {{-- Master summary --}}
  <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="flex items-center justify-between rounded-2xl border border-orange-100 bg-gradient-to-br from-orange-50 to-white p-5 shadow-sm">
      <div>
        <p class="text-sm font-medium text-gray-500">Kategori Produk</p>
        <p class="mt-1 text-3xl font-bold text-gray-900">{{ $category }}</p>
        <p class="mt-1 text-xs text-gray-500">Kategori aktif</p>
      </div>
      <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-100 text-orange-600">
        <x-fas-tags class="h-7 w-7" />
      </div>
    </div>
    <div class="flex items-center justify-between rounded-2xl border border-sky-100 bg-gradient-to-br from-sky-50 to-white p-5 shadow-sm">
      <div>
        <p class="text-sm font-medium text-gray-500">Total Produk</p>
        <p class="mt-1 text-3xl font-bold text-gray-900">{{ $product }}</p>
        <p class="mt-1 text-xs text-gray-500">Produk terdaftar</p>
      </div>
      <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-100 text-sky-600">
        <x-fas-boxes-stacked class="h-7 w-7" />
      </div>
    </div>
    <div class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 shadow-sm">
      <div>
        <p class="text-sm font-medium text-gray-500">Metode Pembayaran</p>
        <p class="mt-1 text-3xl font-bold text-gray-900">{{ $fund_master }}</p>
        <p class="mt-1 text-xs text-gray-500">Tipe dana aktif</p>
      </div>
      <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600">
        <x-fas-wallet class="h-7 w-7" />
      </div>
    </div>
  </div>

  @if ($isOwner)
    <div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
      {{-- Sales chart --}}
      <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 xl:col-span-2">
        <div class="mb-4 flex items-center justify-between">
          <div>
            <h2 class="text-lg font-semibold text-gray-900">Grafik Penjualan</h2>
            <p class="text-sm text-gray-500">Penjualan bersih harian ({{ $monthLabel }})</p>
          </div>
          <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-medium text-sky-700">Harian</span>
        </div>
        <div class="h-80">
          <canvas id="chart_penjualan"></canvas>
        </div>
      </div>

      {{-- Top products --}}
      <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100">
        <div class="mb-4 flex items-center justify-between">
          <div>
            <h2 class="text-lg font-semibold text-gray-900">Produk Terlaris</h2>
            <p class="text-sm text-gray-500">Top 5 bulan ini</p>
          </div>
          <a href="{{ route('dashboard.product.master') }}" class="text-sm font-medium text-sky-600 hover:text-sky-700">Lihat semua</a>
        </div>
        <div class="space-y-4">
          @forelse ($topProducts as $i => $tp)
            @php
              $maxQty = max(1, (int) ($topProducts->first()->qty_sold ?? 1));
              $pct = min(100, round(((int) $tp->qty_sold / $maxQty) * 100));
            @endphp
            <div>
              <div class="mb-1 flex items-center justify-between gap-3">
                <div class="min-w-0">
                  <p class="truncate text-sm font-medium text-gray-900">{{ $tp->product_name }}</p>
                  <p class="text-xs text-gray-500">{{ $tp->product_code ?? '-' }}</p>
                </div>
                <div class="text-right">
                  <p class="text-sm font-semibold text-gray-900">{{ number_format($tp->qty_sold, 0, ',', '.') }}</p>
                  <p class="text-xs text-gray-500">{{ format_rupiah($tp->total_sales) }}</p>
                </div>
              </div>
              <div class="h-2 w-full rounded-full bg-gray-100">
                <div class="h-2 rounded-full {{ $i === 0 ? 'bg-sky-500' : ($i === 1 ? 'bg-cyan-400' : 'bg-sky-200') }}" style="width: {{ $pct }}%"></div>
              </div>
            </div>
          @empty
            <div class="flex flex-col items-center justify-center py-10 text-center">
              <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                <x-fas-box-open class="h-6 w-6" />
              </div>
              <p class="text-sm font-medium text-gray-700">Belum ada penjualan</p>
              <p class="text-xs text-gray-500">Produk terlaris akan muncul di sini.</p>
            </div>
          @endforelse
        </div>
      </div>
    </div>
  @endif

  {{-- Recent orders --}}
  <div class="mb-6 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h2 class="text-lg font-semibold text-gray-900">Transaksi Terbaru</h2>
        <p class="text-sm text-gray-500">5 order terakhir yang selesai</p>
      </div>
      <a href="{{ route('dashboard.order.list') }}"
        class="inline-flex items-center justify-center rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
        Lihat semua order
      </a>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead>
          <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
            <th class="px-4 py-3">No Order</th>
            <th class="px-4 py-3">Waktu</th>
            <th class="px-4 py-3">Pelanggan</th>
            <th class="px-4 py-3">Pembayaran</th>
            <th class="px-4 py-3 text-right">Total</th>
            <th class="px-4 py-3 text-center">Status</th>
            <th class="px-4 py-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          @forelse ($recentOrders as $order)
            <tr class="hover:bg-gray-50">
              <td class="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">{{ $order->id_order ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-500">{{ $order->date_time }}</td>
              <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $order->Customer->name ?? 'Umum' }}</td>
              <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-500">{{ $order->payment_type ?? '-' }}</td>
              <td class="whitespace-nowrap px-4 py-3 text-right text-sm font-semibold text-gray-900">{{ format_rupiah($order->total_payment) }}</td>
              <td class="whitespace-nowrap px-4 py-3 text-center">
                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Selesai</span>
              </td>
              <td class="whitespace-nowrap px-4 py-3 text-center">
                <a href="{{ route('dashboard.order.detail', ['id' => $order->id]) }}"
                  class="inline-flex items-center rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-700 hover:bg-sky-100">
                  Detail
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada transaksi selesai.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if ($isOwner && $showCustomerSales)
    <div class="mb-6 grid grid-cols-1 gap-6">
      <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100">
        <div class="mb-4">
          <h2 class="text-lg font-semibold text-gray-900">Keuntungan per Pelanggan</h2>
          <p class="text-sm text-gray-500">Performa pelanggan bulan ini ({{ $monthLabel }})</p>
        </div>
        <div class="mb-6 h-72">
          <canvas id="chart_customer_sales"></canvas>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead>
              <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                <th class="px-4 py-3">Pelanggan</th>
                <th class="px-4 py-3 text-right">Jumlah Order</th>
                <th class="px-4 py-3 text-right">Total Penjualan</th>
                <th class="px-4 py-3 text-right">Total Keuntungan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              @forelse ($customerSales as $item)
                <tr class="hover:bg-gray-50">
                  <td class="whitespace-nowrap px-4 py-3 text-sm font-medium text-gray-900">{{ $item->customer_name }}</td>
                  <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700 text-right">{{ $item->total_orders }}</td>
                  <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700 text-right">{{ format_rupiah($item->total_sales) }}</td>
                  <td class="whitespace-nowrap px-4 py-3 text-sm font-semibold text-emerald-700 text-right">{{ format_rupiah($item->total_profit) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Belum ada data penjualan bulan ini.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif


@endsection

@push('script')
  <script src="{{ asset('assets/plugins/chart_js/chart.js') }}"></script>
  <script>
    @if ($isOwner)
      const ctx_penjualan = document.getElementById('chart_penjualan');
      if (ctx_penjualan) {
        const salesValues = {!! json_encode($result_chart_order_value) !!};
        const ctx = ctx_penjualan.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 320);
        gradient.addColorStop(0, 'rgba(14, 165, 233, 0.35)');
        gradient.addColorStop(1, 'rgba(14, 165, 233, 0.02)');

        new Chart(ctx_penjualan, {
          type: 'line',
          data: {
            labels: {!! json_encode($result_chart_order_label) !!},
            datasets: [{
              label: 'Penjualan',
              data: salesValues,
              borderColor: '#0ea5e9',
              backgroundColor: gradient,
              borderWidth: 2.5,
              pointRadius: 2,
              pointHoverRadius: 4,
              pointBackgroundColor: '#0ea5e9',
              fill: true,
              tension: 0.35
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
              y: {
                beginAtZero: true,
                grid: { color: 'rgba(148, 163, 184, 0.15)' },
                ticks: {
                  callback: function(value) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                  }
                }
              },
              x: {
                grid: { display: false }
              }
            },
            plugins: {
              legend: { display: false },
              tooltip: {
                callbacks: {
                  label: function(context) {
                    return ' Penjualan: Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y || 0);
                  }
                }
              }
            }
          }
        });
      }

      @if ($showCustomerSales)
        const ctxCustomerSales = document.getElementById('chart_customer_sales');
        if (ctxCustomerSales) {
          new Chart(ctxCustomerSales, {
            type: 'bar',
            data: {
              labels: {!! json_encode($customer_sales_labels) !!},
              datasets: [
                {
                  label: 'Penjualan',
                  data: {!! json_encode($customer_sales_values) !!},
                  borderWidth: 1,
                  borderRadius: 6,
                  backgroundColor: 'rgba(56, 189, 248, 0.45)',
                  borderColor: 'rgba(14, 165, 233, 1)'
                },
                {
                  label: 'Keuntungan',
                  data: {!! json_encode($customer_profit_values) !!},
                  borderWidth: 1,
                  borderRadius: 6,
                  backgroundColor: 'rgba(16, 185, 129, 0.55)',
                  borderColor: 'rgba(5, 150, 105, 1)'
                }
              ]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              scales: {
                y: {
                  beginAtZero: true,
                  grid: { color: 'rgba(148, 163, 184, 0.15)' },
                  ticks: {
                    callback: function(value) {
                      return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                    }
                  }
                },
                x: { grid: { display: false } }
              },
              plugins: {
                tooltip: {
                  callbacks: {
                    label: function(context) {
                      return ' ' + context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y || 0);
                    }
                  }
                }
              }
            }
          });
        }
      @endif
    @endif
  </script>
@endpush
