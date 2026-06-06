@extends('layouts.app')

@section('content')
@php
    $initialSettings = [
        'paper_size'         => old('paper_size', $settings['paper_size']),
        'paper_width'        => old('paper_width', $settings['paper_width']),
        'paper_height'       => old('paper_height', $settings['paper_height']),
        'show_logo'          => old('show_logo', $settings['show_logo']),
        'logo_path'          => $settings['logo_path'],
        'header_text'        => old('header_text', $settings['header_text']),
        'footer_text'        => old('footer_text', $settings['footer_text']),
        'show_header'        => old('show_header', $settings['show_header']),
        'show_footer'        => old('show_footer', $settings['show_footer']),
        'show_customer_info' => old('show_customer_info', $settings['show_customer_info']),
        'show_item_code'           => old('show_item_code', $settings['show_item_code']),
        'show_product_description' => old('show_product_description', $settings['show_product_description']),
    ];
@endphp

<div x-data="invoiceSettingsData(@js($initialSettings))" class="w-full">

    {{-- Page header --}}
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Invoice Settings</h1>
        <p class="text-sm text-gray-500 mt-1">Configure paper size, logo, header, footer, and visible elements for printed invoices.</p>
    </div>

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Two-column layout --}}
    <div class="flex flex-col xl:flex-row gap-6 items-start">

        {{-- ── LEFT: Settings form ────────────────────────────────────────── --}}
        <div class="w-full xl:max-w-[52%] space-y-5 min-w-0">

            {{-- Main settings form --}}
            <form id="invoice-settings-form"
                  action="{{ route('settings.invoice.update') }}"
                  method="POST">
                @csrf
                @method('PUT')

                {{-- Card: Paper Size --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-5">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-blue-50 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-800">Paper Size</h2>
                            <p class="text-xs text-gray-500 mt-0.5">Sets the page dimensions for the printed PDF invoice.</p>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="mb-4">
                            <label for="paper_size" class="block text-sm font-medium text-gray-700 mb-1.5">Size</label>
                            <select id="paper_size"
                                    name="paper_size"
                                    x-model="paperSize"
                                    @change="onPaperSizeChange()"
                                    class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                <option value="a4">A4 — 210 × 297 mm</option>
                                <option value="half_letter">Half Letter — 140 × 216 mm</option>
                                <option value="50mm">50mm Thermal Roll</option>
                                <option value="80mm">80mm Thermal Roll</option>
                                <option value="custom">Custom</option>
                            </select>
                        </div>

                        {{-- Custom size fields --}}
                        <div x-show="paperSize === 'custom'" x-cloak class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="paper_width" class="block text-sm font-medium text-gray-700 mb-1.5">Width (mm)</label>
                                <input type="number"
                                       id="paper_width"
                                       name="paper_width"
                                       x-model="paperWidth"
                                       min="20"
                                       max="500"
                                       class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                            </div>
                            <div>
                                <label for="paper_height" class="block text-sm font-medium text-gray-700 mb-1.5">Height (mm)</label>
                                <input type="number"
                                       id="paper_height"
                                       name="paper_height"
                                       x-model="paperHeight"
                                       min="20"
                                       max="1000"
                                       class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card: Header --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-5">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-indigo-50 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h10"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-800">Bill Header</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Shop name, address, phone — appears at the top of the invoice.</p>
                            </div>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer shrink-0">
                            <input type="hidden" name="show_header" value="0">
                            <input type="checkbox"
                                   name="show_header"
                                   value="1"
                                   x-model="showHeader"
                                   class="rounded text-blue-600 focus:ring-blue-500">
                            <span class="text-xs font-medium text-gray-600">Show</span>
                        </label>
                    </div>
                    <div class="p-6">
                        <textarea name="header_text"
                                  x-model="headerText"
                                  :readonly="!showHeader"
                                  rows="4"
                                  placeholder="My Shop Name&#10;123 Main Street, Colombo&#10;Tel: +94 11 234 5678"
                                  :class="showHeader ? '' : 'bg-gray-50 text-gray-500'"
                                  class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors resize-none"></textarea>
                        <p class="mt-1.5 text-xs text-gray-400">Each line appears on its own line in the printed header.</p>
                    </div>
                </div>

                {{-- Card: Footer --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-5">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-purple-50 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 18h16M4 14h16M4 10h10"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-gray-800">Bill Footer</h2>
                                <p class="text-xs text-gray-500 mt-0.5">Thank-you message or return policy — appears at the bottom.</p>
                            </div>
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer shrink-0">
                            <input type="hidden" name="show_footer" value="0">
                            <input type="checkbox"
                                   name="show_footer"
                                   value="1"
                                   x-model="showFooter"
                                   class="rounded text-blue-600 focus:ring-blue-500">
                            <span class="text-xs font-medium text-gray-600">Show</span>
                        </label>
                    </div>
                    <div class="p-6">
                        <textarea name="footer_text"
                                  x-model="footerText"
                                  :readonly="!showFooter"
                                  rows="3"
                                  placeholder="Thank you for shopping with us!&#10;No refunds after 7 days."
                                  :class="showFooter ? '' : 'bg-gray-50 text-gray-500'"
                                  class="w-full px-3.5 py-2.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors resize-none"></textarea>
                    </div>
                </div>

                {{-- Card: Element Visibility --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-5">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-green-50 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-800">Visible Elements</h2>
                            <p class="text-xs text-gray-500 mt-0.5">Choose which sections appear on the printed invoice.</p>
                        </div>
                    </div>
                    <div class="divide-y divide-gray-100">
                        {{-- Show Logo --}}
                        <label class="flex items-center justify-between px-6 py-4 cursor-pointer hover:bg-gray-50 transition-colors">
                            <div>
                                <p class="text-sm font-medium text-gray-800">Shop Logo</p>
                                <p class="text-xs text-gray-500 mt-0.5">Display the uploaded logo at the top of the invoice.</p>
                            </div>
                            <input type="hidden" name="show_logo" value="0">
                            <input type="checkbox"
                                   name="show_logo"
                                   value="1"
                                   x-model="showLogo"
                                   class="rounded text-blue-600 focus:ring-blue-500 ml-4 shrink-0">
                        </label>
                        {{-- Show Customer Info --}}
                        <label class="flex items-center justify-between px-6 py-4 cursor-pointer hover:bg-gray-50 transition-colors">
                            <div>
                                <p class="text-sm font-medium text-gray-800">Customer Information</p>
                                <p class="text-xs text-gray-500 mt-0.5">Show customer name, contact, and address on the invoice.</p>
                            </div>
                            <input type="hidden" name="show_customer_info" value="0">
                            <input type="checkbox"
                                   name="show_customer_info"
                                   value="1"
                                   x-model="showCustomerInfo"
                                   class="rounded text-blue-600 focus:ring-blue-500 ml-4 shrink-0">
                        </label>
                        {{-- Show Item Code --}}
                        <label class="flex items-center justify-between px-6 py-4 cursor-pointer hover:bg-gray-50 transition-colors">
                            <div>
                                <p class="text-sm font-medium text-gray-800">Item Barcode / SKU</p>
                                <p class="text-xs text-gray-500 mt-0.5">Include product barcode or code column in the items table.</p>
                            </div>
                            <input type="hidden" name="show_item_code" value="0">
                            <input type="checkbox"
                                   name="show_item_code"
                                   value="1"
                                   x-model="showItemCode"
                                   class="rounded text-blue-600 focus:ring-blue-500 ml-4 shrink-0">
                        </label>
                        {{-- Show Product Description --}}
                        <label class="flex items-center justify-between px-6 py-4 cursor-pointer hover:bg-gray-50 transition-colors">
                            <div>
                                <p class="text-sm font-medium text-gray-800">Product Description</p>
                                <p class="text-xs text-gray-500 mt-0.5">Show product description in small text below the product name on the invoice.</p>
                            </div>
                            <input type="hidden" name="show_product_description" value="0">
                            <input type="checkbox"
                                   name="show_product_description"
                                   value="1"
                                   x-model="showProductDescription"
                                   class="rounded text-blue-600 focus:ring-blue-500 ml-4 shrink-0">
                        </label>
                    </div>
                </div>

            </form>

            {{-- Card: Logo Upload (separate form — multipart) --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-5">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-orange-50 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-800">Shop Logo</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Upload your shop logo to appear on printed invoices. JPG, PNG or WebP, max 2MB.</p>
                    </div>
                </div>
                <div class="p-6">
                    @if($logoUrl)
                    {{-- Current logo --}}
                    <div class="mb-5">
                        <p class="text-xs font-medium text-gray-600 mb-2">Current logo</p>
                        <div class="flex items-center gap-4">
                            <div class="w-32 h-20 border border-gray-200 rounded-lg bg-gray-50 flex items-center justify-center overflow-hidden">
                                <img src="{{ $logoUrl }}" alt="Invoice logo" class="max-h-full max-w-full object-contain p-2">
                            </div>
                            <form action="{{ route('settings.invoice.logo.delete') }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        onclick="return confirm('Remove the logo?')"
                                        class="px-3 py-1.5 text-xs font-medium text-red-600 border border-red-300 rounded-lg hover:bg-red-50 transition-colors">
                                    Remove Logo
                                </button>
                            </form>
                        </div>
                    </div>
                    <p class="text-xs font-medium text-gray-600 mb-2">Replace logo</p>
                    @else
                    <p class="text-xs font-medium text-gray-600 mb-2">Upload logo</p>
                    @endif

                    <form action="{{ route('settings.invoice.logo.upload') }}"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf
                        <div class="flex items-center gap-3">
                            <input type="file"
                                   name="logo"
                                   accept="image/jpeg,image/png,image/webp"
                                   class="flex-1 text-sm text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-gray-300 file:text-xs file:font-medium file:bg-white file:text-gray-700 hover:file:bg-gray-50 file:cursor-pointer">
                            <button type="submit"
                                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                                Upload
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Save button for main form --}}
            <div class="flex justify-end pb-6">
                <button type="submit"
                        form="invoice-settings-form"
                        class="px-6 py-2.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-300 transition-colors">
                    Save Invoice Settings
                </button>
            </div>

        </div>

        {{-- ── RIGHT: Live preview ─────────────────────────────────────────── --}}
        <div class="w-full xl:flex-1 xl:sticky xl:top-6 min-w-0">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-gray-800">Live Preview</h3>
                    <span class="text-xs text-gray-400" x-text="`${currentWidthMm} × ${currentHeightMm} mm`"></span>
                </div>

                {{-- Preview wrapper: fixed width, dynamic height --}}
                <div class="overflow-hidden rounded border border-gray-200 bg-gray-100 mx-auto"
                     :style="`width: ${previewContainerWidth}px; height: ${previewScaledHeight}px;`">

                    {{-- Natural-size inner div, scaled down --}}
                    <div class="bg-white origin-top-left"
                         :style="`width: ${previewNaturalWidth}px; height: ${previewNaturalHeight}px; transform: scale(${previewScale}); transform-origin: top left; padding: 14px; box-sizing: border-box; overflow: hidden;`">

                        {{-- Logo --}}
                        <div x-show="showLogo && hasLogo" class="text-center mb-2">
                            @if($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo" style="max-height: 44px; max-width: 100%; object-fit: contain; display: inline-block;">
                            @endif
                        </div>

                        {{-- Header --}}
                        <div x-show="showHeader"
                             class="text-center mb-2 pb-2"
                             style="border-bottom: 1px solid #e5e7eb; font-size: 9px; color: #6b7280; white-space: pre-line; line-height: 1.5;"
                             x-text="headerText || 'My Shop Name\n123 Main Street\nTel: +94 11 234 5678'"></div>

                        {{-- Invoice meta --}}
                        <div class="mb-2" style="font-size: 10px;">
                            <div style="font-size: 12px; font-weight: 700; color: #111827;">INVOICE</div>
                            <div style="color: #6b7280; margin-top: 2px;"># INV-0001 &nbsp;·&nbsp; {{ now()->format('d M Y') }}</div>
                        </div>

                        {{-- Customer info --}}
                        <div x-show="showCustomerInfo"
                             class="mb-2 p-1.5 rounded"
                             style="border: 1px solid #e5e7eb; font-size: 8.5px; color: #374151; line-height: 1.6;">
                            <div style="font-weight: 600;">John Doe</div>
                            <div>+94 77 000 0000</div>
                            <div>123 Sample Street</div>
                        </div>

                        {{-- Items table --}}
                        <table style="width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 8px;">
                            <thead>
                                <tr style="border-bottom: 1px solid #d1d5db;">
                                    <th x-show="showItemCode" style="text-align: left; padding: 2px 3px; color: #9ca3af; font-size: 7px; text-transform: uppercase;">Code</th>
                                    <th style="text-align: left; padding: 2px 3px; color: #9ca3af; font-size: 7px; text-transform: uppercase;">Item</th>
                                    <th style="text-align: right; padding: 2px 3px; color: #9ca3af; font-size: 7px; text-transform: uppercase;">Qty</th>
                                    <th style="text-align: right; padding: 2px 3px; color: #9ca3af; font-size: 7px; text-transform: uppercase;">Price</th>
                                    <th style="text-align: right; padding: 2px 3px; color: #9ca3af; font-size: 7px; text-transform: uppercase;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td x-show="showItemCode" style="padding: 2.5px 3px; color: #6b7280;">SKU001</td>
                                    <td style="padding: 2.5px 3px; color: #1f2937;">Sample Product<span x-show="showProductDescription" style="display:block; font-size:7px; color:#9ca3af;">A brief product description</span></td>
                                    <td style="text-align: right; padding: 2.5px 3px; color: #1f2937;">2</td>
                                    <td style="text-align: right; padding: 2.5px 3px; color: #1f2937;">500.00</td>
                                    <td style="text-align: right; padding: 2.5px 3px; color: #1f2937;">1,000.00</td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td x-show="showItemCode" style="padding: 2.5px 3px; color: #6b7280;">SKU002</td>
                                    <td style="padding: 2.5px 3px; color: #1f2937;">Another Item</td>
                                    <td style="text-align: right; padding: 2.5px 3px; color: #1f2937;">1</td>
                                    <td style="text-align: right; padding: 2.5px 3px; color: #1f2937;">750.00</td>
                                    <td style="text-align: right; padding: 2.5px 3px; color: #1f2937;">750.00</td>
                                </tr>
                            </tbody>
                        </table>

                        {{-- Totals --}}
                        <table style="width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 8.5px;">
                            <tr>
                                <td style="padding: 1.5px 3px; color: #6b7280;">Subtotal</td>
                                <td style="text-align: right; padding: 1.5px 3px; color: #374151;">Rs. 1,750.00</td>
                            </tr>
                            <tr style="border-top: 1.5px solid #374151; font-weight: 700;">
                                <td style="padding: 3px 3px 1px; color: #111827;">TOTAL</td>
                                <td style="text-align: right; padding: 3px 3px 1px; color: #111827;">Rs. 1,750.00</td>
                            </tr>
                        </table>

                        {{-- Footer --}}
                        <div x-show="showFooter"
                             class="text-center pt-1.5"
                             style="border-top: 1px solid #e5e7eb; font-size: 7.5px; color: #9ca3af; white-space: pre-line; line-height: 1.5;"
                             x-text="footerText || 'Thank you for shopping with us!'"></div>

                    </div>
                </div>

                <p class="text-xs text-gray-400 text-center mt-3">Preview is scaled for display. Actual print dimensions depend on paper size.</p>
            </div>
        </div>

    </div>
</div>

<style>
    [x-cloak] { display: none !important; }
</style>

<script>
function invoiceSettingsData(initial) {
    const PAPER_SIZES = {
        'a4':          { width: 210,  height: 297 },
        'half_letter': { width: 140,  height: 216 },
        '50mm':        { width: 50,   height: 200 },
        '80mm':        { width: 80,   height: 200 },
        'custom':      null,
    };

    // 1mm = 3.7795px at 96 DPI
    const MM_TO_PX = 3.7795;
    const CONTAINER_WIDTH = 280;
    const toBool = (value, fallback = false) => {
        if (typeof value === 'boolean') return value;
        if (typeof value === 'number') return value === 1;
        if (typeof value === 'string') {
            const normalized = value.trim().toLowerCase();
            return ['1', 'true', 'yes', 'on'].includes(normalized);
        }
        return fallback;
    };
    const toText = (value) => (value ?? '').toString();

    return {
        paperSize:        initial.paper_size || 'a4',
        paperWidth:       toText(initial.paper_width || 210),
        paperHeight:      toText(initial.paper_height || 297),
        showLogo:         toBool(initial.show_logo),
        headerText:       toText(initial.header_text),
        footerText:       toText(initial.footer_text),
        showHeader:       toBool(initial.show_header, true),
        showFooter:       toBool(initial.show_footer, true),
        showCustomerInfo: toBool(initial.show_customer_info, true),
        showItemCode:             toBool(initial.show_item_code),
        showProductDescription:   toBool(initial.show_product_description),
        hasLogo:          toText(initial.logo_path) !== '',

        get currentWidthMm() {
            if (this.paperSize === 'custom') {
                return parseFloat(this.paperWidth) || 210;
            }
            return PAPER_SIZES[this.paperSize]?.width ?? 210;
        },
        get currentHeightMm() {
            if (this.paperSize === 'custom') {
                return parseFloat(this.paperHeight) || 297;
            }
            return PAPER_SIZES[this.paperSize]?.height ?? 297;
        },
        get previewContainerWidth() {
            return CONTAINER_WIDTH;
        },
        get previewScale() {
            const naturalW = this.currentWidthMm * MM_TO_PX;
            return CONTAINER_WIDTH / naturalW;
        },
        get previewNaturalWidth() {
            return Math.round(this.currentWidthMm * MM_TO_PX);
        },
        get previewNaturalHeight() {
            return Math.round(this.currentHeightMm * MM_TO_PX);
        },
        get previewScaledHeight() {
            return Math.round(this.previewNaturalHeight * this.previewScale);
        },

        onPaperSizeChange() {
            const dims = PAPER_SIZES[this.paperSize];
            if (dims) {
                this.paperWidth  = String(dims.width);
                this.paperHeight = String(dims.height);
            }
        },
    };
}
</script>
@endsection
