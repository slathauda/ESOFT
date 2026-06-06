@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full" x-data="grnForm({{ json_encode($products) }})" x-init="init()">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center">
            <a href="{{ route('grns.index') }}" class="text-gray-500 hover:text-gray-700 mr-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Receive Goods (GRN)</h1>
        </div>
        <a href="{{ route('grns.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            GRN List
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

    <div x-show="formError" x-transition class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" style="display:none;">
        <span x-text="formError"></span>
    </div>

    <form id="grn-create-form" action="{{ route('grns.store') }}" method="POST" @submit.prevent="submitForm">
        @csrf

        <!-- Supplier & Date -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="supplier_id" class="block text-sm font-medium text-gray-700 mb-1">Supplier *</label>
                    <select name="supplier_id" id="supplier_id" required class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Supplier...</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="grn_date" class="block text-sm font-medium text-gray-700 mb-1">Date Received *</label>
                    <input type="date" name="grn_date" id="grn_date" required class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500" value="{{ old('grn_date', date('Y-m-d')) }}">
                </div>
            </div>
        </div>

        <!-- Product Search & Items Section -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5">
            <h3 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-3">Received Items</h3>

            <!-- Product Search -->
            <div class="relative mb-5">
                <label class="block text-sm font-medium text-gray-700 mb-1">Search & Add Products</label>
                <div class="relative">
                    <input type="text"
                           x-model="productSearch"
                           @input="searchProducts()"
                           @focus="showProductResults = true"
                           placeholder="Search by product name, brand, category or barcode..."
                           class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <svg class="absolute left-3 top-3.5 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>

                <!-- Search Results Dropdown -->
                <div x-show="showProductResults && productResults.length > 0"
                     @click.away="showProductResults = false"
                     class="absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-2xl overflow-hidden"
                     style="max-height: 380px; overflow-y: auto; display:none;">
                    <template x-for="product in productResults" :key="product.id">
                        <button type="button"
                                @click="addProduct(product)"
                                class="w-full text-left px-4 py-3 hover:bg-blue-50 border-b border-gray-50 transition-colors">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-gray-800 text-sm" x-text="product.name"></p>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span x-show="product.brand" x-text="product.brand.name" class="text-[11px] font-bold text-blue-600 uppercase tracking-wide"></span>
                                        <span x-show="product.brand && product.category" class="text-gray-300 text-xs">&middot;</span>
                                        <span x-show="product.category" x-text="product.category.name" class="text-[11px] text-gray-500 bg-gray-100 px-1.5 py-0.5 rounded font-medium"></span>
                                    </div>
                                    <p x-show="product.description" x-text="product.description" class="text-xs text-gray-400 mt-0.5 truncate max-w-xs"></p>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>

                <div x-show="showProductResults && productResults.length === 0 && productSearch.length > 0"
                     class="absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-lg p-4 text-center text-sm text-gray-500"
                     style="display:none;">
                    No products found for "<span x-text="productSearch"></span>"
                </div>
            </div>

            <!-- Items Table - Desktop -->
            <div x-show="items.length > 0" class="overflow-hidden md:block" style="display:none;">
                <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold w-1/3">Product</th>
                                <th class="px-4 py-3 text-center font-semibold w-24">Qty</th>
                                <th class="px-4 py-3 text-right font-semibold w-28">Unit Cost</th>
                                <th class="px-4 py-3 text-right font-semibold w-28">Selling Price</th>
                                <th class="px-4 py-3 text-center font-semibold" x-show="discountType === 'item' || discountType === 'both'">Item Disc.</th>
                                <th class="px-4 py-3 text-right font-semibold">Row Total</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <template x-for="(item, idx) in items" :key="item._key">
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-gray-800" x-text="item.productName"></p>
                                        <p class="text-xs text-blue-500 font-bold uppercase" x-text="item.productBrand"></p>
                                        <p x-show="item.productDescription" x-text="item.productDescription" class="text-xs text-gray-400 mt-1 truncate max-w-[200px]"></p>
                                        <!-- Hidden inputs -->
                                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.productId">
                                        <input type="hidden" :name="`items[${idx}][item_discount_percentage]`" :value="item.itemDiscountType === 'percentage' ? item.itemDiscountValue : ''">
                                        <input type="hidden" :name="`items[${idx}][item_discount_amount]`" :value="item.itemDiscountType === 'amount' ? item.itemDiscountValue : ''">
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <input type="number" step="1" min="1"
                                               x-model.number="item.quantity"
                                               @change="validateItemQuantity(idx)"
                                               :name="`items[${idx}][quantity]`"
                                               class="w-20 text-center border border-gray-200 rounded-lg py-1.5 px-2 focus:ring-blue-500 focus:border-blue-500">
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <input type="number" step="0.01" min="0"
                                               x-model.number="item.costPrice"
                                               :name="`items[${idx}][cost_price]`"
                                               class="w-full text-right border border-gray-200 rounded-lg py-1.5 px-2 focus:ring-blue-500 focus:border-blue-500">
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <input type="number" step="0.01" min="0"
                                               x-model.number="item.sellingPrice"
                                               :name="`items[${idx}][selling_price]`"
                                               class="w-full text-right border border-gray-200 rounded-lg py-1.5 px-2 focus:ring-blue-500 focus:border-blue-500">
                                    </td>
                                    <td class="px-4 py-3" x-show="discountType === 'item' || discountType === 'both'">
                                        <div class="flex items-center gap-1">
                                            <select x-model="item.itemDiscountType" class="text-xs border border-gray-200 rounded py-1 px-1">
                                                <option value="none">None</option>
                                                <option value="percentage">%</option>
                                                <option value="amount">Rs.</option>
                                            </select>
                                            <input type="number" step="0.01"
                                                   x-show="item.itemDiscountType !== 'none'"
                                                   x-model.number="item.itemDiscountValue"
                                                   min="0"
                                                   :max="item.itemDiscountType === 'percentage' ? 100 : (item.costPrice * item.quantity)"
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

            <!-- Items - Mobile Cards -->
            <div x-show="items.length > 0" class="md:hidden space-y-3" style="display:none;">
                <template x-for="(item, idx) in items" :key="item._key">
                    <div class="border border-gray-200 rounded-xl p-4 bg-gray-50">
                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.productId">
                        <input type="hidden" :name="`items[${idx}][item_discount_percentage]`" :value="item.itemDiscountType === 'percentage' ? item.itemDiscountValue : ''">
                        <input type="hidden" :name="`items[${idx}][item_discount_amount]`" :value="item.itemDiscountType === 'amount' ? item.itemDiscountValue : ''">

                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <p class="font-bold text-gray-800" x-text="item.productName"></p>
                                <p class="text-xs text-blue-500 font-semibold uppercase tracking-wide" x-text="item.productBrand"></p>
                                <p x-show="item.productDescription" x-text="item.productDescription" class="text-xs text-gray-400 mt-1 line-clamp-2"></p>
                            </div>
                            <button type="button" @click="removeItem(idx)" class="text-red-400 hover:text-red-600 p-1">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div>
                                <label class="text-xs text-gray-500 font-medium">Quantity</label>
                                <input type="number" step="1" min="1"
                                       x-model.number="item.quantity"
                                       @change="validateItemQuantity(idx)"
                                       :name="`items[${idx}][quantity]`"
                                       class="w-full border border-gray-200 rounded-lg py-2 px-3 text-sm focus:ring-blue-500 focus:border-blue-500 mt-0.5">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 font-medium">Unit Cost</label>
                                <input type="number" step="0.01" min="0"
                                       x-model.number="item.costPrice"
                                       :name="`items[${idx}][cost_price]`"
                                       class="w-full border border-gray-200 rounded-lg py-2 px-3 text-sm focus:ring-blue-500 focus:border-blue-500 mt-0.5">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500 font-medium">Selling Price</label>
                                <input type="number" step="0.01" min="0"
                                       x-model.number="item.sellingPrice"
                                       :name="`items[${idx}][selling_price]`"
                                       class="w-full border border-gray-200 rounded-lg py-2 px-3 text-sm focus:ring-blue-500 focus:border-blue-500 mt-0.5">
                            </div>
                            <div x-show="discountType === 'item' || discountType === 'both'">
                                <label class="text-xs text-gray-500 font-medium">Item Discount</label>
                                <select x-model="item.itemDiscountType" class="w-full text-sm border border-gray-200 rounded-lg py-2 px-2 mt-0.5 mb-1">
                                    <option value="none">No Discount</option>
                                    <option value="percentage">Percentage (%)</option>
                                    <option value="amount">Amount (Rs.)</option>
                                </select>
                                <input type="number" step="0.01"
                                       x-show="item.itemDiscountType !== 'none'"
                                       x-model.number="item.itemDiscountValue"
                                       min="0"
                                       class="w-full text-sm border border-gray-200 rounded-lg py-2 px-3 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="0">
                            </div>
                        </div>

                        <div class="bg-white rounded-lg px-3 py-2 flex justify-between items-center mt-2">
                            <span class="text-xs text-gray-500">Row Total</span>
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
                    <input type="number" step="0.01"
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
        <div class="flex justify-end space-x-3 mb-10">
            <a href="{{ route('grns.index') }}" class="px-6 py-3 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 focus:ring-4 focus:ring-gray-100">Cancel</a>
            <button type="submit"
                    :disabled="items.length === 0 || submitting"
                    class="px-6 py-3 text-sm font-medium text-white bg-blue-600 rounded-lg shadow-sm hover:bg-blue-700 focus:ring-4 focus:ring-blue-300 disabled:opacity-50 disabled:cursor-not-allowed transition-all">
                <span x-show="!submitting">Save GRN & Update Stock</span>
                <span x-show="submitting">Saving...</span>
            </button>
        </div>
    </form>
</div>

<script>
function grnForm(allProducts) {
    return {
        allProducts: allProducts,
        productSearch: '',
        productResults: [],
        showProductResults: false,
        items: [],
        _keyCounter: 0,
        discountType: 'none',
        overallDiscountType: 'percentage',
        overallDiscountValue: 0,
        submitting: false,
        formError: '',

        init() {
            // initialization logic if any
        },

        searchProducts() {
            const q = this.productSearch.trim().toLowerCase();
            if (q.length < 1) {
                this.productResults = [];
                this.showProductResults = false;
                return;
            }
            this.showProductResults = true;
            this.productResults = this.allProducts.filter(p =>
                p.name.toLowerCase().includes(q) ||
                (p.brand && p.brand.name && p.brand.name.toLowerCase().includes(q)) ||
                (p.category && p.category.name && p.category.name.toLowerCase().includes(q)) ||
                (p.barcode && p.barcode.toLowerCase().includes(q))
            );
        },

        addProduct(product) {
            this.showProductResults = false;
            this.productSearch = '';
            this.productResults = [];

            this.items.push({
                _key: ++this._keyCounter,
                productId: product.id,
                productName: product.name,
                productBrand: product.brand ? product.brand.name : '',
                productDescription: product.description || '',
                costPrice: 0,
                sellingPrice: 0,
                quantity: 1,
                itemDiscountType: 'none',
                itemDiscountValue: 0,
            });
        },

        removeItem(idx) {
            this.items.splice(idx, 1);
        },

        validateItemQuantity(idx) {
            const item = this.items[idx];
            if (item.quantity < 1) item.quantity = 1;
        },

        getItemDiscount(item) {
            const sub = item.costPrice * item.quantity;
            if (item.itemDiscountType === 'percentage' && item.itemDiscountValue > 0) {
                return Math.min(sub, sub * item.itemDiscountValue / 100);
            }
            if (item.itemDiscountType === 'amount' && item.itemDiscountValue > 0) {
                return Math.min(sub, item.itemDiscountValue);
            }
            return 0;
        },

        getItemTotal(item) {
            const sub = item.costPrice * item.quantity;
            return Math.max(0, sub - this.getItemDiscount(item));
        },

        calcSubtotal() {
            return this.items.reduce((sum, item) => sum + item.costPrice * item.quantity, 0);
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
                this.formError = 'Please add at least one item to the GRN.';
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            for (let i = 0; i < this.items.length; i++) {
                const item = this.items[i];
                if (item.quantity < 1) {
                    this.formError = `Invalid quantity for "${item.productName}".`;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
            }

            this.submitting = true;
            document.getElementById('grn-create-form').submit();
        }
    };
}
</script>
@endsection
