@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto w-full">

    {{-- Page header --}}
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Printer Settings</h1>
        <p class="text-sm text-gray-500 mt-1">Configure your default printer preferences for invoice printing.</p>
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
            </div>
            <div>
                <h2 class="text-sm font-bold text-gray-800">Default Printer Configuration</h2>
                <p class="text-xs text-gray-500 mt-0.5">These preferences apply when generating and printing invoices.</p>
            </div>
        </div>

        <form action="{{ route('settings.printer.update') }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            {{-- Printer Name --}}
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1.5">Printer Name</label>
                <input type="text"
                       id="name"
                       name="name"
                       value="{{ old('name', $settings['name']) }}"
                       placeholder="e.g. Epson TM-T20, HP LaserJet M404n"
                       class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors @error('name') border-red-400 @enderror">
                <p class="mt-1.5 text-xs text-gray-400">Enter the printer name exactly as it appears in your operating system's printer list. This is for reference only — the actual printer is selected from your browser's print dialog.</p>
            </div>

            {{-- Default Paper Size --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-3">Default Paper Size</label>
                <div class="space-y-2.5">
                    @php
                    $paperSizes = [
                        'a4'          => ['label' => 'A4',            'desc' => '210 × 297 mm — Standard document paper'],
                        'half_letter' => ['label' => 'Half Letter',   'desc' => '140 × 216 mm — Compact document format'],
                        '50mm'        => ['label' => '50mm Thermal',  'desc' => '50mm wide — Narrow thermal receipt printer'],
                        '80mm'        => ['label' => '80mm Thermal',  'desc' => '80mm wide — Standard thermal receipt printer'],
                        'custom'      => ['label' => 'Custom',        'desc' => 'Set paper size in Invoice Settings'],
                    ];
                    @endphp
                    @foreach($paperSizes as $value => $size)
                    <label class="flex items-start gap-3 p-3.5 rounded-lg border cursor-pointer transition-colors
                                  {{ $settings['paper_size'] === $value ? 'border-blue-400 bg-blue-50' : 'border-gray-200 hover:bg-gray-50' }}">
                        <input type="radio" name="paper_size" value="{{ $value }}"
                               {{ $settings['paper_size'] === $value ? 'checked' : '' }}
                               class="mt-0.5 text-blue-600 focus:ring-blue-500">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">{{ $size['label'] }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">{{ $size['desc'] }}</p>
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>

            {{-- Orientation --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-3">Orientation</label>
                <div class="flex gap-3">
                    <label class="flex items-center gap-3 flex-1 p-3.5 rounded-lg border cursor-pointer transition-colors
                                  {{ $settings['orientation'] === 'portrait' ? 'border-blue-400 bg-blue-50' : 'border-gray-200 hover:bg-gray-50' }}">
                        <input type="radio" name="orientation" value="portrait"
                               {{ $settings['orientation'] === 'portrait' ? 'checked' : '' }}
                               class="text-blue-600 focus:ring-blue-500">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Portrait</p>
                            <p class="text-xs text-gray-500 mt-0.5">Vertical (tall)</p>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 flex-1 p-3.5 rounded-lg border cursor-pointer transition-colors
                                  {{ $settings['orientation'] === 'landscape' ? 'border-blue-400 bg-blue-50' : 'border-gray-200 hover:bg-gray-50' }}">
                        <input type="radio" name="orientation" value="landscape"
                               {{ $settings['orientation'] === 'landscape' ? 'checked' : '' }}
                               class="text-blue-600 focus:ring-blue-500">
                        <div>
                            <p class="text-sm font-semibold text-gray-800">Landscape</p>
                            <p class="text-xs text-gray-500 mt-0.5">Horizontal (wide)</p>
                        </div>
                    </label>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-5 py-2.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-300 transition-colors">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
