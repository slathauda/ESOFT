@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">

    <!-- Header -->
    <div class="mb-6 flex items-center justify-between flex-wrap gap-3">
        <div>
            <a href="{{ route('reports.index') }}" class="text-xs sm:text-sm text-blue-600 hover:text-blue-800 mb-1 inline-flex items-center gap-1">
                <span aria-hidden="true">←</span> All reports
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Sales Report</h1>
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

    <!-- Date Range Filter (Reusable Component) -->
    <form method="GET" action="{{ route('reports.sales') }}">
        <x-date-range-filter :preset="$preset" :start-date="$startDate->format('Y-m-d')" :end-date="$endDate->format('Y-m-d')" />
    </form>

    @if($invoiceCount === 0)
        <!-- Empty State -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="text-gray-300 mb-4">
                <svg class="w-14 h-14 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
            </div>
            <p class="text-gray-500 font-medium text-base sm:text-lg">No sales data for this period</p>
            <p class="text-xs sm:text-sm text-gray-400 mt-1">Try selecting a different date range or create and pay some invoices.</p>
        </div>

    @else
        <!-- Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 mb-6">

            <!-- Total Sales -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Sales</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-gray-800 mt-1">Rs. {{ number_format($totalSales, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $invoiceCount }} {{ Str::plural('invoice', $invoiceCount) }}</p>
            </div>

            <!-- Profit -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Gross Profit</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums mt-1 {{ $totalProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    Rs. {{ number_format($totalProfit, 2) }}
                </p>
                <p class="text-xs mt-1 {{ $profitMargin >= 0 ? 'text-green-500' : 'text-red-500' }}">
                    {{ number_format($profitMargin, 1) }}% margin
                </p>
            </div>

            <!-- Items Sold -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Items Sold</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-gray-800 mt-1">{{ number_format($itemsSold) }}</p>
                <p class="text-xs text-gray-400 mt-1">units</p>
            </div>

            <!-- Avg Order Value -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Avg. Order Value</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-gray-800 mt-1">Rs. {{ number_format($avgOrderValue, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">per invoice</p>
            </div>

            <!-- Total Discount -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Discounts</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-orange-500 mt-1">Rs. {{ number_format($totalDiscount, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">given to customers</p>
            </div>

            <!-- Total Cost -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Cost</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-gray-700 mt-1">Rs. {{ number_format($totalCost, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">cost of goods sold</p>
            </div>
        </div>

        <!-- Two-column layout: Top Products + Payment Methods -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">

            <!-- Top 5 Products -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-800 mb-4">Top Selling Products</h3>
                @if($topProducts->isEmpty())
                    <p class="text-sm text-gray-400 text-center py-4">No product data</p>
                @else
                    @php $maxQty = $topProducts->max('total_quantity'); @endphp
                    <div class="space-y-4">
                        @foreach($topProducts as $item)
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <div class="min-w-0 flex-1 mr-3">
                                        <p class="text-sm font-semibold text-gray-700 truncate">{{ $item->product->name }}</p>
                                        @if($item->product->brand)
                                            <p class="text-[11px] text-blue-500 font-bold uppercase tracking-wide">{{ $item->product->brand->name }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right flex-shrink-0">
                                        <p class="text-sm font-bold text-gray-800">{{ number_format($item->total_quantity) }}</p>
                                        <p class="text-[11px] text-gray-400">units</p>
                                    </div>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-1.5">
                                    <div class="bg-blue-500 h-1.5 rounded-full transition-all"
                                         style="width: {{ $maxQty > 0 ? ($item->total_quantity / $maxQty) * 100 : 0 }}%"></div>
                                </div>
                                <p class="text-xs text-gray-400 mt-0.5 text-right">Rs. {{ number_format($item->total_revenue, 2) }} revenue</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Payment Methods Breakdown -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-800 mb-4">Payment Methods</h3>
                @if($paymentBreakdown->isEmpty())
                    <p class="text-sm text-gray-400 text-center py-4">No payment data</p>
                @else
                    @php
                        $methodColors = [
                            'cash'          => ['bg' => 'bg-green-100', 'text' => 'text-green-700', 'bar' => 'bg-green-500'],
                            'card'          => ['bg' => 'bg-blue-100',  'text' => 'text-blue-700',  'bar' => 'bg-blue-500'],
                            'bank_transfer' => ['bg' => 'bg-purple-100','text' => 'text-purple-700','bar' => 'bg-purple-500'],
                        ];
                        $maxPayment = $paymentBreakdown->max('amount');
                    @endphp
                    <div class="space-y-4">
                        @foreach($paymentBreakdown as $method => $data)
                            @php $colors = $methodColors[$method] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'bar' => 'bg-gray-400']; @endphp
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $colors['bg'] }} {{ $colors['text'] }} capitalize">
                                        {{ ucwords(str_replace('_', ' ', $method)) }}
                                    </span>
                                    <div class="text-right">
                                        <p class="text-sm font-bold text-gray-800">Rs. {{ number_format($data['amount'], 2) }}</p>
                                        <p class="text-xs text-gray-400">{{ $data['count'] }} {{ Str::plural('invoice', $data['count']) }}</p>
                                    </div>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-1.5">
                                    <div class="{{ $colors['bar'] }} h-1.5 rounded-full transition-all"
                                         style="width: {{ $maxPayment > 0 ? ($data['amount'] / $maxPayment) * 100 : 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Invoices Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-gray-800">Invoices in Period</h3>
                <span class="text-sm text-gray-500">{{ $invoiceCount }} {{ Str::plural('record', $invoiceCount) }}</span>
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs text-gray-500 uppercase border-b border-gray-100">
                        <tr>
                            <th class="pb-3 text-left font-semibold">Invoice #</th>
                            <th class="pb-3 text-left font-semibold">Date & Time</th>
                            <th class="pb-3 text-left font-semibold">Customer</th>
                            <th class="pb-3 text-center font-semibold">Items</th>
                            <th class="pb-3 text-center font-semibold">Payment</th>
                            <th class="pb-3 text-right font-semibold">Subtotal</th>
                            <th class="pb-3 text-right font-semibold">Discount</th>
                            <th class="pb-3 text-right font-semibold">Total</th>
                            <th class="pb-3 text-right font-semibold">Profit</th>
                            <th class="pb-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($invoices as $invoice)
                            @php
                                $invoiceProfit = $invoice->total_amount - $invoice->invoiceItems->sum(fn($i) => $i->cost_price * $i->quantity);
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="py-3 font-semibold text-gray-800">{{ $invoice->invoice_number }}</td>
                                <td class="py-3 text-gray-500 text-xs">
                                    <p class="font-medium text-gray-700">{{ $invoice->invoice_date->format('M d, Y') }}</p>
                                    @if($invoice->paid_at)
                                        <p class="text-gray-400">Paid {{ $invoice->paid_at->format('h:i A') }}</p>
                                    @endif
                                </td>
                                <td class="py-3 text-gray-600">
                                    {{ $invoice->customer_name ?: '—' }}
                                </td>
                                <td class="py-3 text-center text-gray-600">
                                    {{ $invoice->invoiceItems->sum('quantity') }}
                                </td>
                                <td class="py-3 text-center">
                                    @php
                                        $pmColors = ['cash'=>'bg-green-100 text-green-700','card'=>'bg-blue-100 text-blue-700','bank_transfer'=>'bg-purple-100 text-purple-700'];
                                        $pm = $invoice->payment_method ?? '';
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $pmColors[$pm] ?? 'bg-gray-100 text-gray-600' }} capitalize">
                                        {{ ucwords(str_replace('_', ' ', $pm)) }}
                                    </span>
                                </td>
                                <td class="py-3 text-right text-gray-600">Rs. {{ number_format($invoice->subtotal, 2) }}</td>
                                <td class="py-3 text-right text-orange-500">
                                    @if($invoice->total_discount > 0)
                                        - Rs. {{ number_format($invoice->total_discount, 2) }}
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right font-bold text-gray-800">Rs. {{ number_format($invoice->total_amount, 2) }}</td>
                                <td class="py-3 text-right font-semibold {{ $invoiceProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    Rs. {{ number_format($invoiceProfit, 2) }}
                                </td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('invoices.show', $invoice) }}"
                                       class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-gray-200">
                        <tr class="bg-gray-50">
                            <td colspan="5" class="py-3 text-sm font-bold text-gray-700">Totals</td>
                            <td class="py-3 text-right text-sm font-bold text-gray-700">Rs. {{ number_format($invoices->sum('subtotal'), 2) }}</td>
                            <td class="py-3 text-right text-sm font-bold text-orange-600">
                                @if($totalDiscount > 0) - Rs. {{ number_format($totalDiscount, 2) }} @else — @endif
                            </td>
                            <td class="py-3 text-right text-sm font-bold text-gray-800">Rs. {{ number_format($totalSales, 2) }}</td>
                            <td class="py-3 text-right text-sm font-bold {{ $totalProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                Rs. {{ number_format($totalProfit, 2) }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="md:hidden space-y-3">
                @foreach($invoices as $invoice)
                    @php
                        $invoiceProfit = $invoice->total_amount - $invoice->invoiceItems->sum(fn($i) => $i->cost_price * $i->quantity);
                        $pmColors = ['cash'=>'bg-green-100 text-green-700','card'=>'bg-blue-100 text-blue-700','bank_transfer'=>'bg-purple-100 text-purple-700'];
                        $pm = $invoice->payment_method ?? '';
                    @endphp
                    <div class="border border-gray-100 rounded-xl p-4">
                        <div class="flex items-start justify-between mb-3">
                            <div>
                                <p class="font-bold text-gray-800">{{ $invoice->invoice_number }}</p>
                                <p class="text-xs text-gray-700 mt-0.5">{{ $invoice->invoice_date->format('M d, Y') }}</p>
                                @if($invoice->paid_at)
                                    <p class="text-xs text-gray-400">Paid {{ $invoice->paid_at->format('h:i A') }}</p>
                                @endif
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $pmColors[$pm] ?? 'bg-gray-100 text-gray-600' }} capitalize flex-shrink-0">
                                {{ ucwords(str_replace('_', ' ', $pm)) }}
                            </span>
                        </div>
                        @if($invoice->customer_name)
                            <p class="text-xs text-gray-500 mb-2">Customer: <span class="font-medium text-gray-700">{{ $invoice->customer_name }}</span></p>
                        @endif
                        <div class="grid grid-cols-3 gap-2 text-center text-xs bg-gray-50 rounded-lg p-2 mb-3">
                            <div>
                                <p class="text-gray-400">Items</p>
                                <p class="font-bold text-gray-700">{{ $invoice->invoiceItems->sum('quantity') }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400">Total</p>
                                <p class="font-bold text-gray-800">Rs. {{ number_format($invoice->total_amount, 2) }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400">Profit</p>
                                <p class="font-bold {{ $invoiceProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    Rs. {{ number_format($invoiceProfit, 2) }}
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('invoices.show', $invoice) }}"
                           class="block text-center text-sm text-blue-600 font-medium hover:text-blue-800">
                            View Invoice →
                        </a>
                    </div>
                @endforeach

                <!-- Mobile Totals -->
                <div class="bg-blue-50 border border-blue-100 rounded-xl p-4">
                    <p class="text-xs font-bold text-blue-700 uppercase tracking-wider mb-3">Period Totals</p>
                    <div class="space-y-1.5 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Gross Sales</span>
                            <span class="font-semibold">Rs. {{ number_format($invoices->sum('subtotal'), 2) }}</span>
                        </div>
                        @if($totalDiscount > 0)
                        <div class="flex justify-between text-orange-600">
                            <span>Total Discounts</span>
                            <span class="font-semibold">- Rs. {{ number_format($totalDiscount, 2) }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between text-gray-800 font-bold border-t border-blue-100 pt-1.5">
                            <span>Net Sales</span>
                            <span>Rs. {{ number_format($totalSales, 2) }}</span>
                        </div>
                        <div class="flex justify-between {{ $totalProfit >= 0 ? 'text-green-600' : 'text-red-600' }} font-bold">
                            <span>Profit</span>
                            <span>Rs. {{ number_format($totalProfit, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
