@extends('layouts.app')

@section('content')
@php
    $pickingLabel = strtoupper($stockPickingType ?? 'fifo');
@endphp
<div class="max-w-6xl mx-auto w-full">

    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Stock Levels</h1>
            <p class="text-sm text-gray-400 mt-0.5">Current available inventory by product</p>
        </div>
        <div class="text-right">
            <p class="text-xs text-gray-400 uppercase tracking-wider font-medium">Total products</p>
            <p class="text-xl sm:text-2xl font-bold text-blue-600">{{ $stockRows->count() }}</p>
        </div>
    </div>

    @if($stockRows->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="text-gray-300 mb-3">
                <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
            </div>
            <p class="text-gray-500 font-medium">No products found.</p>
        </div>
    @else

    {{-- ================= DESKTOP TABLE ================= --}}
    <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden"
         x-data="{ expanded: null }">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                    <th class="px-5 py-3 w-8"></th>
                    <th class="px-5 py-3">Product</th>
                    <th class="px-5 py-3">Brand</th>
                    <th class="px-5 py-3">Category</th>
                    <th class="px-5 py-3 text-right">Qty</th>
                    <th class="px-5 py-3 text-right">{{ $pickingLabel }} sell price</th>
                    <th class="px-5 py-3 text-right">{{ $pickingLabel }} cost price</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($stockRows as $i => $row)
                    @php
                        $product = $row['product'];
                        $inStock = $row['total_available'] > 0;
                    @endphp
                    {{-- Product row --}}
                    <tr class="hover:bg-gray-50 transition-colors cursor-pointer"
                        @click="expanded = expanded === {{ $i }} ? null : {{ $i }}">
                        <td class="px-5 py-3 text-gray-400">
                            <svg class="w-4 h-4 transition-transform duration-200"
                                 :class="expanded === {{ $i }} ? 'rotate-90' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </td>
                        <td class="px-5 py-3">
                            <p class="font-semibold text-gray-800">{{ $product->name }}</p>
                            @if($product->description)
                                <p class="text-xs text-gray-400 mt-0.5 truncate max-w-xs">{{ $product->description }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-gray-500">{{ $product->brand?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ $product->category?->name ?? '—' }}</td>
                        <td class="px-5 py-3 text-right">
                            @if($row['total_available'] <= 0)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-500">
                                    Out of stock
                                </span>
                            @elseif($product->reorder_level !== null && $row['total_available'] <= $product->reorder_level)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                    Low Stock ({{ number_format($row['total_available']) }})
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                    {{ number_format($row['total_available']) }}
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right font-medium text-gray-700">
                            {{ $row['picking_selling_price'] !== null ? 'Rs. ' . number_format($row['picking_selling_price'], 2) : '—' }}
                        </td>
                        <td class="px-5 py-3 text-right text-gray-500">
                            {{ $row['picking_cost_price'] !== null ? 'Rs. ' . number_format($row['picking_cost_price'], 2) : '—' }}
                        </td>
                    </tr>

                    {{-- Expanded batch detail row --}}
                    <tr x-show="expanded === {{ $i }}"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        style="display:none;">
                        <td colspan="7" class="px-5 pb-4 pt-0 bg-gray-50">
                            @if(count($row['batches']) === 0)
                                <p class="text-xs text-gray-400 italic py-2">No active stock batches.</p>
                            @else
                                <div class="mt-2 rounded-lg overflow-hidden border border-gray-200">
                                    <table class="w-full text-xs">
                                        <thead>
                                            <tr class="bg-gray-100 text-gray-500 font-semibold uppercase tracking-wider">
                                                <th class="px-4 py-2 text-left">GRN #</th>
                                                <th class="px-4 py-2 text-left">Date</th>
                                                <th class="px-4 py-2 text-right">Available qty</th>
                                                <th class="px-4 py-2 text-right">Sell price</th>
                                                <th class="px-4 py-2 text-right">Cost price</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-100">
                                            @foreach($row['batches'] as $batchIndex => $batch)
                                                <tr class="{{ $batchIndex === 0 ? 'bg-blue-50' : '' }}">
                                                    <td class="px-4 py-2 font-medium text-gray-700">
                                                        {{ $batch['grn_number'] }}
                                                        @if($batchIndex === 0)
                                                            <span class="ml-1 text-blue-500 text-[10px] font-bold uppercase">{{ $pickingLabel }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-2 text-gray-500">
                                                        {{ \Carbon\Carbon::parse($batch['grn_date'])->format('M d, Y') }}
                                                    </td>
                                                    <td class="px-4 py-2 text-right font-semibold text-gray-800">
                                                        {{ number_format($batch['available']) }}
                                                    </td>
                                                    <td class="px-4 py-2 text-right text-gray-700">
                                                        Rs. {{ number_format($batch['selling_price'], 2) }}
                                                    </td>
                                                    <td class="px-4 py-2 text-right text-gray-500">
                                                        Rs. {{ number_format($batch['cost_price'], 2) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- ================= MOBILE CARDS ================= --}}
    <div class="md:hidden space-y-3" x-data="{ expanded: null }">
        @foreach($stockRows as $i => $row)
            @php
                $product = $row['product'];
                $inStock = $row['total_available'] > 0;
            @endphp
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                {{-- Card header —tap to expand --}}
                <button type="button"
                        class="w-full text-left p-4 flex items-start justify-between gap-3"
                        @click="expanded = expanded === {{ $i }} ? null : {{ $i }}">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="font-bold text-gray-800 text-base">{{ $product->name }}</p>
                            @if($row['total_available'] <= 0)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-500">
                                    Out of stock
                                </span>
                            @elseif($product->reorder_level !== null && $row['total_available'] <= $product->reorder_level)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                    Low Stock ({{ number_format($row['total_available']) }})
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                    {{ number_format($row['total_available']) }} in stock
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2 mt-1">
                            @if($product->brand)
                                <span class="text-xs text-blue-500 font-semibold uppercase tracking-wide">{{ $product->brand->name }}</span>
                            @endif
                            @if($product->category)
                                <span class="text-xs text-gray-500 bg-gray-100 px-2 py-0.5 rounded">{{ $product->category->name }}</span>
                            @endif
                        </div>
                        @if($inStock)
                            <p class="text-xs text-gray-500 mt-1">
                                {{ $pickingLabel }} sell: <span class="font-semibold text-gray-700">Rs. {{ number_format($row['picking_selling_price'], 2) }}</span>
                                &nbsp;·&nbsp;Cost: <span class="text-gray-500">Rs. {{ number_format($row['picking_cost_price'], 2) }}</span>
                            </p>
                        @endif
                    </div>
                    <svg class="w-5 h-5 text-gray-400 flex-shrink-0 transition-transform duration-200 mt-0.5"
                         :class="expanded === {{ $i }} ? 'rotate-90' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </button>

                {{-- Expanded batches --}}
                <div x-show="expanded === {{ $i }}"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="border-t border-gray-100 px-4 pb-4 pt-3"
                     style="display:none;">
                    @if(count($row['batches']) === 0)
                        <p class="text-xs text-gray-400 italic">No active stock batches.</p>
                    @else
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Batch details</p>
                        <div class="space-y-2">
                            @foreach($row['batches'] as $batchIndex => $batch)
                                <div class="rounded-lg p-3 {{ $batchIndex === 0 ? 'bg-blue-50 border border-blue-100' : 'bg-gray-50 border border-gray-100' }}">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="font-semibold text-gray-800 text-sm">{{ $batch['grn_number'] }}</span>
                                        @if($batchIndex === 0)
                                            <span class="text-blue-500 text-[10px] font-bold uppercase tracking-wider">{{ $pickingLabel }} first</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-400 mb-2">
                                        {{ \Carbon\Carbon::parse($batch['grn_date'])->format('M d, Y') }}
                                    </p>
                                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                                        <div>
                                            <p class="text-gray-400">Qty</p>
                                            <p class="font-bold text-gray-700">{{ number_format($batch['available']) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-gray-400">Sell price</p>
                                            <p class="font-bold text-gray-800">Rs. {{ number_format($batch['selling_price'], 2) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-gray-400">Cost</p>
                                            <p class="font-semibold text-gray-600">Rs. {{ number_format($batch['cost_price'], 2) }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    @if($paginator->hasPages())
        <div class="mt-5 flex items-center justify-between flex-wrap gap-3">
            <p class="text-sm text-gray-500">
                Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }} products
            </p>
            <div class="flex items-center gap-1">
                {{-- Previous --}}
                @if($paginator->onFirstPage())
                    <span class="px-3 py-1.5 rounded-lg text-sm text-gray-300 bg-white border border-gray-200 cursor-not-allowed">
                        &larr; Prev
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}"
                       class="px-3 py-1.5 rounded-lg text-sm text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 transition-colors">
                        &larr; Prev
                    </a>
                @endif

                {{-- Page numbers --}}
                @foreach($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
                    @if($page === $paginator->currentPage())
                        <span class="px-3 py-1.5 rounded-lg text-sm font-semibold bg-blue-600 text-white border border-blue-600">
                            {{ $page }}
                        </span>
                    @elseif(abs($page - $paginator->currentPage()) <= 2 || $page === 1 || $page === $paginator->lastPage())
                        <a href="{{ $url }}"
                           class="px-3 py-1.5 rounded-lg text-sm text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 transition-colors">
                            {{ $page }}
                        </a>
                    @elseif(abs($page - $paginator->currentPage()) === 3)
                        <span class="px-2 text-gray-400 text-sm">…</span>
                    @endif
                @endforeach

                {{-- Next --}}
                @if($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}"
                       class="px-3 py-1.5 rounded-lg text-sm text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 transition-colors">
                        Next &rarr;
                    </a>
                @else
                    <span class="px-3 py-1.5 rounded-lg text-sm text-gray-300 bg-white border border-gray-200 cursor-not-allowed">
                        Next &rarr;
                    </span>
                @endif
            </div>
        </div>
    @endif

    @endif
</div>
@endsection
