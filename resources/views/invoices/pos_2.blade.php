@extends('layouts.app')

@section('content')
@php
    $pickingLabel = strtoupper($stockPickingType ?? 'fifo');
@endphp
<div
    class="w-full"
    x-data="posInvoiceForm()"
    @keydown.window="handlePosShortcut($event)"
>
    <div class="lg:hidden bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-4 py-3 text-sm">
        POS screen is available on desktop screens only.
    </div>

    @if($autoPrintInvoiceId)
    @php
        $autoPrintUsePdf = ! $printerName && ! auth()->user()->isCashier();
        $autoPrintUrl = $autoPrintUsePdf
            ? route('invoices.print', ['invoice' => $autoPrintInvoiceId])
            : route('invoices.print.preview', ['invoice' => $autoPrintInvoiceId, 'return_to' => 'pos']);
    @endphp
    <div class="hidden lg:block mb-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        <span class="font-medium">Last invoice is ready to print.</span>
        <a href="{{ $autoPrintUrl }}" target="_blank" rel="noopener noreferrer" class="ml-2 font-semibold text-blue-700 underline hover:text-blue-900">
            Open invoice
        </a>
        <span class="text-blue-700/80">if the print window did not appear.</span>
    </div>
    <script>
        (function () {
            var url = @json($autoPrintUrl);
            function openPrintTarget() {
                var w = window.open(url, '_blank');
                if (w) { return; }
                window.location.assign(url);
            }
            window.addEventListener('DOMContentLoaded', function () {
                if (! window.confirm('Invoice created successfully. Do you want to print it now?')) { return; }
                openPrintTarget();
            });
        })();
    </script>
    @endif

    <div class="hidden lg:block">

        <div x-show="formError" x-transition class="mb-3 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" style="display:none;">
            <span x-text="formError"></span>
        </div>

        <form id="pos-invoice-form" action="{{ route('invoices.store') }}" method="POST" @submit.prevent="submitForm('draft')">
            @csrf
            <input type="hidden" name="from_pos" value="1">
            <input type="hidden" name="pay_immediately" x-bind:value="payImmediately ? '1' : '0'">
            <input type="hidden" name="customer_id" x-bind:value="customerId ?? ''">
            <input type="hidden" name="customer_name" x-bind:value="customerName">
            <input type="hidden" name="invoice_date" x-bind:value="invoiceDate">
            <input type="hidden" name="amount_received" x-bind:value="amountReceived">
            <input type="hidden" name="sale_note" x-bind:value="saleNote">
            <input type="hidden" name="payment_note" x-bind:value="paymentNote">

            {{-- TWO-PANEL LAYOUT --}}
            <div class="flex gap-0" style="height: calc(100vh - 1rem);">

                {{-- ══════════════ LEFT PANEL ══════════════ --}}
                <div class="w-2/5 shrink-0 flex flex-col bg-white border-r border-gray-200 shadow-xl overflow-hidden" style="height: 100%;">

                    {{-- Green Header --}}
                    <div class="bg-emerald-500 text-white text-center font-bold py-3 text-base tracking-widest shrink-0">
                        INWED POS
                    </div>

                    {{-- Customer Row --}}
                    <div class="px-3 py-2 border-b border-gray-100 flex items-center gap-1.5 shrink-0">
                        <div class="flex-1 min-w-0">
                            <button type="button" @click="customerModal.show = true"
                                class="w-full text-left rounded border border-gray-300 bg-gray-50 hover:bg-gray-100 px-2.5 py-1.5 text-sm text-gray-600 truncate">
                                <span x-show="!customerId">Walk-in Customer</span>
                                <span x-show="customerId" x-text="customerName" class="truncate"></span>
                            </button>
                        </div>
                        <button type="button" @click="customerModal.show = true" title="Customer info"
                            class="p-1.5 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </button>
                        @if(auth()->user() && !auth()->user()->isCashier())
                        <a href="{{ route('customers.create') }}" title="New customer"
                            class="p-1.5 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                        </a>
                        @endif
                    </div>

                    {{-- Search Row --}}
                    <div class="px-3 py-2 border-b border-gray-100 flex items-center gap-2 shrink-0">
                        <div class="flex-1 relative" @click.away="showProductResults = false">
                            <input type="text"
                                id="pos-product-search"
                                x-ref="productSearch"
                                x-model="productSearch"
                                @input.debounce.200ms="searchProducts()"
                                @focus="showProductResults = true"
                                @keydown.escape.stop="showProductResults = false; selectedSearchIndex = -1"
                                @keydown.arrow-down.prevent="navigateSearchResults(1)"
                                @keydown.arrow-up.prevent="navigateSearchResults(-1)"
                                @keydown.enter.prevent="addSelectedSearchResult()"
                                placeholder="Scan/Search product by name/code"
                                autocomplete="off"
                                class="w-full pl-3 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

                            <div x-show="showProductResults && productResults.length > 0"
                                class="absolute z-40 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-xl max-h-64 overflow-y-auto p-2"
                                style="display:none;">
                                <template x-for="(product, idx) in productResults" :key="product.id">
                                    <button type="button" @click="addProductToInvoice(product)"
                                        :class="selectedSearchIndex === idx ? 'w-full text-left border border-blue-500 ring-1 ring-blue-200 rounded-lg p-2 bg-blue-50' : 'w-full text-left border border-transparent rounded-lg p-2 hover:border-blue-200 hover:bg-blue-50'">
                                        <p class="font-semibold text-sm text-gray-800" x-text="product.name"></p>
                                        <div class="flex items-center justify-between mt-0.5">
                                            <span class="text-xs text-green-700 bg-green-50 px-1.5 py-0.5 rounded-full"><span x-text="product.available_stock"></span> in stock</span>
                                            <span class="text-sm font-bold text-gray-800" x-text="'Rs. ' + formatNum(product.selling_price)"></span>
                                        </div>
                                    </button>
                                </template>
                            </div>
                            <div x-show="showProductResults && productResults.length === 0 && productSearch.length > 0 && !searchLoading"
                                class="absolute z-40 mt-1 w-full bg-white text-center text-sm text-gray-500 border border-dashed border-gray-200 rounded-lg py-4 shadow-lg"
                                style="display:none;">
                                No products found for "<span x-text="productSearch"></span>"
                            </div>
                        </div>
                       
                    </div>

                    {{-- Items Table (scrollable) --}}
                    <div class="flex-1 overflow-y-auto min-h-0">

                        {{-- Discount type compact bar --}}
                        <div class="px-3 pt-2 pb-1.5 border-b border-gray-100 text-xs flex items-center gap-3 text-gray-500">
                            <span class="font-medium text-gray-600 shrink-0">Discount:</span>
                            <label class="flex items-center gap-1 cursor-pointer"><input type="radio" name="discount_type" value="none" x-model="discountType" class="text-blue-600"> None</label>
                            <label class="flex items-center gap-1 cursor-pointer"><input type="radio" name="discount_type" value="item" x-model="discountType" class="text-blue-600"> Item</label>
                            <label class="flex items-center gap-1 cursor-pointer"><input type="radio" name="discount_type" value="overall" x-model="discountType" class="text-blue-600"> Overall</label>
                            <label class="flex items-center gap-1 cursor-pointer"><input type="radio" name="discount_type" value="both" x-model="discountType" class="text-blue-600"> Both</label>
                        </div>

                        {{-- Overall discount inputs --}}
                        <div x-show="discountType === 'overall' || discountType === 'both'" class="px-3 py-2 border-b border-gray-100 bg-gray-50" style="display:none;">
                            <div class="flex items-center gap-3 text-xs mb-1.5">
                                <label class="flex items-center gap-1 cursor-pointer"><input type="radio" name="_overall_discount_type" value="percentage" x-model="overallDiscountType"> %</label>
                                <label class="flex items-center gap-1 cursor-pointer"><input type="radio" name="_overall_discount_type" value="amount" x-model="overallDiscountType"> Rs.</label>
                            </div>
                            <input type="number"
                                x-model.number="overallDiscountValue"
                                :name="overallDiscountType === 'percentage' ? 'discount_percentage' : 'discount_amount'"
                                min="0"
                                :max="overallDiscountType === 'percentage' ? 100 : undefined"
                                class="w-full border border-gray-300 rounded-lg py-1.5 px-2 text-sm"
                                placeholder="0">
                            <input type="hidden" :name="overallDiscountType === 'percentage' ? 'discount_amount' : 'discount_percentage'" value="">
                        </div>
                        <template x-if="discountType === 'none' || discountType === 'item'">
                            <div>
                                <input type="hidden" name="discount_percentage" value="">
                                <input type="hidden" name="discount_amount" value="">
                            </div>
                        </template>

                        {{-- Items table header --}}
                        <table class="w-full text-xs">
                            <thead class="bg-gray-100 text-gray-500 uppercase sticky top-0 z-10">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">Product</th>
                                    <th class="px-3 py-2 text-right font-semibold">Price</th>
                                    <th class="px-3 py-2 text-center font-semibold">Qty</th>
                                    <th class="px-3 py-2 text-right font-semibold">Subtotal</th>
                                    <th class="px-3 py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">

                                <template x-if="items.length === 0">
                                    <tr>
                                        <td colspan="5" class="text-center py-8 text-sm text-gray-400">Add products to start building the invoice.</td>
                                    </tr>
                                </template>

                                <template x-for="(item, idx) in items" :key="item._key">
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 py-2">
                                            <p class="font-semibold text-gray-800 leading-tight" x-text="item.productName"></p>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <button type="button" class="text-gray-400 hover:text-gray-600" title="Note">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                                    </svg>
                                                </button>
                                                <button type="button" @click="openBatchModal(idx)" class="text-blue-400 hover:text-blue-600" title="Change batch">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.586-6.586a2 2 0 112.828 2.828L11.828 15.828 8 17l1.172-3.828z"/>
                                                    </svg>
                                                </button>
                                            </div>
                                            <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.productId">
                                            <input type="hidden" :name="`items[${idx}][grn_item_id]`" :value="item.grnItemId">
                                            <input type="hidden" :name="`items[${idx}][selling_price]`" :value="item.sellingPrice">
                                            <input type="hidden" :name="`items[${idx}][cost_price]`" :value="item.costPrice">
                                            <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.quantity">
                                            <input type="hidden" :name="`items[${idx}][item_discount_percentage]`" :value="(discountType === 'item' || discountType === 'both') && item.itemDiscountType === 'percentage' ? item.itemDiscountValue : ''">
                                            <input type="hidden" :name="`items[${idx}][item_discount_amount]`" :value="(discountType === 'item' || discountType === 'both') && item.itemDiscountType === 'amount' ? item.itemDiscountValue : ''">
                                            <div x-show="discountType === 'item' || discountType === 'both'" class="flex items-center gap-1 mt-1" style="display:none;">
                                                <button type="button"
                                                    @click="item.itemDiscountType = item.itemDiscountType === 'percentage' ? 'amount' : 'percentage'"
                                                    class="text-[10px] px-1 py-0.5 rounded bg-gray-100 hover:bg-gray-200 text-gray-600 font-semibold min-w-[18px] text-center"
                                                    x-text="item.itemDiscountType === 'percentage' ? '%' : '#'"></button>
                                                <input type="number" x-model.number="item.itemDiscountValue"
                                                    min="0" step="any"
                                                    :max="item.itemDiscountType === 'percentage' ? 100 : undefined"
                                                    placeholder="Disc"
                                                    class="w-14 text-center border border-amber-200 rounded py-0.5 text-[10px] focus:ring-amber-400 focus:border-amber-400 bg-amber-50">
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-right text-gray-700" x-text="formatNum(item.sellingPrice)"></td>
                                        <td class="px-3 py-2 text-center">
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" @click="decreaseQuantity(idx)" class="w-6 h-6 rounded bg-gray-100 hover:bg-gray-200 font-bold text-xs">-</button>
                                                <input type="number" x-model.number="item.quantity" @change="validateItemQuantity(idx)" min="1" :max="item.availableQty" class="w-10 text-center border border-gray-200 rounded py-0.5 text-xs">
                                                <button type="button" @click="increaseQuantity(idx)" class="w-6 h-6 rounded bg-gray-100 hover:bg-gray-200 font-bold text-xs">+</button>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-right font-bold text-gray-800" x-text="formatNum(getItemTotal(item))"></td>
                                        <td class="px-3 py-2 text-center">
                                            <button type="button" @click="removeItem(idx)"
                                                class="w-6 h-6 inline-flex items-center justify-center rounded text-red-400 hover:bg-red-50 hover:text-red-600">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6l-12 12"/>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>

                            </tbody>
                        </table>

                        {{-- Return Items --}}
                        <div x-show="returnItems.length > 0" class="mt-2 mx-3 mb-2" style="display:none;">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-xs font-bold text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded-md">RETURN ITEMS</span>
                            </div>
                            <div class="overflow-hidden rounded-lg border border-rose-200 bg-rose-50/30">
                                <table class="w-full text-xs">
                                    <thead class="bg-rose-50 text-rose-600 uppercase">
                                        <tr>
                                            <th class="px-2 py-1.5 text-left">Product</th>
                                            <th class="px-2 py-1.5 text-center">Qty</th>
                                            <th class="px-2 py-1.5 text-right">Price</th>
                                            <th class="px-2 py-1.5 text-right">Total</th>
                                            <th class="px-2 py-1.5"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-rose-100">
                                        <template x-for="(r, idx) in returnItems" :key="r._key">
                                            <tr class="bg-white/60">
                                                <td class="px-2 py-1.5">
                                                    <p class="font-semibold text-gray-800" x-text="r.productName"></p>
                                                    <p class="text-[10px] text-gray-400" x-text="r.originalInvoiceNumber"></p>
                                                    <input type="hidden" :name="`return_items[${idx}][invoice_item_id]`" :value="r.invoiceItemId">
                                                    <input type="hidden" :name="`return_items[${idx}][original_invoice_id]`" :value="r.originalInvoiceId">
                                                    <input type="hidden" :name="`return_items[${idx}][product_id]`" :value="r.productId">
                                                    <input type="hidden" :name="`return_items[${idx}][grn_item_id]`" :value="r.grnItemId">
                                                    <input type="hidden" :name="`return_items[${idx}][selling_price]`" :value="r.sellingPrice">
                                                    <input type="hidden" :name="`return_items[${idx}][cost_price]`" :value="r.costPrice">
                                                    <input type="hidden" :name="`return_items[${idx}][quantity]`" :value="r.quantity">
                                                    <input type="hidden" :name="`return_items[${idx}][condition]`" :value="r.condition">
                                                    <input type="hidden" :name="`return_items[${idx}][remark]`" :value="r.remark">
                                                </td>
                                                <td class="px-2 py-1.5 text-center">
                                                    <div class="inline-flex items-center gap-1">
                                                        <button type="button" @click="r.quantity > 1 ? r.quantity-- : null" class="w-5 h-5 rounded bg-rose-100 hover:bg-rose-200 font-bold text-rose-700 text-[10px]">-</button>
                                                        <input type="number" x-model.number="r.quantity" @change="validateReturnItemQty(idx)" min="1" :max="r.maxReturnableQty" class="w-8 text-center border border-rose-200 rounded py-0.5 text-xs">
                                                        <button type="button" @click="r.quantity < r.maxReturnableQty ? r.quantity++ : null" class="w-5 h-5 rounded bg-rose-100 hover:bg-rose-200 font-bold text-rose-700 text-[10px]">+</button>
                                                    </div>
                                                </td>
                                                <td class="px-2 py-1.5 text-right text-gray-700" x-text="formatNum(r.sellingPrice)"></td>
                                                <td class="px-2 py-1.5 text-right font-bold text-rose-700" x-text="'- ' + formatNum(r.sellingPrice * r.quantity)"></td>
                                                <td class="px-2 py-1.5 text-center">
                                                    <button type="button" @click="removeReturnItem(idx)" class="inline-flex h-6 w-6 items-center justify-center rounded text-rose-400 hover:bg-rose-100">
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6l-12 12"/>
                                                        </svg>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-rose-50">
                                            <td colspan="3" class="px-2 py-1.5 text-right text-xs font-semibold text-rose-700">Return Total</td>
                                            <td class="px-2 py-1.5 text-right text-xs font-bold text-rose-700" x-text="'- ' + formatNum(calcReturnTotal())"></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        {{-- Refund method --}}
                        <input type="hidden" name="refund_method" :value="refundMethod">
                        <div x-show="calcRefundAmount() > 0" class="mx-3 my-2 rounded-lg border border-rose-200 bg-rose-50 p-2.5" style="display:none;">
                            <div class="text-xs text-rose-700 font-semibold mb-1.5">
                                Refund: Rs. <span x-text="formatNum(calcRefundAmount())"></span>
                            </div>
                            @if(auth()->user()->isCashier())
                            <div class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded px-2 py-1">
                                Refunds must be processed by an admin.
                            </div>
                            @else
                            <div class="grid grid-cols-2 gap-1 text-xs font-medium text-gray-700">
                                <label class="cursor-pointer px-2 py-1 rounded border text-center" :class="refundMethod === 'cash' ? 'bg-rose-600 border-rose-500 text-white' : 'border-gray-200 hover:bg-gray-50'">
                                    <input type="radio" name="_refund_method_ui" value="cash" x-model="refundMethod" class="sr-only">Cash
                                </label>
                                <label class="cursor-pointer px-2 py-1 rounded border text-center" :class="refundMethod === 'card' ? 'bg-rose-600 border-rose-500 text-white' : 'border-gray-200 hover:bg-gray-50'">
                                    <input type="radio" name="_refund_method_ui" value="card" x-model="refundMethod" class="sr-only">Card
                                </label>
                                <label class="cursor-pointer px-2 py-1 rounded border text-center" :class="refundMethod === 'bank_transfer' ? 'bg-rose-600 border-rose-500 text-white' : 'border-gray-200 hover:bg-gray-50'">
                                    <input type="radio" name="_refund_method_ui" value="bank_transfer" x-model="refundMethod" class="sr-only">Bank
                                </label>
                                <label class="cursor-pointer px-2 py-1 rounded border text-center" :class="refundMethod === 'store_credit' ? 'bg-rose-600 border-rose-500 text-white' : 'border-gray-200 hover:bg-gray-50'">
                                    <input type="radio" name="_refund_method_ui" value="store_credit" x-model="refundMethod" class="sr-only">Credit
                                </label>
                            </div>
                            @endif
                        </div>

                    </div>{{-- end items scrollable --}}

                    {{-- ── Totals Section ── --}}
                    <div class="border-t border-gray-200 shrink-0 bg-white">
                        <div class="px-3 py-2 flex items-center justify-between text-sm border-b border-gray-100">
                            <span class="text-gray-500">Items <span class="font-semibold text-gray-700" x-text="items.length + ' (' + items.reduce((s,i) => s + i.quantity, 0).toFixed(3) + ')'"></span></span>
                            <span class="font-bold text-gray-800" x-text="formatNum(calcSubtotal())"></span>
                        </div>
                        <div class="px-3 py-2 flex items-center justify-between text-sm border-b border-gray-100">
                            <div class="flex items-center gap-1 text-gray-500">
                                Order Tax
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.586-6.586a2 2 0 112.828 2.828L11.828 15.828 8 17l1.172-3.828z"/>
                                </svg>
                            </div>
                            <span class="text-gray-600">0.00</span>
                            <div class="flex items-center gap-1 text-gray-500 ml-4">
                                Discount
                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.586-6.586a2 2 0 112.828 2.828L11.828 15.828 8 17l1.172-3.828z"/>
                                </svg>
                            </div>
                            <span class="text-emerald-600 font-semibold" x-text="'(' + formatNum(calcItemDiscounts() + calcOverallDiscount()) + ')'"></span>
                        </div>
                        {{-- Returns row (shown only when return items exist) --}}
                        <div x-show="returnItems.length > 0" class="px-3 py-2 flex items-center justify-between text-sm border-b border-rose-100 bg-rose-50" style="display:none;">
                            <span class="text-rose-700 font-semibold flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                                </svg>
                                Returns
                            </span>
                            <span class="text-rose-700 font-bold" x-text="'- ' + formatNum(calcReturnTotal())"></span>
                        </div>
                        <div class="px-3 py-2.5 bg-gray-800 flex items-center justify-between text-white">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm" x-text="returnItems.length > 0 ? 'NET TOTAL' : 'Total Payable'">Total Payable</span>
                                <button type="button" class="w-5 h-5 inline-flex items-center justify-center rounded-full bg-white/20 hover:bg-white/30">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                </button>
                            </div>
                            <span class="font-bold text-base" x-text="formatNum(returnItems.length > 0 ? (calcNetTotal() > 0 ? calcNetTotal() : calcTotal()) : calcTotal())"></span>
                        </div>
                    </div>

                    {{-- ── Action Buttons ── --}}
                    <div class="px-2 py-2 border-t border-gray-100 shrink-0 flex items-center gap-1">
                        <button type="button" @click="submitForm('draft')"
                            :disabled="(items.length === 0 && returnItems.length === 0) || submitting"
                            class="flex-1 text-xs font-semibold py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 disabled:opacity-50 transition-colors">
                            Suspend
                        </button>
                        <button type="button"
                            @click="openReturnLookupModal()"
                            class="flex-1 text-xs font-semibold py-2 rounded-lg transition-colors flex items-center justify-center gap-1"
                            :class="returnItems.length > 0 ? 'bg-rose-100 hover:bg-rose-200 text-rose-700 border border-rose-300' : 'bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200'"
                            title="Add return items">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                            </svg>
                            Return
                            <template x-if="returnItems.length > 0">
                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-rose-600 text-white text-[9px] font-bold" x-text="returnItems.length"></span>
                            </template>
                        </button>
                        <a href="{{ route('invoices.index') }}"
                            class="flex-1 text-center text-xs font-semibold py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 transition-colors">
                            Cancel
                        </a>
                    </div>

                    {{-- ── Payment & Pay Button ── --}}
                    <div class="px-3 pb-3 shrink-0 space-y-2">
                        <div class="grid grid-cols-4 gap-1 text-xs font-medium text-gray-700">
                            <label class="cursor-pointer py-1.5 rounded border text-center transition-colors" :class="paymentMethod === 'cash' ? 'bg-amber-100 border-amber-400 text-amber-700' : 'border-gray-200 hover:bg-gray-50'">
                                <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="sr-only">Cash
                            </label>
                            <label class="cursor-pointer py-1.5 rounded border text-center transition-colors" :class="paymentMethod === 'card' ? 'bg-amber-100 border-amber-400 text-amber-700' : 'border-gray-200 hover:bg-gray-50'">
                                <input type="radio" name="payment_method" value="card" x-model="paymentMethod" class="sr-only">Card
                            </label>
                            <label class="cursor-pointer py-1.5 rounded border text-center transition-colors" :class="paymentMethod === 'bank_transfer' ? 'bg-amber-100 border-amber-400 text-amber-700' : 'border-gray-200 hover:bg-gray-50'">
                                <input type="radio" name="payment_method" value="bank_transfer" x-model="paymentMethod" class="sr-only">Bank
                            </label>
                            <label class="cursor-pointer py-1.5 rounded border text-center transition-colors" :class="paymentMethod === 'split' ? 'bg-amber-100 border-amber-400 text-amber-700' : 'border-gray-200 hover:bg-gray-50'">
                                <input type="radio" name="payment_method" value="split" x-model="paymentMethod" class="sr-only">Split
                            </label>
                        </div>
                        <div x-show="paymentMethod === 'split' && calcNetTotal() > 0" class="text-xs" style="display:none;">
                            <button type="button" @click="splitModal.show = true"
                                class="w-full inline-flex items-center justify-center rounded-lg border border-violet-400/40 bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700 hover:bg-violet-100">
                                Configure split payment
                            </button>
                            <template x-if="paymentMethod === 'split'">
                                <div>
                                    <template x-for="(payment, index) in splitPayments" :key="`hidden-${index}`">
                                        <div>
                                            <input type="hidden" :name="`split_payments[${index}][method]`" :value="payment.method">
                                            <input type="hidden" :name="`split_payments[${index}][amount]`" :value="payment.amount">
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                        <button type="button" x-ref="completeSaleBtn"
                            @click="openFinalizeModal()"
                            :disabled="(items.length === 0 && returnItems.length === 0) || submitting"
                            class="w-full bg-gray-800 hover:bg-gray-700 disabled:bg-gray-400 text-white font-bold py-3 rounded-xl text-base flex items-center justify-center gap-2 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                            <span x-show="!submitting" x-text="returnItems.length > 0 && calcNetTotal() === 0 && calcRefundAmount() === 0 ? 'COMPLETE EXCHANGE' : (calcRefundAmount() > 0 && items.length === 0 ? 'PROCESS RETURN' : 'Pay')">Pay</span>
                            <span x-show="submitting" x-cloak>Processing...</span>
                        </button>
                    </div>

                </div>{{-- end left panel --}}

                {{-- ══════════════ RIGHT PANEL ══════════════ --}}
                <div class="flex-1 relative flex flex-col bg-gray-100 overflow-hidden">

                    {{-- Branding text (background decoration) --}}
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none z-0 select-none">
                        <div class="text-center">
                            <p class="font-black text-gray-200 leading-none" style="font-size: 4rem;">
                                INWED <span class="text-orange-200">POS</span>
                            </p>
                            <p class="text-gray-300 text-xl mt-2 font-light">by INWED TECHNOLOGIES</p>
                        </div>
                    </div>

                    {{-- Product cards grid (placeholder structure) --}}
                    <div class="flex-1 overflow-y-auto p-3 pr-14 relative z-10">
                        <div class="grid gap-2" style="grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));">
                            {{-- Product card template for when products are loaded --}}
                            {{-- Currently empty — functionality not added per requirements --}}
                        </div>
                    </div>

                    {{-- Bottom Nav Bar --}}
                    <div class="shrink-0 flex bg-gray-800 items-center px-2 gap-0.5 pr-16">

                        <a href="{{ route('dashboard') }}"
                            class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg min-w-[3.5rem] transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                            <span class="text-[9px]">Dashboard</span>
                        </a>

                        <a href="{{ route('settings.pos.index') }}"
                            class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg min-w-[3.5rem] transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span class="text-[9px]">Settings</span>
                        </a>


                        <a href="{{ route('cash-registry.index') }}"
                            class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg min-w-[3.5rem] transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="text-[9px]">Registry</span>
                        </a>

                        <a href="{{ route('cash-registry.index') }}"
                            class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg min-w-[3.5rem] transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="text-[9px]">Close Registry</span>
                        </a>

                        @if(auth()->user() && !auth()->user()->isCashier())
                        <a href="{{ route('expenses.index') }}"
                            class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg min-w-[3.5rem] transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="text-[9px]">Expenses</span>
                        </a>
                        @endif

                        <a href="{{ route('invoices.pos') }}"
                            class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg min-w-[3.5rem] transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span class="text-[9px]">Clear All</span>
                        </a>

                        <a href="{{ route('invoices.pos') }}"
                            class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-gray-300 hover:text-white hover:bg-gray-700 rounded-lg min-w-[3.5rem] transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10l4-16M7 19H5a2 2 0 01-2-2V7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2h-2"/>
                            </svg>
                            <span class="text-[9px]">Shortcuts</span>
                        </a>
                        {{-- Recall Last Bill (F3) --}}
                        <button type="button"
                            id="pos2-recall-last-bill-btn"
                            @click="recallLastBill()"
                            :disabled="recallLoading"
                            class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-sky-300 hover:text-sky-100 hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg min-w-[3.5rem] transition-colors"
                            title="Recall &amp; Print Last Bill (F3)">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                            <span class="text-[9px]">Last Bill</span>
                        </button>
                        {{-- All Bills --}}
                        <button type="button"
                            id="pos2-all-bills-btn"
                            @click="openAllBillsModal()"
                            class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-indigo-300 hover:text-indigo-100 hover:bg-gray-700 rounded-lg min-w-[3.5rem] transition-colors"
                            title="All Bills">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span class="text-[9px]">All Bills</span>
                        </button>


                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="flex flex-col items-center justify-center gap-0.5 px-2 py-1 text-gray-300 hover:text-red-300 hover:bg-gray-700 rounded-lg min-w-[3.5rem] transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                <span class="text-[9px]">Logout</span>
                            </button>
                        </form>

                        <div class="ml-auto text-right text-gray-400 text-xs pr-3 shrink-0 leading-snug">
                            Welcome! <span class="text-gray-200 font-medium">{{ auth()->user()->name }}</span><br>
                            {{ now()->format('d/m/Y H:i') }}
                        </div>

                    </div>

                    {{-- Vertical right-edge tabs --}}
                    <div class="absolute right-0 top-0 bottom-0 flex flex-col items-end z-20">
                        <button type="button"
                            class="text-white text-xs font-bold py-4 px-2.5 bg-blue-600 hover:bg-blue-700 rounded-bl-lg mb-px transition-colors"
                            style="writing-mode: vertical-rl; text-orientation: mixed;">
                            Categories
                        </button>
                        <button type="button"
                            class="text-white text-xs font-bold py-4 px-2.5 bg-teal-500 hover:bg-teal-600 mb-px transition-colors"
                            style="writing-mode: vertical-rl; text-orientation: mixed;">
                            Sub Categories
                        </button>
                        <button type="button"
                            class="text-white text-xs font-bold py-4 px-2.5 bg-orange-500 hover:bg-orange-600 rounded-tl-lg transition-colors"
                            style="writing-mode: vertical-rl; text-orientation: mixed;">
                            Brands
                        </button>
                    </div>

                </div>{{-- end right panel --}}

            </div>{{-- end two-panel flex --}}
        </form>

        {{-- ══════════ MODALS ══════════ --}}

        <div x-show="batchModal.show"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            style="display:none;">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] flex flex-col" @click.away="batchModal.show = false">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="font-bold text-gray-800 text-lg">Select Batch</h2>
                    <button type="button" @click="batchModal.show = false" class="text-gray-400 hover:text-gray-600 p-1">Close</button>
                </div>
                <div class="p-5 overflow-y-auto flex-1">
                    <p class="text-xs text-gray-500 mb-3 bg-blue-50 rounded-lg px-3 py-2">
                        Batches are listed in {{ $pickingLabel }} order (POS settings).
                    </p>
                    <div class="space-y-3" x-show="!batchModal.loading">
                        <template x-for="batch in batchModal.batches" :key="batch.grn_item_id">
                            <button type="button" @click="selectBatch(batch)" class="w-full text-left border-2 rounded-xl p-4 transition-all hover:border-blue-300">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <span class="font-bold text-gray-800" x-text="'GRN-' + batch.grn_number"></span>
                                        <p class="text-xs text-gray-500 mt-0.5" x-text="'Received: ' + batch.grn_date"></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-bold text-blue-700" x-text="'Rs. ' + formatNum(batch.selling_price)"></p>
                                        <p class="text-xs text-gray-500"><span x-text="batch.available_quantity"></span> available</p>
                                    </div>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <div x-show="shortcutModal.show"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60"
            style="display:none;">
            <div class="bg-slate-900 border border-slate-700 rounded-2xl shadow-2xl w-full max-w-md" @click.away="shortcutModal.show = false">
                <div class="p-4 border-b border-slate-700 flex items-center justify-between">
                    <h2 class="font-semibold text-slate-100">Keyboard Shortcuts</h2>
                    <button type="button" @click="shortcutModal.show = false" class="text-slate-400 hover:text-slate-200 p-1">Close</button>
                </div>
                <div class="p-4 space-y-2 text-sm text-slate-200">
                    <div><kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">/</kbd> Search products</div>
                    <div><kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">↑</kbd><kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">↓</kbd> Navigate results</div>
                    <div><kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">F2</kbd> Focus amount received</div>
                    <div><kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">F3</kbd> Recall &amp; print last bill</div>
                    <div><kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">⌘</kbd>/<kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">Ctrl</kbd> + <kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">Enter</kbd> Save draft</div>
                    <div><kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">⌘</kbd>/<kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">Ctrl</kbd> + <kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">Shift</kbd> + <kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">Enter</kbd> Complete sale</div>
                    <div><kbd class="px-1 py-0.5 bg-slate-800 rounded border border-slate-700">Esc</kbd> Close dropdowns/modals</div>
                </div>
            </div>
        </div>

        <div x-show="splitModal.show"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60"
            style="display:none;">
            <div class="w-full max-w-lg rounded-2xl border border-violet-500/40 bg-slate-900 shadow-2xl" @click.away="splitModal.show = false">
                <div class="flex items-center justify-between border-b border-slate-700 p-4">
                    <h2 class="text-sm font-semibold text-slate-100">Configure Split Payment</h2>
                    <button type="button" @click="splitModal.show = false" class="text-slate-400 hover:text-slate-200 p-1">Close</button>
                </div>
                <div class="space-y-3 p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-300">Invoice total</span>
                        <span class="text-sm font-semibold tabular-nums text-sky-300" x-text="formatNum(calcNetTotal())"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-300">Split total</span>
                        <span class="text-sm font-semibold tabular-nums text-slate-100" x-text="formatNum(calcSplitTotal())"></span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-700 pt-2">
                        <span class="text-xs text-slate-300">Remaining</span>
                        <span class="text-sm font-semibold tabular-nums" :class="Math.abs(calcSplitRemaining()) <= 0.001 ? 'text-emerald-300' : 'text-amber-300'" x-text="formatNum(Math.max(0, calcSplitRemaining()))"></span>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(payment, index) in splitPayments" :key="index">
                            <div class="flex items-center gap-2">
                                <select x-model="payment.method" class="w-40 rounded-lg border border-slate-600 bg-slate-800 py-2 px-2 text-xs text-slate-100 focus:ring-2 focus:ring-violet-400">
                                    <template x-for="m in availableSplitMethods(index)" :key="m">
                                        <option :value="m" x-text="formatPaymentMethodLabel(m)"></option>
                                    </template>
                                </select>
                                <input type="number" x-model="payment.amount" step="any" min="0" placeholder="0.00"
                                    class="flex-1 min-w-0 rounded-lg border border-slate-600 bg-slate-800 py-2 px-2 text-xs text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-violet-400">
                                <button type="button" @click="removeSplitPayment(index)" :disabled="splitPayments.length <= 2"
                                    class="text-rose-400 hover:text-rose-300 disabled:text-slate-600 disabled:cursor-not-allowed p-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                    <button type="button" @click="addSplitPayment()" :disabled="splitPayments.length >= 3"
                        class="text-xs font-medium text-violet-300 hover:text-violet-200 disabled:text-slate-500 disabled:cursor-not-allowed">
                        + Add payment method
                    </button>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-slate-700 p-4">
                    <button type="button" @click="splitModal.show = false"
                        class="rounded-lg border border-slate-600 bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-700">
                        Done
                    </button>
                </div>
            </div>
        </div>

        {{-- ══════════ FINALIZE SALE MODAL ══════════ --}}
        <div x-show="finalizeModal.show"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60"
            style="display:none;">

            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[95vh] flex flex-col overflow-hidden">

                {{-- Modal Header --}}
                <div class="bg-gray-800 text-white px-6 py-4 flex items-center justify-between shrink-0">
                    <h2 class="font-bold text-base tracking-widest">FINALIZE SALE</h2>
                    <button type="button" @click="finalizeModal.show = false"
                        class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-white/20 text-white transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Scrollable body --}}
                <div class="flex-1 overflow-y-auto">

                    {{-- Notes row --}}
                    <div class="px-6 pt-5 pb-4 border-b border-gray-100">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Sale Note</label>
                                <textarea x-model="saleNote" rows="2"
                                    placeholder="Add a note to this sale…"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-400 focus:border-emerald-400 resize-none"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Staff Note</label>
                                <textarea x-model="staffNote" rows="2"
                                    placeholder="Internal note (not printed)…"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-400 focus:border-emerald-400 resize-none"></textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Payment area: two-column on wide screens --}}
                    <div class="px-6 py-5 flex flex-col lg:flex-row gap-5">

                        {{-- LEFT: Payment form card --}}
                        <div class="flex-1 min-w-0">
                            <div class="bg-gray-50 rounded-xl border border-gray-200 p-5 space-y-4">

                                {{-- Paying by --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Paying By</label>
                                    <div class="grid grid-cols-4 gap-2">
                                        <button type="button" @click="paymentMethod = 'cash'"
                                            :class="paymentMethod === 'cash' ? 'bg-emerald-600 border-emerald-600 text-white' : 'bg-white border-gray-300 text-gray-600 hover:border-emerald-400 hover:text-emerald-700'"
                                            class="py-2.5 rounded-xl border-2 font-semibold text-sm transition-colors">Cash</button>
                                        <button type="button" @click="paymentMethod = 'card'"
                                            :class="paymentMethod === 'card' ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white border-gray-300 text-gray-600 hover:border-blue-400 hover:text-blue-700'"
                                            class="py-2.5 rounded-xl border-2 font-semibold text-sm transition-colors">Card</button>
                                        <button type="button" @click="paymentMethod = 'bank_transfer'"
                                            :class="paymentMethod === 'bank_transfer' ? 'bg-purple-600 border-purple-600 text-white' : 'bg-white border-gray-300 text-gray-600 hover:border-purple-400 hover:text-purple-700'"
                                            class="py-2.5 rounded-xl border-2 font-semibold text-sm transition-colors">Bank</button>
                                        <button type="button" @click="paymentMethod = 'split'"
                                            :class="paymentMethod === 'split' ? 'bg-amber-500 border-amber-500 text-white' : 'bg-white border-gray-300 text-gray-600 hover:border-amber-400 hover:text-amber-700'"
                                            class="py-2.5 rounded-xl border-2 font-semibold text-sm transition-colors">Split</button>
                                    </div>
                                </div>

                                {{-- Amount received (shown only for cash) --}}
                                <div x-show="paymentMethod === 'cash'">
                                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Amount Received (Rs.)</label>
                                    <input type="number"
                                        x-model="amountReceived"
                                        x-ref="finalizeAmountInput"
                                        step="any" min="0"
                                        placeholder="0.00"
                                        class="w-full rounded-xl border-2 border-gray-300 bg-white px-4 py-3 text-xl font-bold text-gray-800 focus:ring-2 focus:ring-emerald-400 focus:border-emerald-400 text-right tabular-nums">
                                </div>

                                {{-- Split payment rows (shown only for split) --}}
                                <div x-show="paymentMethod === 'split'" class="space-y-3" style="display:none;">
                                    <template x-for="(payment, index) in splitPayments" :key="index">
                                        <div class="flex items-center gap-2">
                                            <select x-model="payment.method"
                                                class="w-36 rounded-lg border border-gray-300 bg-white py-2.5 px-2 text-sm focus:ring-2 focus:ring-amber-400">
                                                <template x-for="m in availableSplitMethods(index)" :key="m">
                                                    <option :value="m" x-text="formatPaymentMethodLabel(m)"></option>
                                                </template>
                                            </select>
                                            <input type="number" x-model="payment.amount"
                                                step="any" min="0" placeholder="0.00"
                                                class="flex-1 min-w-0 rounded-lg border border-gray-300 py-2.5 px-3 text-sm focus:ring-2 focus:ring-amber-400">
                                            <button type="button" @click="removeSplitPayment(index)"
                                                :disabled="splitPayments.length <= 2"
                                                class="text-red-400 hover:text-red-600 disabled:text-gray-300 disabled:cursor-not-allowed p-1">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                        </div>
                                    </template>
                                    <button type="button" @click="addSplitPayment()" :disabled="splitPayments.length >= 3"
                                        class="text-sm font-semibold text-amber-600 hover:text-amber-800 disabled:text-gray-400 disabled:cursor-not-allowed">
                                        + Add More Payments
                                    </button>
                                </div>

                                {{-- Payment Note --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Payment Note <span class="text-gray-400 font-normal normal-case">(optional)</span></label>
                                    <textarea x-model="paymentNote" rows="2"
                                        placeholder="e.g. Cheque #1234, POS slip #5678…"
                                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-400 focus:border-emerald-400 resize-none"></textarea>
                                </div>

                            </div>{{-- end payment card --}}

                            {{-- Summary table --}}
                            <div class="mt-4 rounded-xl border border-gray-200 overflow-hidden">
                                <table class="w-full text-sm">
                                    <tbody>
                                        <tr class="border-b border-gray-100">
                                            <td class="px-4 py-2.5 text-gray-500">Total Items</td>
                                            <td class="px-4 py-2.5 text-right font-semibold text-gray-700"
                                                x-text="items.length + ' items / ' + items.reduce((s,i) => s + i.quantity, 0).toFixed(0) + ' qty'"></td>
                                        </tr>
                                        <tr class="border-b border-gray-100">
                                            <td class="px-4 py-2.5 text-gray-500">Total Payable</td>
                                            <td class="px-4 py-2.5 text-right font-bold text-gray-800"
                                                x-text="'Rs. ' + formatNum(calcNetTotal())"></td>
                                        </tr>
                                        <tr class="border-b border-gray-100" x-show="calcNetTotal() > 0">
                                            <td class="px-4 py-2.5 text-gray-500">Total Paying</td>
                                            <td class="px-4 py-2.5 text-right font-bold text-blue-700"
                                                x-text="'Rs. ' + formatNum(calcTotalPaying())"></td>
                                        </tr>
                                        <tr class="bg-gray-50" x-show="calcNetTotal() > 0">
                                            <td class="px-4 py-3 font-semibold text-gray-700">Balance / Change</td>
                                            <td class="px-4 py-3 text-right font-bold text-lg tabular-nums"
                                                :class="calcBalance() >= 0 ? 'text-emerald-600' : 'text-red-600'"
                                                x-text="(calcBalance() < 0 ? '- ' : '') + 'Rs. ' + formatNum(Math.abs(calcBalance()))"></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            {{-- Inline form error --}}
                            <div x-show="formError && finalizeModal.show" x-transition
                                class="mt-3 bg-red-50 border border-red-300 text-red-700 rounded-xl px-4 py-3 text-sm"
                                style="display:none;"
                                x-text="formError"></div>

                        </div>{{-- end left column --}}

                        {{-- RIGHT: Quick Cash panel (only when paymentMethod === 'cash') --}}
                        <div x-show="paymentMethod === 'cash'" class="w-full lg:w-56 shrink-0" style="display:none;">
                            <div class="bg-gray-50 rounded-xl border border-gray-200 p-4">
                                <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-3">Quick Cash</h3>
                                <div class="grid grid-cols-2 gap-2">
                                    {{-- Exact amount button (highlighted) --}}
                                    <button type="button" @click="setQuickCash('exact')"
                                        class="col-span-2 py-3 rounded-xl font-bold text-sm transition-colors bg-blue-600 text-white hover:bg-blue-700"
                                        x-text="'Rs. ' + formatNum(calcNetTotal())"></button>

                                    {{-- Denomination buttons --}}
                                    <template x-for="denom in quickCashDenominations" :key="denom">
                                        <button type="button" @click="setQuickCash(denom)"
                                            :class="parseFloat(amountReceived) === denom ? 'bg-emerald-100 border-emerald-400 text-emerald-800' : 'bg-white border-gray-300 text-gray-700 hover:border-emerald-400 hover:bg-emerald-50'"
                                            class="py-3 rounded-xl border-2 font-semibold text-sm transition-colors"
                                            x-text="denom >= 1000 ? (denom/1000) + 'K' : denom"></button>
                                    </template>

                                    {{-- Clear button --}}
                                    <button type="button" @click="setQuickCash('clear')"
                                        class="col-span-2 py-2.5 rounded-xl border-2 border-gray-300 bg-white text-gray-600 font-semibold text-sm hover:bg-red-50 hover:border-red-300 hover:text-red-600 transition-colors">
                                        Clear
                                    </button>
                                </div>
                            </div>
                        </div>{{-- end quick cash --}}

                    </div>{{-- end payment area flex --}}

                </div>{{-- end scrollable body --}}

                {{-- Modal Footer --}}
                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 shrink-0">
                    <button type="button" @click="finalizeSubmit()"
                        :disabled="submitting"
                        class="w-full py-4 rounded-xl font-bold text-base tracking-widest text-white transition-colors disabled:opacity-60 disabled:cursor-not-allowed"
                        :class="submitting ? 'bg-gray-400' : 'bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800'">
                        <span x-show="!submitting">COMPLETE SALE</span>
                        <span x-show="submitting" x-cloak>Processing...</span>
                    </button>
                </div>

            </div>{{-- end modal card --}}
        </div>{{-- end finalize modal --}}

        <template x-teleport="body">
            <div x-show="registryModal.show"
                x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/60"
                style="display:none;">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl h-[85vh] flex flex-col overflow-hidden" @click.away="registryModal.show = false">
                    <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                        <h2 class="font-semibold text-gray-800">Cash Registry</h2>
                        <button type="button" @click="registryModal.show = false" class="text-gray-400 hover:text-gray-600 p-1">Close</button>
                    </div>
                    <iframe
                        src="{{ route('cash-registry.index', ['embed' => 1]) }}"
                        title="Cash Registry"
                        class="w-full min-h-0 flex-1 border-0"
                        loading="lazy"></iframe>
                </div>
            </div>
        </template>

        <div x-show="returnLookupModal.show"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            style="display:none;">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg flex flex-col" @click.away="closeReturnLookupModal()">
                <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-gray-800">Return items</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Search by paid invoice number to add returns to this sale.</p>
                    </div>
                    <button type="button" @click="closeReturnLookupModal()" class="text-gray-400 hover:text-gray-600 p-1">Close</button>
                </div>
                <div class="p-4">
                    <div class="flex items-center gap-2">
                        <div class="flex-1 min-w-0 relative" @click.away="showReturnInvoiceResults = false">
                            <input type="text"
                                id="pos-return-invoice-search"
                                x-ref="returnInvoiceSearch"
                                x-model="returnLookupInput"
                                @input.debounce.200ms="searchInvoicesForReturn()"
                                @focus="onReturnInvoiceSearchFocus()"
                                @keydown.escape="handleReturnLookupSearchEscape($event)"
                                @keydown.arrow-down.prevent="navigateReturnInvoiceResults(1)"
                                @keydown.arrow-up.prevent="navigateReturnInvoiceResults(-1)"
                                @keydown.enter.prevent="submitReturnInvoiceSearch()"
                                placeholder="Type invoice number to search…"
                                autocomplete="off"
                                class="w-full pl-9 pr-3 py-2.5 border border-amber-300 bg-amber-50 rounded-lg text-sm focus:ring-2 focus:ring-amber-400 focus:border-amber-400 placeholder-amber-400">
                            <svg class="absolute left-2.5 top-2.5 w-4 h-4 text-amber-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                            </svg>
                            <div x-show="showReturnInvoiceResults && returnInvoiceSearchLoading && returnLookupInput.trim().length > 0"
                                class="absolute z-10 mt-1 w-full bg-white border border-amber-200 rounded-lg shadow-lg py-3 text-center text-sm text-amber-700"
                                style="display:none;">Searching…</div>
                            <div x-show="showReturnInvoiceResults && !returnInvoiceSearchLoading && returnInvoiceResults.length > 0"
                                class="absolute z-10 mt-1 w-full bg-white border border-amber-200 rounded-lg shadow-xl max-h-72 overflow-y-auto p-2"
                                style="display:none;">
                                <template x-for="(inv, idx) in returnInvoiceResults" :key="inv.invoice_number">
                                    <button type="button" @click="selectInvoiceForReturn(inv)" :class="selectedReturnInvoiceIndex === idx ? 'w-full text-left border border-amber-500 ring-1 ring-amber-200 rounded-lg p-2 bg-amber-50' : 'w-full text-left border border-transparent rounded-lg p-2 hover:border-amber-200 hover:bg-amber-50'">
                                        <p class="font-semibold text-sm text-gray-800" x-text="inv.invoice_number"></p>
                                        <div class="flex items-center justify-between gap-2 mt-1 flex-wrap">
                                            <p class="text-xs text-gray-600 truncate" x-text="inv.customer_name ? inv.customer_name : 'No customer name'"></p>
                                            <span class="text-sm font-bold text-gray-800 tabular-nums" x-text="'Rs. ' + formatNum(inv.total_amount)"></span>
                                        </div>
                                    </button>
                                </template>
                            </div>
                            <div x-show="showReturnInvoiceResults && !returnInvoiceSearchLoading && returnInvoiceResults.length === 0 && returnLookupInput.trim().length > 0"
                                class="absolute z-10 mt-1 w-full bg-white text-center text-sm text-gray-500 border border-dashed border-amber-200 rounded-lg py-4 shadow-lg"
                                style="display:none;">
                                No paid invoices found for "<span x-text="returnLookupInput"></span>"
                            </div>
                        </div>
                        <button type="button" @click="lookupInvoiceForReturn()" :disabled="returnLookupLoading || !returnLookupInput.trim()"
                            class="shrink-0 px-4 py-2.5 bg-amber-500 hover:bg-amber-600 disabled:bg-amber-200 disabled:cursor-not-allowed text-white text-sm font-semibold rounded-lg transition-colors">
                            <span x-show="!returnLookupLoading">Look Up</span>
                            <span x-show="returnLookupLoading" x-cloak>...</span>
                        </button>
                    </div>
                    <p x-show="returnLookupError" x-text="returnLookupError" class="mt-2 text-xs text-red-500" style="display:none;"></p>
                </div>
            </div>
        </div>

        <div x-show="returnModal.show"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            style="display:none;">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col" @click.away="returnModal.show = false">
                <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-gray-800">Return Items</h2>
                        <template x-if="returnModal.invoice">
                            <p class="text-xs text-gray-500 mt-0.5">
                                <span x-text="returnModal.invoice.invoice_number"></span> &middot;
                                <span x-text="returnModal.invoice.invoice_date"></span>
                            </p>
                        </template>
                    </div>
                    <button type="button" @click="returnModal.show = false" class="text-gray-400 hover:text-gray-600 p-1">Close</button>
                </div>
                <div class="p-4 overflow-y-auto flex-1 space-y-3">
                    <p class="text-xs text-gray-500">Select items to return. Adjust quantity and condition before adding.</p>
                    <template x-for="(modalItem, midx) in returnModal.items" :key="modalItem.invoice_item_id">
                        <div class="border border-gray-200 rounded-xl p-3 bg-gray-50">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-gray-800 text-sm" x-text="modalItem.product_name"></p>
                                    <p class="text-xs text-gray-500">Returnable: <span class="font-semibold text-gray-700" x-text="modalItem.returnable_quantity"></span> &middot; Rs. <span x-text="formatNum(modalItem.selling_price)"></span></p>
                                </div>
                                <p class="text-sm font-bold text-gray-800 shrink-0" x-text="'Rs. ' + formatNum(modalItem.selling_price * modalItem.selectedQty)"></p>
                            </div>
                            <div class="mt-3 grid grid-cols-3 gap-2 items-end">
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Quantity</label>
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button" @click="modalItem.selectedQty > 1 ? modalItem.selectedQty-- : null" class="w-7 h-7 rounded bg-gray-200 hover:bg-gray-300 font-bold text-sm">-</button>
                                        <input type="number" x-model.number="modalItem.selectedQty" min="1" :max="modalItem.returnable_quantity"
                                            @change="modalItem.selectedQty = Math.max(1, Math.min(modalItem.selectedQty, modalItem.returnable_quantity))"
                                            class="w-14 text-center border border-gray-300 rounded py-1.5 text-sm">
                                        <button type="button" @click="modalItem.selectedQty < modalItem.returnable_quantity ? modalItem.selectedQty++ : null" class="w-7 h-7 rounded bg-gray-200 hover:bg-gray-300 font-bold text-sm">+</button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Condition</label>
                                    <div class="flex items-center gap-3">
                                        <label class="flex items-center gap-1 text-sm cursor-pointer">
                                            <input type="radio" :name="`_modal_cond_${midx}`" value="good" x-model="modalItem.selectedCondition" class="text-emerald-600">
                                            <span class="text-emerald-700 font-medium">Good</span>
                                        </label>
                                        <label class="flex items-center gap-1 text-sm cursor-pointer">
                                            <input type="radio" :name="`_modal_cond_${midx}`" value="damaged" x-model="modalItem.selectedCondition">
                                            <span class="text-orange-700 font-medium">Damaged</span>
                                        </label>
                                    </div>
                                </div>
                                <div>
                                    <template x-if="returnItems.find(r => r.invoiceItemId === modalItem.invoice_item_id)">
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full px-2 py-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                            Added
                                        </span>
                                    </template>
                                    <template x-if="!returnItems.find(r => r.invoiceItemId === modalItem.invoice_item_id)">
                                        <button type="button" @click="addReturnItem(modalItem)"
                                            class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg transition-colors">
                                            Add to Return
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <div class="mt-2">
                                <label class="block text-xs text-gray-500 mb-1">Remark <span class="text-gray-400">(optional)</span></label>
                                <input type="text" x-model="modalItem.selectedRemark" maxlength="500" placeholder="Reason for return..."
                                    class="w-full border border-gray-300 rounded-lg py-1.5 px-2 text-sm focus:ring-rose-400 focus:border-rose-400">
                            </div>
                        </div>
                    </template>
                </div>
                <div class="p-4 border-t border-gray-100 flex items-center justify-between">
                    <p x-show="returnLookupError" x-text="returnLookupError" class="text-xs text-red-500" style="display:none;"></p>
                    <button type="button" @click="returnModal.show = false; returnLookupError = ''"
                        class="ml-auto px-4 py-2 bg-gray-800 hover:bg-gray-700 text-white text-sm font-semibold rounded-lg transition-colors">
                        Done
                    </button>
                </div>
            </div>
        </div>

        <div x-show="customerModal.show"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            style="display:none;">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col" @click.away="customerModal.show = false">
                <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="font-bold text-gray-800">Select / Register Customer</h2>
                    <button type="button" @click="customerModal.show = false" class="text-gray-400 hover:text-gray-600 p-1">Close</button>
                </div>
                <div class="p-4 overflow-y-auto space-y-4">
                    <div class="relative" @click.away="showCustomerResults = false">
                        <label class="block text-sm font-medium text-gray-700 mb-0.5">Customer</label>
                        <input type="text"
                               x-model="customerSearch"
                               @input.debounce.200ms="searchCustomers()"
                               @focus="if (customerSearch.length > 0) showCustomerResults = true"
                               @keydown.escape.stop="showCustomerResults = false"
                               placeholder="Search by name or phone…"
                               autocomplete="off"
                               class="w-full rounded-lg border-gray-300 border p-2.5 focus:ring-blue-500 focus:border-blue-500">
                        <div x-show="showCustomerResults && customerResults.length > 0"
                             class="absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-2xl overflow-hidden"
                             style="max-height: 300px; overflow-y: auto; display:none;">
                            <template x-for="cust in customerResults" :key="cust.id">
                                <button type="button" @click="selectCustomer(cust)"
                                    class="w-full text-left px-4 py-2.5 hover:bg-blue-50 border-b border-gray-50 transition-colors">
                                    <p class="font-semibold text-sm text-gray-800" x-text="cust.name"></p>
                                    <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                        <span x-show="cust.type_name" class="text-xs text-blue-500 font-medium" x-text="cust.type_name"></span>
                                        <span x-show="cust.primary_contact" class="text-xs text-gray-500" x-text="cust.primary_contact"></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-0.5">Contact</label>
                            <input type="text" name="customer_contact" x-model="customerContact" class="w-full rounded-lg border-gray-300 border p-2.5 focus:ring-blue-500 focus:border-blue-500" placeholder="+94 7X XXX XXXX">
                        </div>
                        <div class="flex items-end">
                            <a href="{{ route('customers.create') }}" class="text-sm text-blue-600 hover:text-blue-800 underline">Register new customer</a>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-0.5">Address</label>
                        <textarea name="customer_address" x-model="customerAddress" rows="2" class="w-full rounded-lg border-gray-300 border p-2.5 text-sm" placeholder="Customer address..."></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-0.5">Note</label>
                        <textarea name="customer_note" x-model="customerNote" rows="3" class="w-full rounded-lg border-gray-300 border p-2.5 text-sm" placeholder="Any additional notes..."></textarea>
                    </div>
                </div>
            </div>
        </div>

    </div>{{-- end hidden lg:block --}}

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{--  Recall Last Bill Confirmation Modal (pos_2)                   --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <template x-teleport="body">
            <div x-show="recallModal.show"
                x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-[200] flex items-center justify-center p-4 bg-black/60"
                style="display:none;">
                <div class="bg-slate-900 border border-sky-500/40 rounded-2xl shadow-2xl w-full max-w-sm" @click.away="recallModal.show = false">
                    <div class="p-4 border-b border-slate-700 flex items-center justify-between">
                        <h2 class="font-semibold text-sky-200 flex items-center gap-2">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                            Last Bill
                        </h2>
                        <button type="button" @click="recallModal.show = false" class="text-slate-400 hover:text-slate-200 p-1">Close</button>
                    </div>
                    <div class="p-5">
                        <template x-if="recallModal.invoice">
                            <div class="space-y-3">
                                <div class="bg-slate-800 rounded-xl p-4 text-sm text-slate-200 space-y-1.5">
                                    <div class="flex justify-between"><span class="text-slate-400">Invoice</span><span class="font-bold text-sky-300" x-text="recallModal.invoice.invoice_number"></span></div>
                                    <div class="flex justify-between"><span class="text-slate-400">Date</span><span x-text="recallModal.invoice.invoice_date"></span></div>
                                    <div class="flex justify-between"><span class="text-slate-400">Customer</span><span class="truncate max-w-[10rem]" x-text="recallModal.invoice.customer_name || 'Walk-in'"></span></div>
                                    <div class="flex justify-between border-t border-slate-700 pt-2"><span class="text-slate-400">Total</span><span class="font-bold text-lg text-sky-300" x-text="'Rs. ' + formatNum(recallModal.invoice.total_amount)"></span></div>
                                </div>
                                <div class="flex gap-2">
                                    <a :href="recallModal.invoice.show_url" target="_blank" rel="noopener noreferrer" class="flex-1 text-center px-3 py-2 rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-100 text-sm font-semibold transition-colors">View</a>
                                    <a :href="recallModal.invoice.print_url" target="_blank" rel="noopener noreferrer" @click="recallModal.show = false" class="flex-1 text-center px-3 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-bold transition-colors flex items-center justify-center gap-1.5">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                        Print
                                    </a>
                                </div>
                            </div>
                        </template>
                        <template x-if="recallModal.error && !recallModal.invoice">
                            <p class="text-sm text-rose-400 text-center" x-text="recallModal.error"></p>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{--  All Bills Modal (pos_2)                                       --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <template x-teleport="body">
            <div x-show="allBillsModal.show"
                x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-[200] flex items-center justify-center p-4 bg-black/60"
                style="display:none;">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col" @click.away="allBillsModal.show = false">
                    <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-gray-800 flex items-center gap-2">
                                <svg class="h-5 w-5 text-indigo-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                All Bills
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">Browse, view and print recent invoices.</p>
                        </div>
                        <button type="button" @click="allBillsModal.show = false" class="text-gray-400 hover:text-gray-600 p-1">Close</button>
                    </div>
                    <div class="px-4 py-3 border-b border-gray-100 flex gap-2">
                        <div class="flex-1 relative">
                            <input type="text" id="pos2-all-bills-search" x-ref="allBillsSearch" x-model="allBillsModal.query"
                                @input.debounce.250ms="loadPosInvoices()" placeholder="Search by invoice number or customer…"
                                autocomplete="off" class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-400 focus:border-indigo-400">
                            <svg class="absolute left-2.5 top-2.5 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="date" x-model="allBillsModal.date" @change="loadPosInvoices()" class="border border-gray-300 rounded-lg py-2 px-3 text-sm focus:ring-indigo-400 focus:border-indigo-400">
                    </div>
                    <div class="overflow-y-auto flex-1 p-3">
                        <div x-show="allBillsModal.loading" class="flex items-center justify-center py-10 text-sm text-gray-400" style="display:none;">
                            <svg class="animate-spin w-5 h-5 mr-2 text-indigo-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            Loading…
                        </div>
                        <div x-show="!allBillsModal.loading && allBillsModal.invoices.length === 0" class="text-center py-10 text-sm text-gray-400" style="display:none;">No invoices found.</div>
                        <div x-show="!allBillsModal.loading && allBillsModal.invoices.length > 0" class="space-y-2" style="display:none;">
                            <template x-for="inv in allBillsModal.invoices" :key="inv.id">
                                <div class="flex items-center justify-between bg-white border border-gray-100 hover:border-indigo-200 hover:bg-indigo-50/30 rounded-xl px-4 py-3 transition-all">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-gray-800 text-sm" x-text="inv.invoice_number"></span>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-semibold"
                                                :class="{ 'bg-green-100 text-green-700': inv.status === 'paid', 'bg-yellow-100 text-yellow-700': inv.status === 'draft', 'bg-red-100 text-red-700': inv.status === 'cancelled' }"
                                                x-text="inv.status.charAt(0).toUpperCase() + inv.status.slice(1)"></span>
                                            <template x-if="inv.payment_method"><span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] bg-gray-100 text-gray-500 capitalize" x-text="inv.payment_method.replace('_',' ')"></span></template>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            <span x-text="inv.invoice_date"></span>
                                            <template x-if="inv.customer_name"><span> &middot; <span class="font-medium text-gray-600" x-text="inv.customer_name"></span></span></template>
                                            <template x-if="!inv.customer_name"><span> &middot; <span class="italic text-gray-400">Walk-in</span></span></template>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 ml-3 shrink-0">
                                        <span class="font-bold text-gray-800 text-sm tabular-nums" x-text="'Rs. ' + formatNum(inv.total_amount)"></span>
                                        <a :href="inv.show_url" target="_blank" rel="noopener noreferrer" class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold px-2 py-1 rounded hover:bg-indigo-50 transition-colors">View</a>
                                        <template x-if="inv.print_url">
                                            <a :href="inv.print_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs text-sky-600 hover:text-sky-800 font-semibold px-2 py-1 rounded hover:bg-sky-50 transition-colors">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                                Print
                                            </a>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>

</div>{{-- end x-data --}}



<script>
function posInvoiceForm() {
    return {
        invoiceDate: "{{ date('Y-m-d') }}",
        productSearch: '',
        productResults: [],
        showProductResults: false,
        selectedSearchIndex: -1,
        searchLoading: false,
        items: [],
        _keyCounter: 0,
        discountType: 'none',
        overallDiscountType: 'percentage',
        overallDiscountValue: 0,
        customerName: '',
        customerContact: '',
        customerAddress: '',
        customerNote: '',
        customerId: null,
        customerSearch: '',
        customerResults: [],
        showCustomerResults: false,
        customerModal: { show: false },
        _customerDefaultItemDiscount: 0,
        paymentMethod: 'cash',
        amountReceived: '',
        splitPayments: [{ method: 'cash', amount: '' }, { method: 'card', amount: '' }],
        payImmediately: false,
        submitting: false,
        formError: '',
        shortcutModal: { show: false },
        splitModal: { show: false },
        finalizeModal: { show: false },
        registryModal: { show: false },
        saleNote: '',
        staffNote: '',
        paymentNote: '',
        quickCashDenominations: [10, 20, 50, 100, 500, 1000, 5000],
        batchModal: { show: false, loading: false, productName: '', batches: [], itemIdx: null, selectedId: null },
        returnItems: [],
        _returnKeyCounter: 0,
        isCashier: {{ auth()->user()->isCashier() ? 'true' : 'false' }},
        refundMethod: 'cash',
        returnLookupInput: '',
        returnLookupLoading: false,
        returnLookupError: '',
        returnInvoiceResults: [],
        showReturnInvoiceResults: false,
        returnInvoiceSearchLoading: false,
        selectedReturnInvoiceIndex: -1,
        returnModal: { show: false, invoice: null, items: [] },
        returnLookupModal: { show: false },
        recallLoading: false,
        recallModal: { show: false, invoice: null, error: '' },
        allBillsModal: { show: false, loading: false, query: '', date: '', invoices: [] },

        init() {
            this.$watch('discountType', (next, prev) => {
                if (prev === undefined || next === prev) return;
                const usesItemDiscount = next === 'item' || next === 'both';
                const usesOverallDiscount = next === 'overall' || next === 'both';
                this.overallDiscountValue = 0;
                if (!usesOverallDiscount) { this.overallDiscountType = 'percentage'; }
                this._customerDefaultItemDiscount = 0;
                this.items.forEach((item) => {
                    item.itemDiscountValue = 0;
                    item.itemDiscountType = usesItemDiscount ? 'percentage' : 'none';
                });
            });
            this.$watch('paymentMethod', (next, prev) => {
                if (prev !== undefined && next !== prev) {
                    this.amountReceived = '';
                    this.splitPayments = [{ method: 'cash', amount: '' }, { method: 'card', amount: '' }];
                }
                if (next === 'split' && prev !== 'split' && !this.finalizeModal.show) { this.splitModal.show = true; }
                if (next !== 'split') { this.splitModal.show = false; }
            });
        },

        handlePosShortcut(e) {
            if (this.batchModal.show) { if (e.key === 'Escape') { this.batchModal.show = false; e.preventDefault(); } return; }
            if (this.splitModal.show) { if (e.key === 'Escape') { this.splitModal.show = false; e.preventDefault(); } return; }
            if (this.shortcutModal.show) { if (e.key === 'Escape') { this.shortcutModal.show = false; e.preventDefault(); } return; }
            if (this.registryModal.show) { if (e.key === 'Escape') { this.registryModal.show = false; e.preventDefault(); } return; }
            if (this.customerModal.show) { if (e.key === 'Escape') { this.customerModal.show = false; this.showCustomerResults = false; e.preventDefault(); } return; }
            if (this.returnLookupModal.show) {
                if (e.key === 'Escape') {
                    if (this.showReturnInvoiceResults) { this.showReturnInvoiceResults = false; this.selectedReturnInvoiceIndex = -1; }
                    else { this.closeReturnLookupModal(); }
                    e.preventDefault();
                }
                return;
            }
            if (this.returnModal.show) { if (e.key === 'Escape') { this.returnModal.show = false; e.preventDefault(); } return; }
            if (this.finalizeModal.show) { if (e.key === 'Escape') { this.finalizeModal.show = false; e.preventDefault(); } return; }
            if (this.recallModal.show) { if (e.key === 'Escape') { this.recallModal.show = false; e.preventDefault(); } return; }
            if (this.allBillsModal.show) { if (e.key === 'Escape') { this.allBillsModal.show = false; e.preventDefault(); } return; }
            const tag = (e.target && e.target.tagName) || '';
            const inField = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag);
            if (e.key === 'Escape') { this.showProductResults = false; this.selectedSearchIndex = -1; this.showReturnInvoiceResults = false; this.selectedReturnInvoiceIndex = -1; return; }
            if (e.key === '/' && !inField && !e.metaKey && !e.ctrlKey && !e.altKey) { e.preventDefault(); this.$nextTick(() => this.$refs.productSearch?.focus()); }
            if (e.key === 'F2') { e.preventDefault(); this.focusPaymentArea(); return; }
            if (e.key === 'F3') { e.preventDefault(); this.recallLastBill(); return; }
            if (e.key === 'p' && e.altKey) { e.preventDefault(); this.focusPaymentArea(); return; }
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                if (tag === 'TEXTAREA') return;
                e.preventDefault();
                if (e.shiftKey) { if (!this.submitting && (this.items.length > 0 || this.returnItems.length > 0)) { this.openFinalizeModal(); } }
                else { if (!this.submitting && (this.items.length > 0 || this.returnItems.length > 0)) { this.submitForm('draft'); } }
            }
        },

        focusPaymentArea() {
            if (this.finalizeModal.show) {
                this.$nextTick(() => this.$refs.finalizeAmountInput?.focus());
            } else {
                this.$nextTick(() => this.$refs.completeSaleBtn?.focus());
            }
        },

        splitMethodsUsed() { return this.splitPayments.map(p => p.method); },

        async recallLastBill() {
            if (this.recallLoading) return;
            this.recallLoading = true;
            this.recallModal.invoice = null;
            this.recallModal.error = '';
            try {
                const res = await fetch('/api/invoices/last');
                const data = await res.json();
                if (!res.ok) { this.recallModal.error = data.error || 'No paid invoice found.'; }
                else { this.recallModal.invoice = data; }
                this.recallModal.show = true;
            } catch (e) { this.recallModal.error = 'Failed to fetch last invoice.'; this.recallModal.show = true; }
            finally { this.recallLoading = false; }
        },

        async openAllBillsModal() {
            this.allBillsModal.show = true;
            this.allBillsModal.query = '';
            this.allBillsModal.date = '';
            this.$nextTick(() => this.$refs.allBillsSearch?.focus());
            await this.loadPosInvoices();
        },

        async loadPosInvoices() {
            this.allBillsModal.loading = true;
            try {
                const params = new URLSearchParams();
                if (this.allBillsModal.query.trim()) params.set('q', this.allBillsModal.query.trim());
                if (this.allBillsModal.date) params.set('date', this.allBillsModal.date);
                const res = await fetch('/api/invoices/pos-list?' + params.toString());
                if (res.ok) { this.allBillsModal.invoices = await res.json(); }
                else { this.allBillsModal.invoices = []; }
            } catch (e) { this.allBillsModal.invoices = []; }
            finally { this.allBillsModal.loading = false; }
        },
        formatPaymentMethodLabel(method) { if (method === 'bank_transfer') return 'Bank Transfer'; return method.charAt(0).toUpperCase() + method.slice(1); },
        availableSplitMethods(index) { const all = ['cash', 'card', 'bank_transfer']; const used = this.splitMethodsUsed(); return all.filter(m => m === this.splitPayments[index].method || !used.includes(m)); },
        addSplitPayment() { const all = ['cash', 'card', 'bank_transfer']; const used = this.splitMethodsUsed(); const next = all.find(m => !used.includes(m)); if (next) { this.splitPayments.push({ method: next, amount: '' }); } },
        removeSplitPayment(index) { if (this.splitPayments.length > 2) { this.splitPayments.splice(index, 1); } },
        calcSplitTotal() { return this.splitPayments.reduce((sum, p) => sum + (parseFloat(p.amount) || 0), 0); },
        calcSplitRemaining() { return this.calcNetTotal() - this.calcSplitTotal(); },
        isSplitReady() { if (this.paymentMethod !== 'split') return false; const hasInvalidAmount = this.splitPayments.some(p => (parseFloat(p.amount) || 0) <= 0); return !hasInvalidAmount && Math.abs(this.calcSplitRemaining()) <= 0.001; },

        async searchCustomers() {
            const q = this.customerSearch.trim();
            if (q.length < 1) { this.customerResults = []; this.showCustomerResults = false; return; }
            this.showCustomerResults = true;
            try { const res = await fetch(`/api/customers/search?q=${encodeURIComponent(q)}`); this.customerResults = await res.json(); }
            catch (e) { this.customerResults = []; }
        },

        selectCustomer(cust) {
            this.customerId = cust.id; this.customerName = cust.name; this.customerContact = cust.primary_contact ?? '';
            this.customerAddress = cust.address ?? ''; this.customerSearch = cust.name; this.showCustomerResults = false;
            this.customerModal.show = false; this.customerResults = [];
            if (this.discountType === 'none') {
                if (cust.default_overall_discount > 0 && cust.default_item_discount > 0) { this.discountType = 'both'; this.overallDiscountType = 'percentage'; this.overallDiscountValue = cust.default_overall_discount; this._customerDefaultItemDiscount = cust.default_item_discount; }
                else if (cust.default_overall_discount > 0) { this.discountType = 'overall'; this.overallDiscountType = 'percentage'; this.overallDiscountValue = cust.default_overall_discount; }
                else if (cust.default_item_discount > 0) { this.discountType = 'item'; this._customerDefaultItemDiscount = cust.default_item_discount; }
            }
        },

        clearCustomer() { this.customerId = null; this.customerName = ''; this.customerContact = ''; this.customerAddress = ''; this.customerSearch = ''; this.customerResults = []; this._customerDefaultItemDiscount = 0; },
        navigateSearchResults(delta) { if (!this.showProductResults || this.productResults.length === 0) return; const n = this.productResults.length; let i = this.selectedSearchIndex + delta; if (i < 0) i = n - 1; else if (i >= n) i = 0; this.selectedSearchIndex = i; },
        jumpSearchSelection(which) { if (!this.showProductResults || this.productResults.length === 0) return; this.selectedSearchIndex = which === 'start' ? 0 : this.productResults.length - 1; },
        addSelectedSearchResult() { if (this.productResults.length === 0) return; const idx = this.selectedSearchIndex >= 0 && this.selectedSearchIndex < this.productResults.length ? this.selectedSearchIndex : 0; this.addProductToInvoice(this.productResults[idx]); },

        async searchProducts() {
            const q = this.productSearch.trim();
            if (q.length < 1) { this.productResults = []; this.showProductResults = false; this.selectedSearchIndex = -1; return; }
            this.searchLoading = true; this.showProductResults = true;
            try {
                const res = await fetch(`/api/products/search?q=${encodeURIComponent(q)}`);
                this.productResults = await res.json();
                this.selectedSearchIndex = this.productResults.length > 0 ? 0 : -1;
                if (this.productResults.length === 1 && this.productResults[0].barcode_exact_match) { this.addProductToInvoice(this.productResults[0]); return; }
            } catch (e) { this.productResults = []; this.selectedSearchIndex = -1; }
            finally { this.searchLoading = false; }
        },

        async addProductToInvoice(product) {
            this.showProductResults = false; this.productSearch = ''; this.productResults = []; this.selectedSearchIndex = -1;
            let batches = [];
            try { const res = await fetch(`/api/products/${product.id}/batches`); batches = await res.json(); }
            catch (e) { this.formError = 'Failed to load product batches.'; return; }
            if (batches.length === 0) { this.formError = `No available stock batches for "${product.name}".`; return; }
            this.formError = '';
            const firstBatch = batches[0];
            const existingIdx = this.items.findIndex((item) => item.productId === product.id && item.grnItemId === firstBatch.grn_item_id);
            if (existingIdx !== -1) { this.items[existingIdx].quantity = Math.min(this.items[existingIdx].quantity + 1, this.items[existingIdx].availableQty); return; }
            const applyItemDiscount = this._customerDefaultItemDiscount > 0 && (this.discountType === 'item' || this.discountType === 'both');
            this.items.push({ _key: ++this._keyCounter, productId: product.id, productName: product.name, productBrand: product.brand || '', productDescription: product.description || '', grnItemId: firstBatch.grn_item_id, grnNumber: 'GRN-' + firstBatch.grn_number, grnDate: firstBatch.grn_date, sellingPrice: firstBatch.selling_price, costPrice: firstBatch.cost_price, availableQty: firstBatch.available_quantity, quantity: 1, itemDiscountType: (this.discountType === 'item' || this.discountType === 'both') ? 'percentage' : 'none', itemDiscountValue: applyItemDiscount ? this._customerDefaultItemDiscount : 0, _allBatches: batches });
        },

        removeItem(idx) { this.items.splice(idx, 1); },
        increaseQuantity(idx) { const item = this.items[idx]; if (item.quantity < item.availableQty) item.quantity += 1; },
        decreaseQuantity(idx) { const item = this.items[idx]; if (item.quantity > 1) item.quantity -= 1; },
        validateItemQuantity(idx) { const item = this.items[idx]; if (item.quantity < 1) item.quantity = 1; if (item.quantity > item.availableQty) item.quantity = item.availableQty; },
        openBatchModal(idx) { const item = this.items[idx]; this.batchModal.show = true; this.batchModal.itemIdx = idx; this.batchModal.selectedId = item.grnItemId; this.batchModal.batches = item._allBatches || []; this.batchModal.loading = false; },
        selectBatch(batch) { const idx = this.batchModal.itemIdx; if (idx === null) return; const item = this.items[idx]; item.grnItemId = batch.grn_item_id; item.grnNumber = 'GRN-' + batch.grn_number; item.grnDate = batch.grn_date; item.sellingPrice = batch.selling_price; item.costPrice = batch.cost_price; item.availableQty = batch.available_quantity; if (item.quantity > item.availableQty) item.quantity = item.availableQty; this.batchModal.show = false; },

        getItemDiscount(item) { const sub = item.sellingPrice * item.quantity; if (item.itemDiscountType === 'percentage' && item.itemDiscountValue > 0) { return Math.min(sub, sub * item.itemDiscountValue / 100); } if (item.itemDiscountType === 'amount' && item.itemDiscountValue > 0) { return Math.min(sub, item.itemDiscountValue); } return 0; },
        getItemTotal(item) { const sub = item.sellingPrice * item.quantity; return Math.max(0, sub - this.getItemDiscount(item)); },
        calcSubtotal() { return this.items.reduce((sum, item) => sum + item.sellingPrice * item.quantity, 0); },
        calcItemDiscounts() { if (this.discountType !== 'item' && this.discountType !== 'both') return 0; return this.items.reduce((sum, item) => sum + this.getItemDiscount(item), 0); },
        calcOverallDiscount() { if (this.discountType !== 'overall' && this.discountType !== 'both') return 0; const base = this.calcSubtotal() - this.calcItemDiscounts(); if (this.overallDiscountType === 'percentage' && this.overallDiscountValue > 0) { return Math.min(base, base * this.overallDiscountValue / 100); } if (this.overallDiscountType === 'amount' && this.overallDiscountValue > 0) { return Math.min(base, this.overallDiscountValue); } return 0; },
        calcTotal() { return Math.max(0, this.calcSubtotal() - this.calcItemDiscounts() - this.calcOverallDiscount()); },
        calcReturnTotal() { return this.returnItems.reduce((sum, r) => sum + r.sellingPrice * r.quantity, 0); },
        calcNetTotal() { return Math.max(0, this.calcTotal() - this.calcReturnTotal()); },
        calcRefundAmount() { return Math.max(0, this.calcReturnTotal() - this.calcTotal()); },
        calcChange() { const paid = parseFloat(this.amountReceived); if (Number.isNaN(paid)) return 0; return paid - this.calcNetTotal(); },
        formatNum(val) { return parseFloat(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },

        onReturnInvoiceSearchFocus() { if (this.returnLookupInput.trim().length > 0) { this.showReturnInvoiceResults = true; } },
        openReturnLookupModal() { this.returnLookupModal.show = true; this.returnLookupError = ''; this.$nextTick(() => this.$refs.returnInvoiceSearch?.focus()); },
        closeReturnLookupModal() { this.returnLookupModal.show = false; this.showReturnInvoiceResults = false; this.selectedReturnInvoiceIndex = -1; this.returnLookupError = ''; },
        handleReturnLookupSearchEscape(e) { if (this.showReturnInvoiceResults) { this.showReturnInvoiceResults = false; this.selectedReturnInvoiceIndex = -1; e.stopPropagation(); } },

        async searchInvoicesForReturn() {
            const q = this.returnLookupInput.trim();
            if (q.length < 1) { this.returnInvoiceResults = []; this.showReturnInvoiceResults = false; this.selectedReturnInvoiceIndex = -1; return; }
            this.returnInvoiceSearchLoading = true; this.showReturnInvoiceResults = true;
            try { const res = await fetch(`/api/invoices/search-for-return?q=${encodeURIComponent(q)}`); if (!res.ok) { this.returnInvoiceResults = []; this.selectedReturnInvoiceIndex = -1; return; } this.returnInvoiceResults = await res.json(); this.selectedReturnInvoiceIndex = this.returnInvoiceResults.length > 0 ? 0 : -1; }
            catch (e) { this.returnInvoiceResults = []; this.selectedReturnInvoiceIndex = -1; }
            finally { this.returnInvoiceSearchLoading = false; }
        },

        navigateReturnInvoiceResults(delta) { if (!this.showReturnInvoiceResults || this.returnInvoiceResults.length === 0) return; const n = this.returnInvoiceResults.length; let i = this.selectedReturnInvoiceIndex + delta; if (i < 0) i = n - 1; else if (i >= n) i = 0; this.selectedReturnInvoiceIndex = i; },
        jumpReturnInvoiceSelection(which) { if (!this.showReturnInvoiceResults || this.returnInvoiceResults.length === 0) return; this.selectedReturnInvoiceIndex = which === 'start' ? 0 : this.returnInvoiceResults.length - 1; },

        submitReturnInvoiceSearch() {
            if (this.showReturnInvoiceResults && this.returnInvoiceResults.length > 0) { const idx = this.selectedReturnInvoiceIndex >= 0 && this.selectedReturnInvoiceIndex < this.returnInvoiceResults.length ? this.selectedReturnInvoiceIndex : 0; this.selectInvoiceForReturn(this.returnInvoiceResults[idx]); return; }
            this.lookupInvoiceForReturn();
        },

        selectInvoiceForReturn(inv) { this.returnLookupInput = inv.invoice_number; this.showReturnInvoiceResults = false; this.returnInvoiceResults = []; this.selectedReturnInvoiceIndex = -1; this.lookupInvoiceForReturn(); },

        async lookupInvoiceForReturn() {
            const num = this.returnLookupInput.trim().toUpperCase();
            if (!num) return;
            this.showReturnInvoiceResults = false; this.returnInvoiceResults = []; this.selectedReturnInvoiceIndex = -1;
            this.returnLookupLoading = true; this.returnLookupError = ''; this.returnModal.invoice = null; this.returnModal.items = [];
            try {
                const res = await fetch(`/api/invoices/lookup-for-return?invoice_number=${encodeURIComponent(num)}`);
                const data = await res.json();
                if (!res.ok) { this.returnLookupError = data.error || 'Invoice not found.'; return; }
                if (data.items.length === 0) { this.returnLookupError = 'All items in this invoice have already been fully returned.'; return; }
                this.returnModal.invoice = data;
                this.returnModal.items = data.items.map(item => ({ ...item, selectedQty: 1, selectedCondition: 'good', selectedRemark: '' }));
                this.returnLookupModal.show = false; this.returnModal.show = true;
            } catch (e) { this.returnLookupError = 'Failed to look up invoice. Please try again.'; }
            finally { this.returnLookupLoading = false; }
        },

        addReturnItem(modalItem) {
            const alreadyAdded = this.returnItems.find(r => r.invoiceItemId === modalItem.invoice_item_id);
            if (alreadyAdded) { this.returnLookupError = `"${modalItem.product_name}" is already in the return list.`; return; }
            if (modalItem.selectedQty < 1 || modalItem.selectedQty > modalItem.returnable_quantity) { this.returnLookupError = `Invalid quantity for "${modalItem.product_name}".`; return; }
            this.returnItems.push({ _key: ++this._returnKeyCounter, invoiceItemId: modalItem.invoice_item_id, originalInvoiceId: this.returnModal.invoice.invoice_id, originalInvoiceNumber: this.returnModal.invoice.invoice_number, productId: modalItem.product_id, productName: modalItem.product_name, productDescription: modalItem.product_description || '', grnItemId: modalItem.grn_item_id, sellingPrice: modalItem.selling_price, costPrice: modalItem.cost_price, maxReturnableQty: modalItem.returnable_quantity, quantity: modalItem.selectedQty, condition: modalItem.selectedCondition, remark: modalItem.selectedRemark });
        },

        removeReturnItem(idx) { this.returnItems.splice(idx, 1); },
        validateReturnItemQty(idx) { const r = this.returnItems[idx]; if (r.quantity < 1) r.quantity = 1; if (r.quantity > r.maxReturnableQty) r.quantity = r.maxReturnableQty; },

        submitForm(mode) {
            this.formError = '';
            if (this.items.length === 0 && this.returnItems.length === 0) { this.formError = 'Please add at least one item or return item.'; return; }
            for (let i = 0; i < this.items.length; i++) { const item = this.items[i]; if (item.quantity < 1 || item.quantity > item.availableQty) { this.formError = `Invalid quantity for "${item.productName}".`; return; } }
            for (let i = 0; i < this.returnItems.length; i++) { const r = this.returnItems[i]; if (r.quantity < 1 || r.quantity > r.maxReturnableQty) { this.formError = `Invalid return quantity for "${r.productName}".`; return; } }
            const isComplete = mode === 'complete';
            this.payImmediately = isComplete;
            if (isComplete) {
                const netTotal = this.calcNetTotal();
                const refund = this.calcRefundAmount();
                if (refund > 0) { if (this.isCashier) { this.formError = 'Refunds cannot be processed by cashiers. Please ask an admin.'; return; } if (!this.refundMethod) { this.formError = 'Please select a refund method for the excess return amount.'; return; } }
                if (netTotal > 0) {
                    if (this.paymentMethod === 'split') { for (const p of this.splitPayments) { const amt = parseFloat(p.amount); if (Number.isNaN(amt) || amt <= 0) { this.formError = 'All split payment amounts must be greater than zero.'; return; } } if (this.calcSplitRemaining() > 0.001) { this.formError = 'Split payments must cover the full invoice total.'; return; } }
                }
            }
            this.submitting = true;
            this.$nextTick(() => { document.getElementById('pos-invoice-form').submit(); });
        },

        openFinalizeModal() {
            if (this.items.length === 0 && this.returnItems.length === 0) {
                this.formError = 'Please add at least one item to proceed.';
                return;
            }
            this.formError = '';
            if (this.paymentMethod === 'cash' && (!this.amountReceived || parseFloat(this.amountReceived) === 0)) {
                const net = this.calcNetTotal();
                if (net > 0) this.amountReceived = net.toFixed(2);
            }
            this.finalizeModal.show = true;
            this.$nextTick(() => this.$refs.finalizeAmountInput?.focus());
        },

        setQuickCash(amount) {
            if (amount === 'exact') {
                this.amountReceived = this.calcNetTotal().toFixed(2);
            } else if (amount === 'clear') {
                this.amountReceived = '';
            } else {
                this.amountReceived = String(amount);
            }
            this.$nextTick(() => this.$refs.finalizeAmountInput?.focus());
        },

        calcTotalPaying() {
            if (this.paymentMethod === 'split') return this.calcSplitTotal();
            const paid = parseFloat(this.amountReceived);
            return Number.isNaN(paid) ? 0 : paid;
        },

        calcBalance() {
            return this.calcTotalPaying() - this.calcNetTotal();
        },

        finalizeSubmit() {
            this.formError = '';
            if (this.items.length === 0 && this.returnItems.length === 0) {
                this.formError = 'Please add at least one item.';
                return;
            }
            const netTotal = this.calcNetTotal();
            if (netTotal > 0) {
                if (this.paymentMethod === 'cash') {
                    const paid = parseFloat(this.amountReceived);
                    if (Number.isNaN(paid) || paid < netTotal) {
                        this.formError = 'Amount received must be at least Rs. ' + this.formatNum(netTotal) + '.';
                        return;
                    }
                } else if (this.paymentMethod === 'split') {
                    if (this.calcSplitRemaining() > 0.001) {
                        this.formError = 'Split payments must cover the full invoice total.';
                        return;
                    }
                    for (const p of this.splitPayments) {
                        if ((parseFloat(p.amount) || 0) <= 0) {
                            this.formError = 'All split payment amounts must be greater than zero.';
                            return;
                        }
                    }
                }
            }
            this.finalizeModal.show = false;
            this.submitForm('complete');
        }
    };
}
</script>
@endsection
