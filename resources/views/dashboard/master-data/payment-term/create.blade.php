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
              <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Master Data</span>
            </div>
          </li>
          <li>
            <div class="flex items-center">
              <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
              <a href="{{ route('dashboard.master-data.payment-term') }}" class="ml-1 text-gray-700 hover:text-primary-600 md:ml-2" aria-current="page">
                Tempo Pembayaran</a>
            </div>
          </li>
        </ol>
      </nav>
      <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl mb-4">Tambahkan Tempo Pembayaran</h1>
      <a href="{{ route('dashboard.master-data.payment-term') }}"
        class="w-fit shadow-lg justify-center rounded-lg bg-slate-400 px-5 py-1.5 text-center text-sm font-medium text-white hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-300">
        Kembali
      </a>
    </div>

    <div class="p-4 bg-white rounded-lg shadow-lg 2xl:col-span-2 sm:p-6">
      <div class="mb-4">
        @if ($errors->any())
          <div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif
        <form action="{{ route('dashboard.master-data.payment-term.store') }}" method="POST">
          @csrf
          <div class="space-y-4">
            <div>
              <label for="name" class="mb-2 block text-sm font-medium text-gray-900">Nama Pilihan Tempo</label>
              <input type="text" name="name" id="name" value="{{ old('name') }}"
                class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                placeholder="Contoh: 2 Minggu, 1 Bulan, Net 45" required>
            </div>
            <div class="flex gap-4">
              <div class="w-1/3">
                <label for="value" class="mb-2 block text-sm font-medium text-gray-900">Nilai Durasi</label>
                <input type="number" name="value" id="value" min="1" value="{{ old('value') }}"
                  class="block w-full rounded-lg border border-gray-300 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600"
                  placeholder="Contoh: 2" required>
              </div>
              <div class="w-2/3">
                <label for="unit" class="mb-2 block text-sm font-medium text-gray-900">Satuan Waktu</label>
                <select name="unit" id="unit" required
                  class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600">
                  @foreach ($units as $key => $label)
                    <option value="{{ $key }}" @selected(old('unit') === $key)>{{ $label }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <p class="text-xs text-gray-500">
              Tanggal jatuh tempo dihitung dari tanggal order ditambah durasi ini. Contoh: Nilai <b>2</b>, Satuan <b>Minggu</b> berarti jatuh tempo 14 hari setelah order dibuat.
            </p>

            <button type="submit"
              class="w-fit shadow-lg justify-center rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
              Tambahkan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
