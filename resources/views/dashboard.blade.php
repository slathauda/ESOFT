@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">
    <div class="mb-6 sm:mb-8">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">
            @if(auth()->user()->isCashier())
                My Dashboard
            @else
                Inventory Dashboard
            @endif
        </h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">
            @if(auth()->user()->isCashier())
                Your sales activity for today.
            @else
                Overview of your current stock levels and operations.
            @endif
        </p>
    </div>

    @if(auth()->user()->isCashier())
        {{-- Cash Registry Status Banner --}}
        @if(! $todayRegistry)
            <div class="mb-5 bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex gap-3 items-start sm:items-center">
                    <svg class="w-5 h-5 text-amber-500 shrink-0 mt-0.5 sm:mt-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-amber-800">Cash Registry Not Opened</p>
                        <p class="text-xs text-amber-700 mt-0.5">Open your cash registry to start creating invoices today.</p>
                    </div>
                </div>
                <a href="{{ route('cash-registry.create') }}"
                   class="shrink-0 bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold py-2 px-4 rounded-lg transition-colors text-center">
                    Open Registry
                </a>
            </div>
        @elseif($todayRegistry->isClosed())
            <div class="mb-5 bg-gray-50 border border-gray-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex gap-3 items-start sm:items-center">
                    <svg class="w-5 h-5 text-gray-400 shrink-0 mt-0.5 sm:mt-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Registry Closed</p>
                        <p class="text-xs text-gray-500 mt-0.5">Closed at {{ $todayRegistry->closed_at->format('h:i A') }}. No further invoices for today.</p>
                    </div>
                </div>
                <a href="{{ route('cash-registry.show', $todayRegistry) }}"
                   class="shrink-0 border border-gray-300 text-gray-700 hover:bg-gray-100 text-sm font-semibold py-2 px-4 rounded-lg transition-colors text-center">
                    View Summary
                </a>
            </div>
        @else
            <div class="mb-5 bg-green-50 border border-green-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex gap-3 items-start sm:items-center">
                    <svg class="w-5 h-5 text-green-500 shrink-0 mt-0.5 sm:mt-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-green-800">Registry Open</p>
                        <p class="text-xs text-green-700 mt-0.5">Opened at {{ $todayRegistry->opened_at->format('h:i A') }} &bull; Opening balance: Rs. {{ number_format($todayRegistry->opening_balance, 2) }}</p>
                    </div>
                </div>
                <a href="{{ route('cash-registry.index') }}"
                   class="shrink-0 border border-green-300 text-green-700 hover:bg-green-100 text-sm font-semibold py-2 px-4 rounded-lg transition-colors text-center">
                    View Registry
                </a>
            </div>
        @endif

        {{-- Cashier KPI cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 mb-6 sm:mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Today's Sales</h3>
                <p class="text-2xl sm:text-3xl font-bold text-green-600 tabular-nums">Rs. {{ number_format($myTodaySales, 2) }}</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Paid Invoices Today</h3>
                <p class="text-2xl sm:text-3xl font-bold text-blue-600 tabular-nums">{{ $myTodayCount }}</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Draft Invoices</h3>
                <p class="text-2xl sm:text-3xl font-bold tabular-nums {{ $myDraftCount > 0 ? 'text-orange-500' : 'text-gray-400' }}">{{ $myDraftCount }}</p>
            </div>
        </div>

        {{-- Quick action for cashier --}}
        <div class="mb-6">
            @if($todayRegistry && $todayRegistry->isOpen())
                <a href="{{ route('invoices.create') }}"
                   class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold py-2.5 px-5 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    New Invoice
                </a>
            @endif
            <a href="{{ route('invoices.index') }}"
               class="{{ ($todayRegistry && $todayRegistry->isOpen()) ? 'ml-3' : '' }} inline-flex items-center gap-2 border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold py-2.5 px-5 rounded-lg transition-colors">
                My Invoices
            </a>
        </div>

    @else
        {{-- Admin / Super Admin quick stats --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6 sm:mb-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Total Items In Stock</h3>
                <p class="text-2xl sm:text-3xl font-bold text-blue-600 tabular-nums">{{ number_format($totalItemsInStock) }}</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Total Products</h3>
                <p class="text-2xl sm:text-3xl font-bold text-gray-800 tabular-nums">{{ $products->count() }}</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Low Stock Alerts</h3>
                <p class="text-2xl sm:text-3xl font-bold tabular-nums {{ $lowStockCount > 0 ? 'text-red-500' : 'text-green-500' }}">{{ $lowStockCount }}</p>
                <p class="text-[11px] sm:text-xs text-gray-400 mt-1">products at reorder level</p>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5 flex items-center justify-center">
                <a href="{{ route('grns.create') }}" class="w-full h-full min-h-[3.5rem] sm:min-h-[4rem] border-2 border-dashed border-blue-200 rounded-lg flex flex-col items-center justify-center text-blue-600 text-sm font-medium hover:bg-blue-50 transition-colors px-2 text-center">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6 mb-1 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    Receive Goods
                </a>
            </div>
        </div>
    @endif

    {{-- Stock Levels List – visible to all roles --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-gray-50/50">
            <h3 class="text-base sm:text-lg font-bold text-gray-800">Current Stock Levels</h3>
            @if(!auth()->user()->isCashier())
                <a href="{{ route('products.index') }}" class="text-xs sm:text-sm text-blue-600 hover:text-blue-800 font-medium shrink-0">Manage Products &rarr;</a>
            @else
                <a href="{{ route('stock.index') }}" class="text-xs sm:text-sm text-blue-600 hover:text-blue-800 font-medium shrink-0">View full stock &rarr;</a>
            @endif
        </div>

        @if($products->isEmpty())
            <div class="p-8 text-center text-gray-500">
                <p>No products in inventory yet.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-gray-50 text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="p-3 sm:p-4 font-medium text-gray-600">Product Name</th>
                            <th class="p-3 sm:p-4 font-medium text-gray-600 hidden sm:table-cell">Category</th>
                            <th class="p-3 sm:p-4 font-medium text-gray-600 text-right">In Stock</th>
                            <th class="p-3 sm:p-4 font-medium text-gray-600 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($products as $product)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-3 sm:p-4 font-semibold text-gray-800">{{ $product->name }}</td>
                                <td class="p-3 sm:p-4 text-gray-600 hidden sm:table-cell">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">
                                        {{ $product->category->name ?? 'Uncategorized' }}
                                    </span>
                                </td>
                                <td class="p-3 sm:p-4 text-right">
                                    <span class="text-base sm:text-lg font-bold tabular-nums {{ $product->current_stock > 0 ? 'text-gray-800' : 'text-red-500' }}">
                                        {{ $product->current_stock }}
                                    </span>
                                </td>
                                <td class="p-3 sm:p-4 text-center">
                                    @if($product->current_stock <= 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Out of Stock</span>
                                    @elseif($product->reorder_level !== null && $product->current_stock <= $product->reorder_level)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Low Stock</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Healthy</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
