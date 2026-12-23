@extends('layouts.index')

@section('main')
<div class="">
    <div class="mb-4">
      <nav class="mb-5 flex" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 text-sm font-medium md:space-x-2">
          <li class="inline-flex items-center">
            <a href="#"
              class="inline-flex items-center text-gray-700 hover:text-primary-600">
              Beranda
            </a>
          </li>
        </ol>
      </nav>
      <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl mb-4">Beranda</h1>
    </div>
  </div>

  <div>
    <div class="grid grid-col-1 sm:grid-cols-3 gap-4 mb-4">
      <div class="flex justify-between p-3 h-24 rounded-lg bg-orange-300 shadow-lg">
        <div class="flex flex-col justify-center items-center">
          <x-fas-database class="w-6 h-6 text-gray-500 transition duration-75 group-hover:text-gray-900" />
          <p class="text-base text-gray-500">Total Produk Kategori</p>
        </div>
        <div class="flex justify-end items-center">
          <p class="text-2xl font-bold text-gray-500">{{ $category ? $category : 0 }}</p>
        </div>
      </div>
      <div class="flex justify-between p-3 h-24 rounded-lg bg-gray-300 shadow-lg">
        <div class="flex flex-col justify-center items-center">
          <x-fas-database class="w-6 h-6 text-gray-500 transition duration-75 group-hover:text-gray-900" />
          <p class="text-base text-gray-500">Total Produk</p>
        </div>
        <div class="flex justify-end items-center">
          <p class="text-2xl font-bold text-gray-500">{{ $product ? $product : 0 }}</p>
        </div>
      </div>
      <div class="flex justify-between p-3 h-24 rounded-lg bg-green-300 shadow-lg">
        <div class="flex flex-col justify-center items-center">
          <x-fas-money-bill class="w-6 h-6 text-gray-500 transition duration-75 group-hover:text-gray-900" />
          <p class="text-base text-gray-500">Total Tipe Dana</p>
        </div>
        <div class="flex justify-center items-center">
          <p class="text-2xl font-bold text-gray-500">{{ $fund_master ? $fund_master : 0 }}</p>
        </div>
      </div>
    </div>
    @if (Auth::user()->is_owner)
      <div class="grid grid-col-1 sm:grid-cols-3 gap-4 mb-4">
        <div class="flex justify-between p-3 h-24 rounded-lg bg-green-200 shadow-lg">
          <div class="flex flex-col justify-center items-center">
            <x-fas-cart-shopping class="w-6 h-6 text-gray-500 transition duration-75 group-hover:text-gray-900" />
            <p class="text-base text-gray-500">Penjualan Hari Ini</p>
          </div>
          <div class="flex justify-end items-center">
            <p class="text-2xl font-bold text-gray-500">{{ $order_date_now ? format_rupiah($order_date_now) : 0 }}</p>
          </div>
        </div>
        <div class="flex justify-between p-3 h-24 rounded-lg bg-yellow-200 shadow-lg">
          <div class="flex flex-col justify-center items-center">
            <x-fas-money-bill class="w-6 h-6 text-gray-500 transition duration-75 group-hover:text-gray-900" />
            <p class="text-base text-gray-500">Penjualan Bulan Ini</p>
          </div>
          <div class="flex justify-end items-center">
            <p class="text-2xl font-bold text-gray-500">{{ $order_month_now ? format_rupiah($order_month_now) : 0 }}</p>
          </div>
        </div>
        <div class="flex justify-between p-3 h-24 rounded-lg bg-sky-200 shadow-lg">
          <div class="flex flex-col justify-center items-center">
            <x-fas-cart-shopping class="w-6 h-6 text-gray-500 transition duration-75 group-hover:text-gray-900" />
            <p class="text-base text-gray-500">Produk Terjual Bulan Ini</p>
          </div>
          <div class="flex justify-center items-center">
            <p class="text-2xl font-bold text-gray-500">{{ $order_item ? $order_item : 0 }}</p>
          </div>
        </div>
      </div>
      <div class="grid grid-cols-1 gap-4 mb-4">
        <div class="overflow-x-auto flex justify-center p-3 rounded-lg bg-white shadow-lg">
          <canvas id="chart_penjualan"></canvas>
        </div>
      </div>

      @if ($showCustomerSales)
        <div class="grid grid-cols-1 gap-4 mb-4">
          <div class="p-4 rounded-lg bg-white shadow-lg">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Penjualan & Keuntungan per Pelanggan (Bulan Ini)</h2>
            <div class="overflow-x-auto mb-6">
              <canvas id="chart_customer_sales"></canvas>
            </div>
            <div class="overflow-x-auto">
              <table class="min-w-full table-fixed divide-y divide-gray-200">
                <thead class="bg-sky-300">
                  <tr>
                    <th scope="col" class="p-4 text-left text-base font-bold uppercase text-white">Pelanggan</th>
                    <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">Jumlah Order</th>
                    <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">Total Penjualan</th>
                    <th scope="col" class="p-4 text-right text-base font-bold uppercase text-white">Total Keuntungan</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                  @forelse ($customerSales as $item)
                    <tr class="hover:bg-gray-100">
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900">{{ $item->customer_name }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900 text-right">{{ $item->total_orders }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900 text-right">{{ format_rupiah($item->total_sales) }}</td>
                      <td class="whitespace-nowrap p-4 text-sm font-normal text-gray-900 text-right">{{ format_rupiah($item->total_profit) }}</td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="4" class="text-center text-base font-light p-4">Belum ada data penjualan bulan ini.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      @endif
    @endif
  </div>
@endsection

@push('script')
  <script src="{{ asset('assets/plugins/chart_js/chart.js')}}"></script>
  <script>
    const ctx_penjualan = document.getElementById('chart_penjualan');
    new Chart(ctx_penjualan, {
      type: 'bar',
      data: {
        labels: {!! json_encode($result_chart_order_label) !!},
        datasets: [{
          label: 'Penjualan',
          data: {!! json_encode($result_chart_order_value) !!},
          borderWidth: 1
        }]
      },
      options: {
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              stepSize: 50000
            }
          }
        },
        plugins: {
          title: {
            display: true,
            text: `Grafik penjualan periode {!! Carbon\Carbon::now()->format('Y-m') !!}`,
          }
        }
      }
    });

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
                borderWidth: 1
              },
              {
                label: 'Keuntungan',
                data: {!! json_encode($customer_profit_values) !!},
                borderWidth: 1
              }
            ]
          },
          options: {
            responsive: true,
            scales: {
              y: {
                beginAtZero: true
              }
            },
            plugins: {
              title: {
                display: true,
                text: `Penjualan & Keuntungan per Pelanggan ({!! Carbon\Carbon::now()->format('Y-m') !!})`,
              }
            }
          }
        });
      }
    @endif
  </script>
@endpush