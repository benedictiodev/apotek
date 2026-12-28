@extends('layouts.index')

@section('main')
    <div class="">
        <div class="mb-4">
            <nav class="mb-5 flex" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 text-sm font-medium md:space-x-2">
                    <li class="inline-flex items-center">
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center text-gray-700 hover:text-primary-600">
                            Beranda
                        </a>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <x-fas-chevron-right class="h-3 w-3 text-gray-400" />
                            <span class="ml-1 text-gray-400 md:ml-2" aria-current="page">Pengaturan</span>
                        </div>
                    </li>
                </ol>
            </nav>
            <h1 class="text-xl font-semibold text-gray-900 sm:text-2xl mb-1">Pengaturan Company</h1>
            <p class="text-sm text-gray-500 mb-4">{{ $company->name }}</p>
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

        <div class="p-4 bg-white rounded-lg shadow-lg 2xl:col-span-2 sm:p-6">
            <form action="{{ route('dashboard.company.setting.update') }}" method="POST" id="form-company-setting">
                @csrf
                @method('PUT')

                <div class="space-y-6">
                    <div class="rounded-lg border border-gray-200 p-4">
                        <label for="is_auto_print" class="flex items-start gap-3 cursor-pointer">
                            <input type="hidden" name="is_auto_print" value="0">
                            <input type="checkbox" name="is_auto_print" value="1" id="is_auto_print"
                                class="mt-0.5 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                {{ old('is_auto_print', $setting->is_auto_print) ? 'checked' : '' }}>
                            <span>
                                <span class="block text-sm font-medium text-gray-900">Cetak Struk Otomatis (Auto Print)</span>
                                <span class="mt-1 block text-xs text-gray-500">
                                    Jika aktif, bagian Cetak Struk akan otomatis tercentang saat konfirmasi order.
                                    Jika tidak aktif, bagian Cetak Struk tidak akan tercentang.
                                </span>
                            </span>
                        </label>
                        @error('is_auto_print')
                            <p class="mt-2 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <button type="submit"
                            class="w-fit shadow-lg justify-center rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
                            Simpan Pengaturan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
