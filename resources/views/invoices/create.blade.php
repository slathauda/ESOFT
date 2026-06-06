@extends('layouts.app')

@section('content')
@php
    $pickingLabel = strtoupper($stockPickingType ?? 'fifo');
@endphp
<div class="max-w-5xl mx-auto w-full" x-data="invoiceForm()" x-init="init()">

    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Create Invoice</h1>
        <a href="{{ route('invoices.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            Invoice list
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">
            <ul class="list-disc pl-5 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Error Banner -->
    <div x-show="formError" x-transition class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" style="display:none;">
        <span x-text="formError"></span>
    </div>

    <form id="invoice-create-form" action="{{ route('invoices.store') }}" method="POST" @submit.prevent="submitForm">
        @csrf

        <!-- Invoice Date -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Invoice Date *</label>
                    <input type="date" name="invoice_date" x-model="invoiceDate" required
                           class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
        </div>

        <!-- Product Search & Items Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5">
            <h3 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-3">Invoice Items</h3>

            <!-- Product Search -->
            <div class="relative mb-5">
                <label class="block text-sm font-medium text-gray-700 mb-1">Search & Add Products</label>
                <div class="relative">
                    <input type="text"
                           x-model="productSearch"
                           @input.debounce.300ms="searchProducts()"
                           @focus="showProductResults = true"
                           placeholder="Search by product name, brand or category..."
                           class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <svg class="absolute left-3 top-3.5 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <div x-show="searchLoading" class="absolute right-3 top-3.5">
                        <svg class="animate-spin w-4 h-4 text-blue-500" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </div>
                </div>

                <!-- Search Results Dropdown -->
                <div x-show="showProductResults && productResults.length > 0"
                     @click.away="showProductResults = false"
                     class="absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-2xl overflow-hidden"
                     style="max-height: 380px; overflow-y: auto; display:none;">
                    <template x-for="product in productResults" :key="product.id">
                        <button type="button"
                                @click="addProductToInvoice(product)"
                                class="w-full text-left px-4 py-3 hover:bg-blue-50 border-b border-gray-50 transition-colors">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-gray-800 text-sm" x-text="product.name"></p>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span x-show="product.brand"
                                              x-text="product.brand"
                                              class="text-[11px] font-bold text-blue-600 uppercase tracking-wide"></span>
                                        <span x-show="product.brand && product.category" class="text-gray-300 text-xs">&middot;</span>
                                        <span x-show="product.category"
                                              x-text="product.category"
                                              class="text-[11px] text-gray-500 bg-gray-100 px-1.5 py-0.5 rounded font-medium"></span>
                                    </div>
                                    <p x-show="product.description"
                                       x-text="product.description"
                                       class="text-xs text-gray-400 mt-0.5 truncate max-w-xs"></p>
                                </div>
                                <div class="flex-shrink-0 text-right">
                                    <template x-if="product.selling_price">
                                        <div>
                                            <p class="text-sm font-bold text-gray-800"
                                               x-text="'Rs. ' + formatNum(product.selling_price)"></p>
                                            <p class="text-[10px] text-blue-500 font-semibold uppercase tracking-wide">{{ $pickingLabel }} price</p>
                                        </div>
                                    </template>
                                    <span class="text-xs font-bold text-green-600 bg-green-50 px-2 py-0.5 rounded-full inline-block mt-0.5">
                                        <span x-text="product.available_stock"></span> in stock
                                    </span>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>

                <div x-show="showProductResults && productResults.length === 0 && productSearch.length > 0 && !searchLoading"
                     class="absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-lg p-4 text-center text-sm text-gray-500"
                     style="display:none;">
                    No products with available stock found for "<span x-text="productSearch"></span>"
                </div>
            </div>

            <!-- Items Table — Desktop -->
            <div x-show="items.length > 0" class="overflow-hidden md:block" style="display:none;">
                <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Product</th>
                                <th class="px-4 py-3 text-center font-semibold">Batch</th>
                                <th class="px-4 py-3 text-center font-semibold w-24">Qty</th>
                                <th class="px-4 py-3 text-right font-semibold">Unit Price</th>
                                <th class="px-4 py-3 text-right font-semibold">Subtotal</th>
                                <th class="px-4 py-3 text-center font-semibold" x-show="discountType === 'item' || discountType === 'both'">Item Disc.</th>
                                <th class="px-4 py-3 text-right font-semibold">Total</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <template x-for="(item, idx) in items" :key="item._key">
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-gray-800" x-text="item.productName"></p>
                                        <p class="text-xs text-blue-500 font-bold" x-text="item.productBrand"></p>
                                        <!-- Hidden inputs -->
                                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.productId">
                                        <input type="hidden" :name="`items[${idx}][grn_item_id]`" :value="item.grnItemId">
                                        <input type="hidden" :name="`items[${idx}][selling_price]`" :value="item.sellingPrice">
                                        <input type="hidden" :name="`items[${idx}][cost_price]`" :value="item.costPrice">
                                        <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.quantity">
                                        <input type="hidden" :name="`items[${idx}][item_discount_percentage]`" :value="item.itemDiscountType === 'percentage' ? item.itemDiscountValue : ''">
                                        <input type="hidden" :name="`items[${idx}][item_discount_amount]`" :value="item.itemDiscountType === 'amount' ? item.itemDiscountValue : ''">
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <button type="button"
                                                @click="openBatchModal(idx)"
                                                class="text-xs text-blue-600 hover:text-blue-800 underline underline-offset-2 flex flex-col items-center gap-0.5">
                                            <span x-text="item.grnNumber"></span>
                                            <span class="text-gray-400 font-normal" x-text="item.grnDate"></span>
                                        </button>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <input type="number"
                                               x-model.number="item.quantity"
                                               @change="validateItemQuantity(idx)"
                                               min="1"
                                               :max="item.availableQty"
                                               class="w-20 text-center border border-gray-200 rounded-lg py-1.5 px-2 focus:ring-blue-500 focus:border-blue-500">
                                        <p class="text-xs text-gray-400 mt-0.5">/ <span x-text="item.availableQty"></span></p>
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium text-gray-700" x-text="'Rs. ' + formatNum(item.sellingPrice)"></td>
                                    <td class="px-4 py-3 text-right text-gray-700" x-text="'Rs. ' + formatNum(item.sellingPrice * item.quantity)"></td>
                                    <td class="px-4 py-3" x-show="discountType === 'item' || discountType === 'both'">
                                        <div class="flex items-center gap-1">
                                            <select x-model="item.itemDiscountType" class="text-xs border border-gray-200 rounded py-1 px-1">
                                                <option value="none">None</option>
                                                <option value="percentage">%</option>
                                                <option value="amount">Rs.</option>
                                            </select>
                                            <input type="number"
                                                   x-show="item.itemDiscountType !== 'none'"
                                                   x-model.number="item.itemDiscountValue"
                                                   min="0"
                                                   :max="item.itemDiscountType === 'percentage' ? 100 : (item.sellingPrice * item.quantity)"
                                                   class="w-20 text-xs border border-gray-200 rounded py-1 px-2 focus:ring-blue-500 focus:border-blue-500"
                                                   placeholder="0">
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-gray-800" x-text="'Rs. ' + formatNum(getItemTotal(item))"></td>
                                    <td class="px-4 py-3 text-center">
                                        <button type="button" @click="removeItem(idx)" class="text-red-400 hover:text-red-600 transition-colors">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Items — Mobile Cards -->
            <div x-show="items.length > 0" class="md:hidden space-y-3" style="display:none;">
                <template x-for="(item, idx) in items" :key="item._key">
                    <div class="border border-gray-200 rounded-xl p-4 bg-gray-50">
                        <!-- Hidden inputs -->
                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.productId">
                        <input type="hidden" :name="`items[${idx}][grn_item_id]`" :value="item.grnItemId">
                        <input type="hidden" :name="`items[${idx}][selling_price]`" :value="item.sellingPrice">
                        <input type="hidden" :name="`items[${idx}][cost_price]`" :value="item.costPrice">
                        <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.quantity">
                        <input type="hidden" :name="`items[${idx}][item_discount_percentage]`" :value="item.itemDiscountType === 'percentage' ? item.itemDiscountValue : ''">
                        <input type="hidden" :name="`items[${idx}][item_discount_amount]`" :value="item.itemDiscountType === 'amount' ? item.itemDiscountValue : ''">

                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <p class="font-bold text-gray-800" x-text="item.productName"></p>
                                <p class="text-xs text-blue-500 font-semibold uppercase tracking-wide" x-text="item.productBrand"></p>
                            </div>
                            <button type="button" @click="removeItem(idx)" class="text-red-400 hover:text-red-600 p-1">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div>
                                <label class="text-xs text-gray-500 font-medium">Batch</label>
                                <button type="button" @click="openBatchModal(idx)"
                                        class="block text-sm text-blue-600 font-medium underline underline-offset-1">
                                    <span x-text="item.grnNumber"></span>
                                </button>
                                <span class="text-xs text-gray-400" x-text="item.grnDate"></span>
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 font-medium">Unit Price</label>
                                <p class="text-sm font-bold text-gray-700" x-text="'Rs. ' + formatNum(item.sellingPrice)"></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div>
                                <label class="text-xs text-gray-500 font-medium">Quantity</label>
                                <input type="number"
                                       x-model.number="item.quantity"
                                       @change="validateItemQuantity(idx)"
                                       min="1"
                                       :max="item.availableQty"
                                       class="w-full border border-gray-200 rounded-lg py-2 px-3 text-sm focus:ring-blue-500 focus:border-blue-500 mt-0.5">
                                <p class="text-xs text-gray-400">Max: <span x-text="item.availableQty"></span></p>
                            </div>
                            <div x-show="discountType === 'item' || discountType === 'both'">
                                <label class="text-xs text-gray-500 font-medium">Item Discount</label>
                                <select x-model="item.itemDiscountType" class="w-full text-sm border border-gray-200 rounded-lg py-2 px-2 mt-0.5 mb-1">
                                    <option value="none">No Discount</option>
                                    <option value="percentage">Percentage (%)</option>
                                    <option value="amount">Amount (Rs.)</option>
                                </select>
                                <input type="number"
                                       x-show="item.itemDiscountType !== 'none'"
                                       x-model.number="item.itemDiscountValue"
                                       min="0"
                                       class="w-full text-sm border border-gray-200 rounded-lg py-2 px-3 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="0">
                            </div>
                        </div>

                        <div class="bg-white rounded-lg px-3 py-2 flex justify-between items-center">
                            <span class="text-xs text-gray-500">Item Total</span>
                            <span class="font-bold text-gray-800" x-text="'Rs. ' + formatNum(getItemTotal(item))"></span>
                        </div>
                    </div>
                </template>
            </div>

            <div x-show="items.length === 0" class="text-center py-10 text-gray-400">
                <svg class="w-10 h-10 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
                <p class="text-sm">Search and add products above</p>
            </div>
        </div>

        <!-- Discount Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Discounts</h3>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Discount Type</label>
                <div class="flex flex-wrap gap-3">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="discount_type" value="none" x-model="discountType" class="text-blue-600">
                        <span class="text-sm text-gray-700">No Discount</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="discount_type" value="item" x-model="discountType" class="text-blue-600">
                        <span class="text-sm text-gray-700">Item-wise</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="discount_type" value="overall" x-model="discountType" class="text-blue-600">
                        <span class="text-sm text-gray-700">Overall</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="discount_type" value="both" x-model="discountType" class="text-blue-600">
                        <span class="text-sm text-gray-700">Both</span>
                    </label>
                </div>
            </div>

            <!-- Overall Discount Fields -->
            <div x-show="discountType === 'overall' || discountType === 'both'" class="mt-4 p-4 bg-blue-50 rounded-lg" style="display:none;">
                <label class="block text-sm font-medium text-gray-700 mb-3">Overall Discount</label>
                <div class="flex flex-wrap items-center gap-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="_overall_discount_type" value="percentage" x-model="overallDiscountType" class="text-blue-600">
                        <span class="text-sm text-gray-700">Percentage (%)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="_overall_discount_type" value="amount" x-model="overallDiscountType" class="text-blue-600">
                        <span class="text-sm text-gray-700">Amount (Rs.)</span>
                    </label>
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <span class="text-sm text-gray-500 w-10" x-text="overallDiscountType === 'percentage' ? '%' : 'Rs.'"></span>
                    <input type="number"
                           x-model.number="overallDiscountValue"
                           :name="overallDiscountType === 'percentage' ? 'discount_percentage' : 'discount_amount'"
                           min="0"
                           :max="overallDiscountType === 'percentage' ? 100 : undefined"
                           class="w-40 border border-gray-300 rounded-lg py-2 px-3 text-sm focus:ring-blue-500 focus:border-blue-500"
                           placeholder="0">
                    <span class="text-sm text-green-600 font-medium" x-show="overallDiscountValue > 0">
                        = Rs. <span x-text="formatNum(calcOverallDiscount())"></span> off
                    </span>
                </div>
                <!-- Hidden field for the other discount type (set to empty) -->
                <input type="hidden" :name="overallDiscountType === 'percentage' ? 'discount_amount' : 'discount_percentage'" value="">
            </div>
            <!-- When no overall discount, send empty values -->
            <template x-if="discountType === 'none' || discountType === 'item'">
                <div>
                    <input type="hidden" name="discount_percentage" value="">
                    <input type="hidden" name="discount_amount" value="">
                </div>
            </template>
        </div>

        <!-- Customer Details -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Customer Details <span class="text-sm text-gray-400 font-normal">(Optional)</span></h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Customer Name</label>
                    <input type="text" name="customer_name" x-model="customerName"
                           class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500"
                           placeholder="Walk-in customer">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Contact Number</label>
                    <input type="text" name="customer_contact" x-model="customerContact"
                           class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500"
                           placeholder="+94 7X XXX XXXX">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                    <textarea name="customer_address" x-model="customerAddress" rows="2"
                              class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500"
                              placeholder="Customer address..."></textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Note</label>
                    <textarea name="customer_note" x-model="customerNote" rows="2"
                              class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500"
                              placeholder="Any additional notes..."></textarea>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Summary</h3>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between text-gray-600">
                    <span>Subtotal</span>
                    <span x-text="'Rs. ' + formatNum(calcSubtotal())"></span>
                </div>
                <div x-show="calcItemDiscounts() > 0" class="flex justify-between text-green-600">
                    <span>Item Discounts</span>
                    <span x-text="'- Rs. ' + formatNum(calcItemDiscounts())"></span>
                </div>
                <div x-show="calcOverallDiscount() > 0" class="flex justify-between text-green-600">
                    <span>Overall Discount</span>
                    <span x-text="'- Rs. ' + formatNum(calcOverallDiscount())"></span>
                </div>
                <div class="border-t border-gray-100 pt-3 flex justify-between">
                    <span class="text-lg font-bold text-gray-800">Total Amount</span>
                    <span class="text-xl font-bold text-blue-700" x-text="'Rs. ' + formatNum(calcTotal())"></span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-3 mb-10">
            <button type="submit"
                    :disabled="items.length === 0 || submitting"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white font-semibold py-3 px-6 rounded-xl transition-colors text-center">
                <span x-show="!submitting">Save Invoice as Draft</span>
                <span x-show="submitting">Saving...</span>
            </button>
            <a href="{{ route('invoices.index') }}"
               class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-3 px-6 rounded-xl transition-colors text-center">
                Cancel
            </a>
        </div>

    </form>

    <!-- Batch Selection Modal -->
    <div x-show="batchModal.show"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
         style="display:none;">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] flex flex-col"
             @click.away="batchModal.show = false">

            <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-gray-800 text-lg">Select Batch</h2>
                    <p class="text-sm text-gray-500 mt-0.5" x-text="batchModal.productName"></p>
                </div>
                <button type="button" @click="batchModal.show = false" class="text-gray-400 hover:text-gray-600 p-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto flex-1">
                <p class="text-xs text-gray-500 mb-3 bg-blue-50 rounded-lg px-3 py-2">
                    Batches are listed in {{ $pickingLabel }} order (POS settings). Select a batch to use for this line item.
                </p>

                <div class="space-y-3" x-show="!batchModal.loading">
                    <template x-for="batch in batchModal.batches" :key="batch.grn_item_id">
                        <button type="button"
                                @click="selectBatch(batch)"
                                :class="batchModal.selectedId === batch.grn_item_id ? 'border-blue-500 bg-blue-50' : 'border-gray-200 bg-white hover:border-blue-300 hover:bg-blue-50/50'"
                                class="w-full text-left border-2 rounded-xl p-4 transition-all">
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-800" x-text="'GRN-' + batch.grn_number"></span>
                                        <span x-show="batchModal.selectedId === batch.grn_item_id"
                                              class="text-xs bg-blue-600 text-white px-2 py-0.5 rounded-full font-semibold">Selected</span>
                                    </div>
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

                <div x-show="batchModal.loading" class="text-center py-8 text-gray-400">
                    <svg class="animate-spin w-6 h-6 mx-auto mb-2" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    Loading batches...
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function invoiceForm() {
    return {
        invoiceDate: '{{ date('Y-m-d') }}',
        productSearch: '',
        productResults: [],
        showProductResults: false,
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
        submitting: false,
        formError: '',
        batchModal: {
            show: false,
            loading: false,
            productName: '',
            batches: [],
            itemIdx: null,
            selectedId: null,
        },

        init() {
            // Nothing needed on init
        },

        async searchProducts() {
            const q = this.productSearch.trim();
            if (q.length < 1) {
                this.productResults = [];
                this.showProductResults = false;
                return;
            }
            this.searchLoading = true;
            this.showProductResults = true;
            try {
                const res = await fetch(`/api/products/search?q=${encodeURIComponent(q)}`);
                this.productResults = await res.json();
            } catch (e) {
                this.productResults = [];
            } finally {
                this.searchLoading = false;
            }
        },

        async addProductToInvoice(product) {
            this.showProductResults = false;
            this.productSearch = '';
            this.productResults = [];

            // Batches from API are ordered by POS stock picking (FIFO or LIFO)
            let batches = [];
            try {
                const res = await fetch(`/api/products/${product.id}/batches`);
                batches = await res.json();
            } catch (e) {
                this.formError = 'Failed to load product batches.';
                return;
            }

            if (batches.length === 0) {
                this.formError = `No available stock batches for "${product.name}".`;
                return;
            }

            this.formError = '';

            const firstBatch = batches[0];
            this.items.push({
                _key: ++this._keyCounter,
                productId: product.id,
                productName: product.name,
                productBrand: product.brand || '',
                grnItemId: firstBatch.grn_item_id,
                grnNumber: 'GRN-' + firstBatch.grn_number,
                grnDate: firstBatch.grn_date,
                sellingPrice: firstBatch.selling_price,
                costPrice: firstBatch.cost_price,
                availableQty: firstBatch.available_quantity,
                quantity: 1,
                itemDiscountType: 'none',
                itemDiscountValue: 0,
                _allBatches: batches,
            });
        },

        removeItem(idx) {
            this.items.splice(idx, 1);
        },

        validateItemQuantity(idx) {
            const item = this.items[idx];
            if (item.quantity < 1) item.quantity = 1;
            if (item.quantity > item.availableQty) item.quantity = item.availableQty;
        },

        openBatchModal(idx) {
            const item = this.items[idx];
            this.batchModal.show = true;
            this.batchModal.productName = item.productName;
            this.batchModal.itemIdx = idx;
            this.batchModal.selectedId = item.grnItemId;
            this.batchModal.batches = item._allBatches || [];
            this.batchModal.loading = false;

            // If batches aren't loaded yet, fetch them
            if (!item._allBatches || item._allBatches.length === 0) {
                this.batchModal.loading = true;
                fetch(`/api/products/${item.productId}/batches`)
                    .then(r => r.json())
                    .then(batches => {
                        this.batchModal.batches = batches;
                        item._allBatches = batches;
                    })
                    .finally(() => { this.batchModal.loading = false; });
            }
        },

        selectBatch(batch) {
            const idx = this.batchModal.itemIdx;
            if (idx === null) return;
            const item = this.items[idx];
            item.grnItemId = batch.grn_item_id;
            item.grnNumber = 'GRN-' + batch.grn_number;
            item.grnDate = batch.grn_date;
            item.sellingPrice = batch.selling_price;
            item.costPrice = batch.cost_price;
            item.availableQty = batch.available_quantity;
            if (item.quantity > item.availableQty) {
                item.quantity = item.availableQty;
            }
            this.batchModal.selectedId = batch.grn_item_id;
            this.batchModal.show = false;
        },

        getItemDiscount(item) {
            const sub = item.sellingPrice * item.quantity;
            if (item.itemDiscountType === 'percentage' && item.itemDiscountValue > 0) {
                return Math.min(sub, sub * item.itemDiscountValue / 100);
            }
            if (item.itemDiscountType === 'amount' && item.itemDiscountValue > 0) {
                return Math.min(sub, item.itemDiscountValue);
            }
            return 0;
        },

        getItemTotal(item) {
            const sub = item.sellingPrice * item.quantity;
            return Math.max(0, sub - this.getItemDiscount(item));
        },

        calcSubtotal() {
            return this.items.reduce((sum, item) => sum + item.sellingPrice * item.quantity, 0);
        },

        calcItemDiscounts() {
            if (this.discountType !== 'item' && this.discountType !== 'both') return 0;
            return this.items.reduce((sum, item) => sum + this.getItemDiscount(item), 0);
        },

        calcOverallDiscount() {
            if (this.discountType !== 'overall' && this.discountType !== 'both') return 0;
            const base = this.calcSubtotal() - this.calcItemDiscounts();
            if (this.overallDiscountType === 'percentage' && this.overallDiscountValue > 0) {
                return Math.min(base, base * this.overallDiscountValue / 100);
            }
            if (this.overallDiscountType === 'amount' && this.overallDiscountValue > 0) {
                return Math.min(base, this.overallDiscountValue);
            }
            return 0;
        },

        calcTotal() {
            return Math.max(0, this.calcSubtotal() - this.calcItemDiscounts() - this.calcOverallDiscount());
        },

        formatNum(val) {
            return parseFloat(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        submitForm() {
            this.formError = '';

            if (this.items.length === 0) {
                this.formError = 'Please add at least one item to the invoice.';
                return;
            }

            for (let i = 0; i < this.items.length; i++) {
                const item = this.items[i];
                if (item.quantity < 1 || item.quantity > item.availableQty) {
                    this.formError = `Invalid quantity for "${item.productName}". Must be between 1 and ${item.availableQty}.`;
                    return;
                }
            }

            this.submitting = true;
            document.getElementById('invoice-create-form').submit();
        }
    };
}
</script>
@endsection
