@extends('layouts.index')

@section('main')
    @php
        $paid = (int) $order->payment;
        $total = (int) $order->total_payment;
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
                            <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Daftar Order Kredit</span>
                        </div>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
                            <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Pelunasan Order</span>
                        </div>
                    </li>
                </ol>
            </nav>
            <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl">Pelunasan Order Kredit</h1>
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

        <div class="mb-8 p-4 bg-white rounded-lg shadow-lg sm:p-6">
            <div class="mb-6">
                <a href="{{ route('dashboard.order.credit') }}"
                    class="w-fit inline-flex items-center rounded-lg bg-slate-400 px-5 py-2 text-center text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-300">
                    Kembali
                </a>
            </div>

            <dl class="mb-6 grid grid-cols-1 gap-3 rounded-lg bg-gray-50 p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-gray-500">Order ID</dt>
                    <dd class="font-semibold text-gray-900">{{ $order->id_order }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Pelanggan</dt>
                    <dd class="font-semibold text-gray-900">{{ $order->Customer?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Total Tagihan</dt>
                    <dd class="font-semibold text-gray-900">{{ format_rupiah($total) }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Sudah Dibayar (termasuk DP)</dt>
                    <dd class="font-semibold text-gray-900">{{ format_rupiah($paid) }}</dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-gray-500">Sisa Tagihan</dt>
                    <dd class="text-lg font-bold text-amber-700">{{ format_rupiah($remaining) }}</dd>
                </div>
            </dl>

            <form action="{{ route('dashboard.order.settle.store', ['id' => $order->id]) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="payment_amount" class="mb-2 block text-sm font-medium text-gray-900">
                            Nominal Pembayaran <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="payment_amount" name="payment_amount" required
                            value="{{ old('payment_amount', number_format($remaining, 0, ',', '.')) }}"
                            onkeyup="keyup_rupiah(this)"
                            placeholder="Nominal pembayaran"
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                        <p class="mt-1 text-xs text-gray-500">
                            Isi nominal sisa tagihan untuk menyelesaikan order, atau lebih kecil untuk pembayaran sebagian.
                        </p>
                        @error('payment_amount')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="payment_method" class="mb-2 block text-sm font-medium text-gray-900">
                            Tipe Pembayaran <span class="text-red-500">*</span>
                        </label>
                        <select id="payment_method" name="payment_method" required
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                            <option disabled {{ old('payment_method') ? '' : 'selected' }} value="">Pilih Tipe Pembayaran</option>
                            @foreach ($paymentMethods as $item)
                                <option value="{{ $item->name }}" {{ old('payment_method') == $item->name ? 'selected' : '' }}>
                                    {{ $item->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('payment_method')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="pt-2">
                    <button type="submit"
                        class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
                        Catat Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
