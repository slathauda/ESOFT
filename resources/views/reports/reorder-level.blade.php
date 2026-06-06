@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">

    {{-- Header --}}
    <div class="mb-6 flex items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ route('reports.index') }}" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Reorder Level Report</h1>
                    <p class="text-xs text-gray-400 mt-0.5">Products at or below their reorder level, grouped by supplier</p>
                </div>
            </div>
        </div>
        <a href="{{ route('reports.reorder-level.pdf') }}"
           class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-amber-600 rounded-lg hover:bg-amber-700 focus:ring-4 focus:ring-amber-300 transition-colors flex-shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
            </svg>
            <span class="hidden sm:inline">Download PDF</span>
            <span class="sm:hidden">PDF</span>
        </a>
    </div>

    {{-- Summary bar --}}
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 sm:p-5 mb-6 flex items-center gap-4">
        <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
        </div>
        <div>
            @if($totalProducts > 0)
                <p class="text-base sm:text-lg font-bold text-amber-800">{{ $totalProducts }} {{ Str::plural('product', $totalProducts) }} need reordering</p>
                <p class="text-xs text-amber-600 mt-0.5">These products are at or below their configured reorder level.</p>
            @else
                <p class="text-base sm:text-lg font-bold text-green-800">All products are above their reorder levels</p>
                <p class="text-xs text-green-600 mt-0.5">No action required at this time.</p>
            @endif
        </div>
    </div>

    @if($groupedBySupplier->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="text-gray-300 mb-3">
                <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <p class="text-gray-500 font-medium">All products are above their reorder levels.</p>
            <p class="text-sm text-gray-400 mt-1">Nothing to reorder right now.</p>
        </div>
    @else
        <div class="space-y-6">
            @foreach($groupedBySupplier as $supplierName => $rows)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    {{-- Supplier header --}}
                    <div class="px-5 py-3 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                            <span class="font-semibold text-gray-800 text-sm sm:text-base">{{ $supplierName }}</span>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                            {{ $rows->count() }} {{ Str::plural('item', $rows->count()) }}
                        </span>
                    </div>

                    {{-- Desktop table --}}
                    <div class="hidden sm:block overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                                    <th class="px-5 py-3">Product</th>
                                    <th class="px-5 py-3">Category</th>
                                    <th class="px-5 py-3 text-right">Current Stock</th>
                                    <th class="px-5 py-3 text-right">Reorder Level</th>
                                    <th class="px-5 py-3 text-right">Stock Gap</th>
                                    <th class="px-5 py-3 text-right">Last GRN Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @foreach($rows as $row)
                                    <tr class="{{ $row['current_stock'] <= 0 ? 'bg-red-50' : 'bg-yellow-50/40' }} hover:bg-opacity-80 transition-colors">
                                        <td class="px-5 py-3">
                                            <p class="font-semibold text-gray-800">{{ $row['product']->name }}</p>
                                            @if($row['product']->description)
                                                <p class="text-xs text-gray-400 mt-0.5 truncate max-w-xs">{{ $row['product']->description }}</p>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-gray-500">{{ $row['product']->category?->name ?? '—' }}</td>
                                        <td class="px-5 py-3 text-right">
                                            @if($row['current_stock'] <= 0)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                                    Out of Stock
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                    {{ number_format($row['current_stock']) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-right text-gray-600 font-medium">{{ number_format($row['reorder_level']) }}</td>
                                        <td class="px-5 py-3 text-right">
                                            <span class="font-semibold text-red-600">+{{ number_format($row['stock_gap']) }}</span>
                                        </td>
                                        <td class="px-5 py-3 text-right text-gray-500 text-xs">
                                            {{ $row['last_grn_date'] ? \Carbon\Carbon::parse($row['last_grn_date'])->format('d M Y') : '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile cards --}}
                    <div class="sm:hidden divide-y divide-gray-100">
                        @foreach($rows as $row)
                            <div class="p-4 {{ $row['current_stock'] <= 0 ? 'bg-red-50' : 'bg-yellow-50/30' }}">
                                <div class="flex items-start justify-between gap-3 mb-2">
                                    <div>
                                        <p class="font-semibold text-gray-800 text-sm">{{ $row['product']->name }}</p>
                                        <p class="text-xs text-gray-500 mt-0.5">{{ $row['product']->category?->name ?? 'Uncategorized' }}</p>
                                    </div>
                                    @if($row['current_stock'] <= 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 flex-shrink-0">Out of Stock</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800 flex-shrink-0">{{ number_format($row['current_stock']) }} in stock</span>
                                    @endif
                                </div>
                                <div class="grid grid-cols-3 gap-2 text-xs mt-2">
                                    <div>
                                        <p class="text-gray-400 uppercase tracking-wide font-semibold text-[10px]">Reorder At</p>
                                        <p class="font-semibold text-gray-700 mt-0.5">{{ number_format($row['reorder_level']) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-400 uppercase tracking-wide font-semibold text-[10px]">Gap</p>
                                        <p class="font-semibold text-red-600 mt-0.5">+{{ number_format($row['stock_gap']) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-gray-400 uppercase tracking-wide font-semibold text-[10px]">Last GRN</p>
                                        <p class="font-medium text-gray-600 mt-0.5">{{ $row['last_grn_date'] ? \Carbon\Carbon::parse($row['last_grn_date'])->format('d M Y') : '—' }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
