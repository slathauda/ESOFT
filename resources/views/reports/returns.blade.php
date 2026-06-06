@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">

    <!-- Header -->
    <div class="mb-6 flex items-center justify-between flex-wrap gap-3">
        <div>
            <a href="{{ route('reports.index') }}" class="text-xs sm:text-sm text-blue-600 hover:text-blue-800 mb-1 inline-flex items-center gap-1">
                <span aria-hidden="true">←</span> All reports
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Returns Report</h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                {{ $startDate->format('M d, Y') }}
                @if($startDate->toDateString() !== $endDate->toDateString())
                    – {{ $endDate->format('M d, Y') }}
                @endif
            </p>
        </div>
        <a href="#" onclick="window.print()" class="text-xs sm:text-sm text-gray-500 hover:text-gray-700 border border-gray-200 rounded-lg px-3 py-1.5 sm:px-4 sm:py-2 flex items-center gap-1.5 sm:gap-2 transition-colors shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
            Print
        </a>
    </div>

    <!-- Date Range Filter -->
    <form method="GET" action="{{ route('reports.returns') }}">
        <x-date-range-filter :preset="$preset" :start-date="$startDate->format('Y-m-d')" :end-date="$endDate->format('Y-m-d')" />
    </form>

    @if($returns->isEmpty())
        <!-- Empty State -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="text-gray-300 mb-4">
                <svg class="w-14 h-14 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                </svg>
            </div>
            <p class="text-gray-500 font-medium text-base sm:text-lg">No returns for this period</p>
            <p class="text-xs sm:text-sm text-gray-400 mt-1">Try selecting a different date range or process some product returns.</p>
        </div>

    @else

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 mb-6">

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Returns</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-gray-800 mt-1">{{ $returnCount }}</p>
                <p class="text-xs text-gray-400 mt-1">completed</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Refunded</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-rose-600 mt-1">Rs. {{ number_format($totalReturnAmount, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">to customers</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Items Returned</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-gray-800 mt-1">{{ number_format($totalItemsReturned) }}</p>
                <p class="text-xs text-gray-400 mt-1">units</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Restocked</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-green-600 mt-1">{{ number_format($restockedItems) }}</p>
                <p class="text-xs text-gray-400 mt-1">units back in stock</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Written Off</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-red-600 mt-1">{{ number_format($damagedItems) }}</p>
                <p class="text-xs text-gray-400 mt-1">damaged units</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Avg. Return Value</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-gray-800 mt-1">Rs. {{ number_format($avgReturnValue, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">per return</p>
            </div>

        </div>

        <!-- Two-column: Refund Methods + Stock Impact -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">

            <!-- Refund Methods -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-800 mb-4">Refund Methods</h3>
                @if($refundBreakdown->isEmpty())
                    <p class="text-sm text-gray-400 text-center py-4">No refund data</p>
                @else
                    @php
                        $refundColors = [
                            'cash'          => ['bg' => 'bg-green-100',  'text' => 'text-green-700',  'bar' => 'bg-green-500'],
                            'card'          => ['bg' => 'bg-blue-100',   'text' => 'text-blue-700',   'bar' => 'bg-blue-500'],
                            'bank_transfer' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-700', 'bar' => 'bg-purple-500'],
                            'store_credit'  => ['bg' => 'bg-amber-100',  'text' => 'text-amber-700',  'bar' => 'bg-amber-500'],
                        ];
                        $maxRefund = $refundBreakdown->max('amount');
                    @endphp
                    <div class="space-y-4">
                        @foreach($refundBreakdown as $method => $data)
                            @php $colors = $refundColors[$method] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'bar' => 'bg-gray-400']; @endphp
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $colors['bg'] }} {{ $colors['text'] }}">
                                        {{ ucwords(str_replace('_', ' ', $method)) }}
                                    </span>
                                    <div class="text-right">
                                        <p class="text-sm font-bold text-gray-800">Rs. {{ number_format($data['amount'], 2) }}</p>
                                        <p class="text-xs text-gray-400">{{ $data['count'] }} {{ Str::plural('return', $data['count']) }}</p>
                                    </div>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-1.5">
                                    <div class="{{ $colors['bar'] }} h-1.5 rounded-full transition-all"
                                         style="width: {{ $maxRefund > 0 ? ($data['amount'] / $maxRefund) * 100 : 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Stock Impact -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-800 mb-4">Stock Impact</h3>
                @php $totalStockItems = $restockedItems + $damagedItems; @endphp
                @if($totalStockItems === 0)
                    <p class="text-sm text-gray-400 text-center py-4">No stock data</p>
                @else
                    <div class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-700">Restocked (Good)</span>
                                <div class="text-right">
                                    <p class="text-sm font-bold text-green-700">{{ number_format($restockedItems) }} units</p>
                                    <p class="text-xs text-gray-400">returned to inventory</p>
                                </div>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-1.5">
                                <div class="bg-green-500 h-1.5 rounded-full transition-all"
                                     style="width: {{ $totalStockItems > 0 ? ($restockedItems / $totalStockItems) * 100 : 0 }}%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">Written Off (Damaged)</span>
                                <div class="text-right">
                                    <p class="text-sm font-bold text-red-700">{{ number_format($damagedItems) }} units</p>
                                    <p class="text-xs text-gray-400">not restocked</p>
                                </div>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-1.5">
                                <div class="bg-red-500 h-1.5 rounded-full transition-all"
                                     style="width: {{ $totalStockItems > 0 ? ($damagedItems / $totalStockItems) * 100 : 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Returns Detail Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-800">Returns in Period</h3>
                <span class="text-sm text-gray-500">{{ $returns->count() }} {{ Str::plural('record', $returns->count()) }}</span>
            </div>

            <!-- Desktop -->
            <div class="hidden md:block">
                <div class="space-y-4">
                    @foreach($returns as $return)
                        @php
                            $statusColors = [
                                'completed' => 'bg-green-100 text-green-700',
                                'draft'     => 'bg-yellow-100 text-yellow-700',
                                'cancelled' => 'bg-gray-100 text-gray-600',
                            ];
                            $statusColor = $statusColors[$return->status] ?? 'bg-gray-100 text-gray-600';
                        @endphp
                        <div class="border border-gray-100 rounded-xl overflow-hidden">
                            <!-- Return Header Row -->
                            <div class="flex items-center gap-3 px-4 py-3 bg-gray-50 border-b border-gray-100 flex-wrap">
                                <span class="font-bold text-gray-800 text-sm">{{ $return->return_number }}</span>
                                <span class="text-xs text-gray-400">{{ $return->return_date->format('M d, Y') }}</span>
                                @if($return->customer_name)
                                    <span class="text-xs text-gray-500">· {{ $return->customer_name }}</span>
                                @endif
                                @if($return->invoice)
                                    <a href="{{ route('invoices.show', $return->invoice) }}" class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                                        {{ $return->invoice->invoice_number }}
                                    </a>
                                @endif
                                <span class="ml-auto flex items-center gap-2">
                                    @if($return->refund_method)
                                        <span class="text-xs text-gray-500">{{ ucwords(str_replace('_', ' ', $return->refund_method)) }}</span>
                                    @endif
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $statusColor }}">
                                        {{ ucfirst($return->status) }}
                                    </span>
                                    <span class="font-bold text-gray-800 text-sm tabular-nums">Rs. {{ number_format($return->return_amount, 2) }}</span>
                                </span>
                            </div>

                            <!-- Return Items -->
                            @if($return->returnItems->isNotEmpty())
                                <table class="w-full text-sm">
                                    <thead class="text-xs text-gray-400 uppercase border-b border-gray-50">
                                        <tr>
                                            <th class="pb-2 pt-2 px-4 text-left font-semibold">Product</th>
                                            <th class="pb-2 pt-2 text-center font-semibold">Qty</th>
                                            <th class="pb-2 pt-2 text-center font-semibold">Condition</th>
                                            <th class="pb-2 pt-2 text-right font-semibold">Unit Price</th>
                                            <th class="pb-2 pt-2 text-right font-semibold">Subtotal</th>
                                            <th class="pb-2 pt-2 pr-4 text-right font-semibold">Stock Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50">
                                        @foreach($return->returnItems as $item)
                                            @php
                                                if ($return->status === 'completed') {
                                                    $stockStatus = $item->condition === 'good'
                                                        ? ['label' => 'Restocked',   'class' => 'bg-green-100 text-green-700']
                                                        : ['label' => 'Written Off',  'class' => 'bg-red-100 text-red-700'];
                                                } elseif ($return->status === 'draft') {
                                                    $stockStatus = ['label' => 'Pending',   'class' => 'bg-yellow-100 text-yellow-700'];
                                                } else {
                                                    $stockStatus = ['label' => 'Cancelled', 'class' => 'bg-gray-100 text-gray-500'];
                                                }
                                                $conditionClass = $item->condition === 'good'
                                                    ? 'bg-green-100 text-green-700'
                                                    : 'bg-red-100 text-red-700';
                                            @endphp
                                            <tr class="hover:bg-gray-50 transition-colors">
                                                <td class="py-2.5 px-4">
                                                    <p class="font-medium text-gray-800">{{ $item->product->name ?? '—' }}</p>
                                                    @if($item->remark)
                                                        <p class="text-xs text-gray-400 mt-0.5">{{ $item->remark }}</p>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 text-center text-gray-600">{{ $item->quantity }}</td>
                                                <td class="py-2.5 text-center">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $conditionClass }} capitalize">
                                                        {{ ucfirst($item->condition) }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 text-right text-gray-600">Rs. {{ number_format($item->selling_price, 2) }}</td>
                                                <td class="py-2.5 text-right font-semibold text-gray-800">Rs. {{ number_format($item->subtotal, 2) }}</td>
                                                <td class="py-2.5 pr-4 text-right">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $stockStatus['class'] }}">
                                                        {{ $stockStatus['label'] }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Mobile Cards -->
            <div class="md:hidden space-y-4">
                @foreach($returns as $return)
                    @php
                        $statusColors = [
                            'completed' => 'bg-green-100 text-green-700',
                            'draft'     => 'bg-yellow-100 text-yellow-700',
                            'cancelled' => 'bg-gray-100 text-gray-600',
                        ];
                        $statusColor = $statusColors[$return->status] ?? 'bg-gray-100 text-gray-600';
                    @endphp
                    <div class="border border-gray-100 rounded-xl p-4">
                        <div class="flex items-start justify-between mb-2">
                            <div>
                                <p class="font-bold text-gray-800">{{ $return->return_number }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $return->return_date->format('M d, Y') }}</p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $statusColor }}">
                                    {{ ucfirst($return->status) }}
                                </span>
                                <p class="font-bold text-gray-800 mt-1">Rs. {{ number_format($return->return_amount, 2) }}</p>
                            </div>
                        </div>
                        @if($return->customer_name)
                            <p class="text-xs text-gray-500 mb-1">Customer: <span class="font-medium text-gray-700">{{ $return->customer_name }}</span></p>
                        @endif
                        @if($return->invoice)
                            <p class="text-xs text-gray-500 mb-2">Invoice: <a href="{{ route('invoices.show', $return->invoice) }}" class="text-blue-600 font-medium">{{ $return->invoice->invoice_number }}</a></p>
                        @endif
                        @if($return->refund_method)
                            <p class="text-xs text-gray-500 mb-3">Refund: <span class="font-medium text-gray-700">{{ ucwords(str_replace('_', ' ', $return->refund_method)) }}</span></p>
                        @endif

                        @foreach($return->returnItems as $item)
                            @php
                                if ($return->status === 'completed') {
                                    $stockStatus = $item->condition === 'good'
                                        ? ['label' => 'Restocked',   'class' => 'bg-green-100 text-green-700']
                                        : ['label' => 'Written Off',  'class' => 'bg-red-100 text-red-700'];
                                } elseif ($return->status === 'draft') {
                                    $stockStatus = ['label' => 'Pending',   'class' => 'bg-yellow-100 text-yellow-700'];
                                } else {
                                    $stockStatus = ['label' => 'Cancelled', 'class' => 'bg-gray-100 text-gray-500'];
                                }
                                $conditionClass = $item->condition === 'good'
                                    ? 'bg-green-100 text-green-700'
                                    : 'bg-red-100 text-red-700';
                            @endphp
                            <div class="border-t border-gray-50 pt-2 mt-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium text-gray-800 truncate">{{ $item->product->name ?? '—' }}</p>
                                        @if($item->remark)
                                            <p class="text-xs text-gray-400">{{ $item->remark }}</p>
                                        @endif
                                        <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                            <span class="text-xs text-gray-500">Qty: {{ $item->quantity }}</span>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ $conditionClass }} capitalize">
                                                {{ ucfirst($item->condition) }}
                                            </span>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ $stockStatus['class'] }}">
                                                {{ $stockStatus['label'] }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-right flex-shrink-0">
                                        <p class="text-sm font-bold text-gray-800">Rs. {{ number_format($item->subtotal, 2) }}</p>
                                        <p class="text-xs text-gray-400">@ Rs. {{ number_format($item->selling_price, 2) }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

    @endif

</div>
@endsection
