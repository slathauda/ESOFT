@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto w-full" x-data="invoiceShowData()">

    @if(session('auto_print_invoice') == $invoice->id)
    <script>
        window.addEventListener('DOMContentLoaded', function () {
            @if($printerName)
                window.open('{{ route('invoices.print.preview', $invoice) }}', '_blank');
            @elseif(!auth()->user()->isCashier())
                window.open('{{ route('invoices.print', $invoice) }}', '_blank');
            @endif
        });
    </script>
    @endif

    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('invoices.index') }}" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">{{ $invoice->invoice_number }}</h1>
                <p class="text-sm text-gray-500">{{ $invoice->invoice_date->format('M d, Y') }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap justify-end">
            @if($invoice->status === 'draft')
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-yellow-100 text-yellow-700">Draft</span>
            @elseif($invoice->status === 'paid')
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-green-100 text-green-700">Paid</span>
            @elseif($invoice->status === 'cancelled')
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-red-100 text-red-700">Cancelled</span>
            @endif
            @if(!auth()->user()->isCashier())
            <a href="{{ route('invoices.print', $invoice) }}"
               target="_blank"
               class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Print PDF
            </a>
            @endif
        </div>
    </div>

    <!-- Action Bar (Draft only) -->
    @if($invoice->status === 'draft')
    <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 mb-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3" id="pay">
        <div>
            <p class="font-semibold text-yellow-800">Invoice Pending Payment</p>
            <p class="text-sm text-yellow-600">Total: <strong>Rs. {{ number_format($invoice->total_amount, 2) }}</strong></p>
        </div>
        <div class="flex gap-3">
            <button @click="paymentModal = true"
                    class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-5 rounded-lg text-sm transition-colors">
                Pay Invoice
            </button>
            @can('cancel', $invoice)
            <button type="button" @click="cancelModal = true"
                    class="bg-white border border-red-300 text-red-600 hover:bg-red-50 font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
                Cancel Invoice
            </button>
            @endcan
        </div>
    </div>
    @endif

    <!-- Paid Info -->
    @if($invoice->status === 'paid')
    <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-5">
        <div class="flex items-center gap-3">
            <div class="text-green-600">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <p class="font-semibold text-green-800">Payment Received</p>
                <p class="text-sm text-green-600">
                    @if($invoice->payment_method === 'split')
                        Split Payment ({{ $invoice->invoicePayments->map(fn($p) => ucwords(str_replace('_', ' ', $p->payment_method)))->join(', ') }})
                    @else
                        {{ ucwords(str_replace('_', ' ', $invoice->payment_method)) }}
                    @endif
                    &middot; {{ $invoice->paid_at?->format('M d, Y h:i A') }}
                </p>
            </div>
        </div>
        @can('cancel', $invoice)
        <div class="mt-3">
            <button type="button" @click="cancelModal = true"
                    class="bg-white border border-red-300 text-red-600 hover:bg-red-50 font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
                Cancel Invoice
            </button>
        </div>
        @endcan
    </div>
    @endif

    <!-- Cancellation Details -->
    @if($invoice->status === 'cancelled' && $invoice->cancellation_reason)
    <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-5">
        <p class="font-semibold text-red-800 mb-1">Cancellation Reason</p>
        <p class="text-sm text-red-700">{{ $invoice->cancellation_reason }}</p>
        @if($invoice->cancelledByUser)
        <p class="text-xs text-red-500 mt-1">
            Cancelled by {{ $invoice->cancelledByUser->name }}
            @if($invoice->cancelled_at)
                &middot; {{ $invoice->cancelled_at->format('M d, Y h:i A') }}
            @endif
        </p>
        @endif
    </div>
    @endif

    <!-- Customer Details -->
    @if($invoice->customer_name || $invoice->customer_contact || $invoice->customer_address || $invoice->customer_note)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-5">
        <h3 class="font-bold text-gray-800 mb-3 text-base">Customer Details</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            @if($invoice->customer_name)
            <div>
                <p class="text-xs text-gray-500 font-medium uppercase tracking-wider">Name</p>
                <p class="font-semibold text-gray-800 mt-0.5">{{ $invoice->customer_name }}</p>
            </div>
            @endif
            @if($invoice->customer_contact)
            <div>
                <p class="text-xs text-gray-500 font-medium uppercase tracking-wider">Contact</p>
                <p class="font-semibold text-gray-800 mt-0.5">{{ $invoice->customer_contact }}</p>
            </div>
            @endif
            @if($invoice->customer_address)
            <div class="sm:col-span-2">
                <p class="text-xs text-gray-500 font-medium uppercase tracking-wider">Address</p>
                <p class="text-gray-700 mt-0.5">{{ $invoice->customer_address }}</p>
            </div>
            @endif
            @if($invoice->customer_note)
            <div class="sm:col-span-2">
                <p class="text-xs text-gray-500 font-medium uppercase tracking-wider">Note</p>
                <p class="text-gray-700 mt-0.5 italic">{{ $invoice->customer_note }}</p>
            </div>
            @endif
        </div>
    </div>
    @endif

    <!-- Invoice Items -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-5">
        <h3 class="font-bold text-gray-800 mb-4 text-base">Items</h3>

        @php
            $groupedItems = $invoice->invoiceItems->groupBy('product_id');
        @endphp

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-gray-500 uppercase border-b border-gray-100">
                    <tr>
                        <th class="pb-3 text-left font-semibold">Product / Batch</th>
                        <th class="pb-3 text-center font-semibold">Qty</th>
                        <th class="pb-3 text-right font-semibold">Unit Price</th>
                        <th class="pb-3 text-right font-semibold">Subtotal</th>
                        <th class="pb-3 text-right font-semibold">Discount</th>
                        <th class="pb-3 text-right font-semibold">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($groupedItems as $productId => $productItems)
                        @php $first = $productItems->first(); @endphp
                        <tr class="border-b border-gray-50">
                            <td class="py-3 pr-3" colspan="6">
                                <p class="font-bold text-gray-800 text-sm">{{ $first->product->name }}</p>
                                @if($first->product->brand)
                                    <p class="text-xs text-blue-500 font-semibold uppercase tracking-wide">{{ $first->product->brand->name }}</p>
                                @endif
                                @if($first->product->category)
                                    <p class="text-xs text-gray-500 bg-gray-100 px-2 py-0.5 rounded inline-block mt-0.5">{{ $first->product->category->name }}</p>
                                @endif
                                @if($first->product->description)
                                    <p class="text-xs text-gray-400 mt-1">{{ $first->product->description }}</p>
                                @endif
                            </td>
                        </tr>
                        @foreach($productItems as $item)
                        <tr class="border-b border-gray-50 last:border-0 bg-gray-50/30">
                            <td class="py-2 pl-6 pr-3 text-xs text-gray-500">
                                @if($item->grnItem)
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                        GRN-{{ $item->grnItem->grn->grn_number }} &middot; {{ $item->grnItem->grn->grn_date->format('M d, Y') }}
                                    </span>
                                @else
                                    <span class="text-gray-400 italic">Batch unlinked</span>
                                @endif
                            </td>
                            <td class="py-2 text-center font-medium text-gray-700">{{ $item->quantity }}</td>
                            <td class="py-2 text-right text-gray-600">Rs. {{ number_format($item->selling_price, 2) }}</td>
                            <td class="py-2 text-right text-gray-600">Rs. {{ number_format($item->subtotal, 2) }}</td>
                            <td class="py-2 text-right text-green-600">
                                @if($item->discount > 0)
                                    - Rs. {{ number_format($item->discount, 2) }}
                                    @if($item->item_discount_percentage)
                                        <span class="text-xs text-gray-400">({{ $item->item_discount_percentage }}%)</span>
                                    @endif
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="py-2 text-right font-bold text-gray-800">Rs. {{ number_format($item->total, 2) }}</td>
                        </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards -->
        <div class="md:hidden space-y-4">
            @foreach($groupedItems as $productId => $productItems)
                @php $first = $productItems->first(); @endphp
                <div class="border border-gray-100 rounded-xl overflow-hidden">
                    <div class="bg-gray-50 px-4 py-3">
                        <p class="font-bold text-gray-800">{{ $first->product->name }}</p>
                        @if($first->product->brand)
                            <p class="text-xs text-blue-500 font-bold uppercase tracking-wide">{{ $first->product->brand->name }}</p>
                        @endif
                        @if($first->product->category)
                            <p class="text-xs text-gray-500 bg-white px-2 py-0.5 rounded inline-block mt-1">{{ $first->product->category->name }}</p>
                        @endif
                        @if($first->product->description)
                            <p class="text-xs text-gray-400 mt-2">{{ $first->product->description }}</p>
                        @endif
                    </div>
                    @foreach($productItems as $item)
                    <div class="px-4 py-3 border-t border-gray-50">
                        @if($item->grnItem)
                            <p class="text-xs text-gray-400 mb-2">GRN-{{ $item->grnItem->grn->grn_number }} &middot; {{ $item->grnItem->grn->grn_date->format('M d, Y') }}</p>
                        @endif
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <div>
                                <p class="text-xs text-gray-400">Qty × Price</p>
                                <p class="font-medium text-gray-700">{{ $item->quantity }} × Rs. {{ number_format($item->selling_price, 2) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-400">Item Total</p>
                                <p class="font-bold text-gray-800">Rs. {{ number_format($item->total, 2) }}</p>
                                @if($item->discount > 0)
                                    <p class="text-xs text-green-600">-Rs. {{ number_format($item->discount, 2) }} disc.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    @if($invoice->productReturn && $invoice->productReturn->returnItems->isNotEmpty())
    <div class="bg-white rounded-xl shadow-sm border border-rose-100 p-5 mb-5">
        <div class="flex items-center justify-between gap-2 mb-4">
            <h3 class="font-bold text-gray-800 text-base">Returned Items</h3>
            <div class="text-right">
                <p class="text-xs text-rose-500 font-semibold uppercase tracking-wide">{{ $invoice->productReturn->return_number }}</p>
                <p class="text-sm font-bold text-rose-700">- Rs. {{ number_format($invoice->productReturn->return_amount, 2) }}</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-rose-600 uppercase border-b border-rose-100">
                    <tr>
                        <th class="pb-2 text-left font-semibold">Product</th>
                        <th class="pb-2 text-left font-semibold">From Invoice</th>
                        <th class="pb-2 text-center font-semibold">Qty</th>
                        <th class="pb-2 text-center font-semibold">Condition</th>
                        <th class="pb-2 text-right font-semibold">Unit Price</th>
                        <th class="pb-2 text-right font-semibold">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-rose-50">
                    @foreach($invoice->productReturn->returnItems as $returnItem)
                    <tr>
                        <td class="py-2.5">
                            <p class="font-semibold text-gray-800">{{ $returnItem->product?->name ?? '—' }}</p>
                            @if($returnItem->remark)
                                <p class="text-xs text-gray-500 mt-0.5">Remark: {{ $returnItem->remark }}</p>
                            @endif
                        </td>
                        <td class="py-2.5 text-gray-500">
                            @if($returnItem->originalInvoice)
                                {{ $returnItem->originalInvoice->invoice_number }}
                            @else
                                <span class="text-gray-400 italic">—</span>
                            @endif
                        </td>
                        <td class="py-2.5 text-center font-medium text-gray-700">{{ $returnItem->quantity }}</td>
                        <td class="py-2.5 text-center">
                            @if($returnItem->condition === 'good')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Good</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">Damaged</span>
                            @endif
                        </td>
                        <td class="py-2.5 text-right text-gray-600">Rs. {{ number_format($returnItem->selling_price, 2) }}</td>
                        <td class="py-2.5 text-right font-bold text-rose-700">- Rs. {{ number_format($returnItem->subtotal, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Summary -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-5">
        <h3 class="font-bold text-gray-800 mb-4 text-base">Summary</h3>
        <div class="space-y-2 text-sm max-w-xs ml-auto">
            <div class="flex justify-between text-gray-600">
                <span>Subtotal</span>
                <span>Rs. {{ number_format($invoice->subtotal, 2) }}</span>
            </div>
            @if($invoice->total_discount > 0)
                @php
                    $itemDiscount = $invoice->invoiceItems->sum('discount');
                    $overallDiscount = $invoice->total_discount - $itemDiscount;
                @endphp
                @if($itemDiscount > 0)
                <div class="flex justify-between text-green-600">
                    <span>Item Discounts</span>
                    <span>- Rs. {{ number_format($itemDiscount, 2) }}</span>
                </div>
                @endif
                @if($overallDiscount > 0)
                <div class="flex justify-between text-green-600">
                    <span>
                        Overall Discount
                        @if($invoice->discount_percentage)
                            <span class="text-xs">({{ $invoice->discount_percentage }}%)</span>
                        @endif
                    </span>
                    <span>- Rs. {{ number_format($overallDiscount, 2) }}</span>
                </div>
                @endif
            @endif
            @if($invoice->return_amount > 0)
            <div class="flex justify-between text-rose-600">
                <span>Returns</span>
                <span>- Rs. {{ number_format($invoice->return_amount, 2) }}</span>
            </div>
            @endif
            <div class="border-t border-gray-100 pt-3 flex justify-between">
                <span class="text-base font-bold text-gray-800">Total Amount</span>
                <span class="text-lg font-bold text-blue-700">Rs. {{ number_format($invoice->total_amount, 2) }}</span>
            </div>
            @if($invoice->status === 'paid')
            @if($invoice->payment_method === 'split')
            <div class="text-green-700 bg-green-50 rounded-lg px-3 py-2 space-y-1">
                <div class="flex justify-between">
                    <span class="font-medium">Payment Method</span>
                    <span class="font-bold">Split Payment</span>
                </div>
                @foreach($invoice->invoicePayments as $payment)
                <div class="flex justify-between text-sm">
                    <span class="capitalize">{{ ucwords(str_replace('_', ' ', $payment->payment_method)) }}</span>
                    <span>Rs. {{ number_format($payment->amount, 2) }}</span>
                </div>
                @endforeach
            </div>
            @else
            <div class="flex justify-between text-green-700 bg-green-50 rounded-lg px-3 py-2">
                <span class="font-medium">Payment Method</span>
                <span class="font-bold capitalize">{{ ucwords(str_replace('_', ' ', $invoice->payment_method)) }}</span>
            </div>
            @endif
            @endif
        </div>
    </div>

    <!-- Payment Modal -->
    <div x-show="paymentModal"
     x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
     style="display:none;">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md"
         @click.away="paymentModal = false">

        <div class="p-6 border-b border-gray-100">
            <h2 class="font-bold text-gray-800 text-xl">Confirm Payment</h2>
            <p class="text-sm text-gray-500 mt-1">{{ $invoice->invoice_number }}</p>
        </div>

        <form id="pay-invoice-form" action="{{ route('invoices.pay', $invoice) }}" method="POST">
            @csrf
            <div class="p-6">
                <p class="text-sm font-medium text-gray-700 mb-4">Select Payment Method</p>
                <div class="space-y-3">
                    <label class="flex items-center gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all"
                           :class="paymentMethod === 'cash' ? 'border-green-500 bg-green-50' : 'border-gray-200 hover:border-green-300'">
                        <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="text-green-600">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Cash</p>
                                <p class="text-xs text-gray-500">Physical currency</p>
                            </div>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all"
                           :class="paymentMethod === 'card' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-blue-300'">
                        <input type="radio" name="payment_method" value="card" x-model="paymentMethod" class="text-blue-600">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Card</p>
                                <p class="text-xs text-gray-500">Debit or credit card</p>
                            </div>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all"
                           :class="paymentMethod === 'bank_transfer' ? 'border-indigo-500 bg-indigo-50' : 'border-gray-200 hover:border-indigo-300'">
                        <input type="radio" name="payment_method" value="bank_transfer" x-model="paymentMethod" class="text-indigo-600">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path></svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Bank Transfer</p>
                                <p class="text-xs text-gray-500">Wire transfer or NEFT</p>
                            </div>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all"
                           :class="paymentMethod === 'split' ? 'border-purple-500 bg-purple-50' : 'border-gray-200 hover:border-purple-300'">
                        <input type="radio" name="payment_method" value="split" x-model="paymentMethod" class="text-purple-600">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center text-purple-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Split Payment</p>
                                <p class="text-xs text-gray-500">Multiple payment methods</p>
                            </div>
                        </div>
                    </label>
                </div>

                <!-- Split Payment Builder — only rendered when split is selected, so hidden inputs never leak into non-split submissions -->
                <template x-if="paymentMethod === 'split'">
                    <div class="mt-4 border border-purple-200 rounded-xl bg-purple-50 p-4">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-sm font-semibold text-purple-700">Split Payment Entries</span>
                            <div class="text-sm tabular-nums" :class="calcSplitRemaining() > 0.001 ? 'text-red-600 font-semibold' : 'text-green-700 font-semibold'">
                                Remaining: <span x-text="'Rs. ' + formatSplitNum(Math.max(0, calcSplitRemaining()))"></span>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <template x-for="(payment, index) in splitPayments" :key="index">
                                <div class="flex items-center gap-2">
                                    <select x-model="payment.method" class="flex-shrink-0 rounded-lg border border-gray-300 py-2 px-2 text-sm focus:ring-2 focus:ring-purple-400">
                                        <template x-for="m in availableSplitMethods(index)" :key="m">
                                            <option :value="m" x-text="m === 'bank_transfer' ? 'Bank Transfer' : (m.charAt(0).toUpperCase() + m.slice(1))"></option>
                                        </template>
                                    </select>
                                    <input type="number" x-model="payment.amount" step="any" min="0" placeholder="0.00"
                                        class="flex-1 min-w-0 rounded-lg border border-gray-300 py-2 px-3 text-sm focus:ring-2 focus:ring-purple-400">
                                    <button type="button" @click="removeSplitPayment(index)" :disabled="splitPayments.length <= 2"
                                        class="text-red-400 hover:text-red-600 disabled:text-gray-300 disabled:cursor-not-allowed p-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                    <!-- Hidden inputs for form submission -->
                                    <input type="hidden" :name="`split_payments[${index}][method]`" :value="payment.method">
                                    <input type="hidden" :name="`split_payments[${index}][amount]`" :value="payment.amount">
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="addSplitPayment()" :disabled="splitPayments.length >= 3"
                            class="mt-3 text-sm text-purple-600 hover:text-purple-800 disabled:text-gray-400 disabled:cursor-not-allowed font-medium">
                            + Add payment method
                        </button>
                    </div>
                </template>

                <div class="mt-5 bg-gray-50 rounded-xl p-4">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Amount to Collect</span>
                        <span class="text-xl sm:text-2xl font-bold text-blue-700">Rs. {{ number_format($invoice->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="p-6 pt-0 flex gap-3">
                <button type="button" @click="confirmPayment()"
                        class="flex-1 bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-xl transition-colors">
                    Confirm Payment
                </button>
                <button type="button" @click="paymentModal = false"
                        class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-3 px-6 rounded-xl transition-colors">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

    <!-- Cancel Invoice Modal -->
    <div x-show="cancelModal"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
         style="display:none;">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md"
             @click.away="cancelModal = false">
            <div class="p-6 border-b border-gray-100">
                <h2 class="font-bold text-gray-800 text-xl">Cancel Invoice</h2>
                <p class="text-sm text-gray-500 mt-1">{{ $invoice->invoice_number }}</p>
            </div>
            <form action="{{ route('invoices.cancel', $invoice) }}" method="POST">
                @csrf
                <div class="p-6">
                    @if($invoice->status === 'paid')
                    <div class="mb-4 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-sm text-amber-800">
                        <strong>Note:</strong> This is a paid invoice. Cancelling will reverse all stock deductions.
                    </div>
                    @endif
                    @error('cancellation_reason')
                    <div class="mb-3 bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-700">
                        {{ $message }}
                    </div>
                    @enderror
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Reason for Cancellation <span class="text-red-500">*</span>
                    </label>
                    <textarea name="cancellation_reason" rows="4" required minlength="5" maxlength="1000"
                              placeholder="Enter the reason for cancelling this invoice..."
                              class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-red-400 focus:border-red-400 resize-none">{{ old('cancellation_reason') }}</textarea>
                    <p class="text-xs text-gray-400 mt-1">Minimum 5 characters required.</p>
                </div>
                <div class="p-6 pt-0 flex gap-3">
                    <button type="submit"
                            class="flex-1 bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-xl transition-colors">
                        Confirm Cancellation
                    </button>
                    <button type="button" @click="cancelModal = false"
                            class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-3 px-6 rounded-xl transition-colors">
                        Go Back
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function invoiceShowData() {
    return {
        paymentModal: false,
        cancelModal: false,
        paymentMethod: 'cash',

        init() {
            if (window.location.hash === '#cancel' || {{ $errors->has('cancellation_reason') ? 'true' : 'false' }}) {
                this.cancelModal = true;
            }
        },
        splitPayments: [{ method: 'cash', amount: '' }, { method: 'card', amount: '' }],
        splitError: '',
        totalAmount: {{ $invoice->total_amount }},

        splitMethodsUsed() {
            return this.splitPayments.map(p => p.method);
        },

        availableSplitMethods(index) {
            const all = ['cash', 'card', 'bank_transfer'];
            const used = this.splitMethodsUsed();
            return all.filter(m => m === this.splitPayments[index].method || !used.includes(m));
        },

        addSplitPayment() {
            const all = ['cash', 'card', 'bank_transfer'];
            const used = this.splitMethodsUsed();
            const next = all.find(m => !used.includes(m));
            if (next) {
                this.splitPayments.push({ method: next, amount: '' });
            }
        },

        removeSplitPayment(index) {
            if (this.splitPayments.length > 2) {
                this.splitPayments.splice(index, 1);
            }
        },

        calcSplitTotal() {
            return this.splitPayments.reduce((sum, p) => sum + (parseFloat(p.amount) || 0), 0);
        },

        calcSplitRemaining() {
            return this.totalAmount - this.calcSplitTotal();
        },

        formatSplitNum(val) {
            return parseFloat(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        confirmPayment() {
            this.splitError = '';
            if (this.paymentMethod === 'split') {
                for (const p of this.splitPayments) {
                    const amt = parseFloat(p.amount);
                    if (Number.isNaN(amt) || amt <= 0) {
                        alert('All split payment amounts must be greater than zero.');
                        return;
                    }
                }
                if (this.calcSplitRemaining() > 0.001) {
                    alert('Split payments must cover the full invoice total of Rs. ' + this.formatSplitNum(this.totalAmount) + '.');
                    return;
                }
            }
            this.$el.closest('div[x-data]').querySelector('#pay-invoice-form').submit();
        },
    };
}
</script>

@endsection
