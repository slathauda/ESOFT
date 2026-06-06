@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto w-full">

    {{-- Page header --}}
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Barcode Settings</h1>
        <p class="text-sm text-gray-500 mt-1">Choose the barcode standard used when generating product barcodes.</p>
    </div>

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Settings Card --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-blue-50 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-sm font-bold text-gray-800">Barcode Standard</h2>
                <p class="text-xs text-gray-500 mt-0.5">This setting applies to barcode previews and downloads on product pages.</p>
            </div>
        </div>

        <form action="{{ route('settings.barcode.update') }}" method="POST" class="p-6">
            @csrf
            @method('PUT')

            <div class="space-y-3 mb-6">

                @php
                $types = [
                    'CODE128' => ['label' => 'CODE128', 'desc' => 'Most versatile — supports letters, numbers and symbols. Recommended default.'],
                    'EAN13'   => ['label' => 'EAN-13',  'desc' => '13-digit international retail standard (ISBN, GTIN).'],
                    'EAN8'    => ['label' => 'EAN-8',   'desc' => '8-digit compact version of EAN for small packages.'],
                    'CODE39'  => ['label' => 'CODE39',  'desc' => 'Alphanumeric, widely supported by legacy scanners.'],
                    'UPC'     => ['label' => 'UPC-A',   'desc' => '12-digit North American retail standard.'],
                ];
                @endphp

                @foreach($types as $value => $type)
                <label class="flex items-start gap-3 p-4 rounded-lg border cursor-pointer transition-colors
                              {{ $barcodeType === $value ? 'border-blue-400 bg-blue-50' : 'border-gray-200 hover:bg-gray-50' }}">
                    <input type="radio" name="barcode_type" value="{{ $value }}"
                           {{ $barcodeType === $value ? 'checked' : '' }}
                           class="mt-0.5 text-blue-600 focus:ring-blue-500">
                    <div>
                        <p class="text-sm font-semibold text-gray-800">{{ $type['label'] }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $type['desc'] }}</p>
                    </div>
                </label>
                @endforeach

            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-300 transition-colors">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
