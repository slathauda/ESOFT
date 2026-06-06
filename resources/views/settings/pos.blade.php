@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto w-full">

    {{-- Page header --}}
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">POS Settings</h1>
        <p class="text-sm text-gray-500 mt-1">Configure document number prefixes, stock valuation method, and printing behaviour.</p>
    </div>

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('settings.pos.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Card 1: Number Prefixes --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

            <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-indigo-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-800">Document Number Prefixes</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Set the prefix used when generating document numbers. Changes apply to new documents only.</p>
                </div>
            </div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">

                {{-- Invoice Number Prefix --}}
                <div>
                    <label for="invoice_number_prefix" class="block text-sm font-medium text-gray-700 mb-1.5">Invoice Number Prefix</label>
                    <input type="text"
                           id="invoice_number_prefix"
                           name="invoice_number_prefix"
                           value="{{ old('invoice_number_prefix', $settings['invoice_number_prefix']) }}"
                           placeholder="e.g. INV-"
                           maxlength="20"
                           class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors @error('invoice_number_prefix') border-red-400 @enderror">
                    <p class="mt-1 text-xs text-gray-400">Example: <span class="font-mono">{{ old('invoice_number_prefix', $settings['invoice_number_prefix']) }}0001</span></p>
                </div>

                {{-- Purchase Order Prefix --}}
                <div>
                    <label for="purchase_order_prefix" class="block text-sm font-medium text-gray-700 mb-1.5">Purchase Order Prefix</label>
                    <input type="text"
                           id="purchase_order_prefix"
                           name="purchase_order_prefix"
                           value="{{ old('purchase_order_prefix', $settings['purchase_order_prefix']) }}"
                           placeholder="e.g. PO-"
                           maxlength="20"
                           class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors @error('purchase_order_prefix') border-red-400 @enderror">
                    <p class="mt-1 text-xs text-gray-400">Example: <span class="font-mono">{{ old('purchase_order_prefix', $settings['purchase_order_prefix']) }}0001</span></p>
                </div>

                {{-- Sales Return Prefix --}}
                <div>
                    <label for="sales_return_prefix" class="block text-sm font-medium text-gray-700 mb-1.5">Sales Return Prefix</label>
                    <input type="text"
                           id="sales_return_prefix"
                           name="sales_return_prefix"
                           value="{{ old('sales_return_prefix', $settings['sales_return_prefix']) }}"
                           placeholder="e.g. RET-"
                           maxlength="20"
                           class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors @error('sales_return_prefix') border-red-400 @enderror">
                    <p class="mt-1 text-xs text-gray-400">Example: <span class="font-mono">{{ old('sales_return_prefix', $settings['sales_return_prefix']) }}0001</span></p>
                </div>

                {{-- GRN Prefix --}}
                <div>
                    <label for="grn_prefix" class="block text-sm font-medium text-gray-700 mb-1.5">GRN Prefix</label>
                    <input type="text"
                           id="grn_prefix"
                           name="grn_prefix"
                           value="{{ old('grn_prefix', $settings['grn_prefix']) }}"
                           placeholder="e.g. GRN-"
                           maxlength="20"
                           class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors @error('grn_prefix') border-red-400 @enderror">
                    <p class="mt-1 text-xs text-gray-400">Example: <span class="font-mono">{{ old('grn_prefix', $settings['grn_prefix']) }}0001</span></p>
                </div>

            </div>
        </div>

        {{-- Card 2: Stock Picking Type --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

            <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-amber-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-800">Stock Picking Method</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Determines which stock batch is consumed and shown first when selling products.</p>
                </div>
            </div>

            <div class="p-6 space-y-2.5">
                @php
                $pickingTypes = [
                    'fifo' => [
                        'label' => 'FIFO — First In, First Out',
                        'desc'  => 'Oldest batches are sold first. Recommended for perishables, food, and regulated goods.',
                    ],
                    'lifo' => [
                        'label' => 'LIFO — Last In, First Out',
                        'desc'  => 'Newest batches are sold first. Common in industries where latest-cost pricing is preferred.',
                    ],
                ];
                @endphp

                @foreach($pickingTypes as $value => $type)
                <label class="flex items-start gap-3 p-3.5 rounded-lg border cursor-pointer transition-colors
                              {{ $settings['stock_picking_type'] === $value ? 'border-blue-400 bg-blue-50' : 'border-gray-200 hover:bg-gray-50' }}">
                    <input type="radio" name="stock_picking_type" value="{{ $value }}"
                           {{ $settings['stock_picking_type'] === $value ? 'checked' : '' }}
                           class="mt-0.5 text-blue-600 focus:ring-blue-500">
                    <div>
                        <p class="text-sm font-semibold text-gray-800">{{ $type['label'] }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $type['desc'] }}</p>
                    </div>
                </label>
                @endforeach
            </div>
        </div>

        {{-- Card 3: Printing Behaviour --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

            <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-blue-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-800">Printing Behaviour</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Control how invoices are printed after creation. Uses your saved Printer &amp; Invoice layout settings.</p>
                </div>
            </div>

            <div class="p-6">
                <label class="flex items-center justify-between gap-4 cursor-pointer">
                    <div>
                        <p class="text-sm font-medium text-gray-800">Print Invoice Automatically</p>
                        <p class="text-xs text-gray-500 mt-0.5">Automatically open the invoice PDF for printing when a new invoice is created and paid. Uses the layout from Invoice Settings and the printer from Printer Settings.</p>
                    </div>
                    <div class="relative shrink-0">
                        <input type="hidden" name="print_invoice_automatically" value="0">
                        <input type="checkbox"
                               name="print_invoice_automatically"
                               value="1"
                               {{ $settings['print_invoice_automatically'] === '1' ? 'checked' : '' }}
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </div>
                </label>
            </div>
        </div>

        {{-- Card 4: POS Screen Layout --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">

            <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-violet-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-800">POS Screen Layout</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Choose the visual layout used when opening the POS screen.</p>
                </div>
            </div>

            <div class="p-6 space-y-2.5">
                @php
                $screenLayouts = [
                    'layout_01' => [
                        'label' => 'Layout 01 — Classic',
                        'desc'  => 'Standard POS layout with product search on the left and bill summary on the right.',
                    ],
                    'layout_02' => [
                        'label' => 'Layout 02 — Extended',
                        'desc'  => 'Two-panel layout with a product card grid and vertical category tabs on the right side.',
                    ],
                ];
                @endphp

                @foreach($screenLayouts as $value => $layout)
                <label class="flex items-start gap-3 p-3.5 rounded-lg border cursor-pointer transition-colors
                              {{ $settings['screen_layout'] === $value ? 'border-blue-400 bg-blue-50' : 'border-gray-200 hover:bg-gray-50' }}">
                    <input type="radio" name="screen_layout" value="{{ $value }}"
                           {{ $settings['screen_layout'] === $value ? 'checked' : '' }}
                           class="mt-0.5 text-blue-600 focus:ring-blue-500">
                    <div>
                        <p class="text-sm font-semibold text-gray-800">{{ $layout['label'] }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $layout['desc'] }}</p>
                    </div>
                </label>
                @endforeach
            </div>
        </div>

        {{-- Save Button --}}
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-300 transition-colors">
                Save Settings
            </button>
        </div>

    </form>
</div>
@endsection
