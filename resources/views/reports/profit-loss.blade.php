@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">

    {{-- Header --}}
    <div class="mb-6 flex items-center justify-between flex-wrap gap-3">
        <div>
            <a href="{{ route('reports.index') }}" class="text-xs sm:text-sm text-blue-600 hover:text-blue-800 mb-1 inline-flex items-center gap-1">
                <span aria-hidden="true">←</span> All reports
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Profit & Loss</h1>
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

    {{-- Date Range Filter --}}
    <form method="GET" action="{{ route('reports.profit-loss') }}">
        <x-date-range-filter :preset="$preset"
                             :start-date="$startDate->format('Y-m-d')"
                             :end-date="$endDate->format('Y-m-d')" />
    </form>

    @if($revenue == 0 && $totalExpenses == 0 && $totalSupplierPayments == 0)
        {{-- Empty state --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="text-gray-300 mb-4">
                <svg class="w-14 h-14 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
            </div>
            <p class="text-gray-500 font-medium text-lg">No data for this period</p>
            <p class="text-sm text-gray-400 mt-1">No paid invoices or recorded expenses found for the selected date range.</p>
        </div>
    @else

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 mb-6">

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Revenue</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-gray-800 mt-1">Rs. {{ number_format($revenue, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $invoiceCount }} {{ Str::plural('invoice', $invoiceCount) }}</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Cost of Goods</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-gray-700 mt-1">Rs. {{ number_format($costOfGoods, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">Direct product cost</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Gross Profit</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums mt-1 {{ $grossProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    Rs. {{ number_format($grossProfit, 2) }}
                </p>
                <p class="text-xs mt-1 {{ $grossProfit >= 0 ? 'text-green-500' : 'text-red-500' }}">
                    {{ number_format($grossMargin, 1) }}% margin
                </p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Operating Expenses</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-red-600 mt-1">Rs. {{ number_format($totalExpenses, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $expenseCount }} {{ Str::plural('entry', $expenseCount) }}</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Supplier Payments</p>
                <p class="text-lg sm:text-2xl font-bold tabular-nums text-orange-600 mt-1">Rs. {{ number_format($totalSupplierPayments, 2) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $supplierPaymentCount }} {{ Str::plural('payment', $supplierPaymentCount) }}</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-blue-100 border-2 p-4 sm:p-5 col-span-2 lg:col-span-2">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">
                    Net {{ $netProfit >= 0 ? 'Profit' : 'Loss' }}
                </p>
                <p class="text-xl sm:text-2xl lg:text-3xl font-bold tabular-nums mt-1 {{ $netProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    Rs. {{ number_format(abs($netProfit), 2) }}
                    <span class="text-base font-semibold ml-1">{{ $netProfit >= 0 ? 'Profit' : 'Loss' }}</span>
                </p>
                @if($revenue > 0)
                    <p class="text-xs mt-1 {{ $netProfit >= 0 ? 'text-green-500' : 'text-red-500' }}">
                        {{ number_format(abs($netMargin), 1) }}% {{ $netProfit >= 0 ? 'net margin' : 'net loss rate' }}
                    </p>
                @endif
            </div>
        </div>

        {{-- P&L Statement --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5">
            <h2 class="text-base font-bold text-gray-800 mb-5 pb-3 border-b border-gray-100">
                Income Statement
            </h2>

            {{-- Revenue section --}}
            <div class="mb-4">
                <div class="flex items-center justify-between py-2">
                    <span class="text-sm font-semibold text-gray-700">Revenue (Sales)</span>
                    <span class="text-sm font-bold text-gray-800">Rs. {{ number_format($revenue, 2) }}</span>
                </div>
                @if($totalDiscount > 0)
                    <div class="flex items-center justify-between py-1.5 pl-4">
                        <span class="text-xs text-gray-400">Less: Discounts given</span>
                        <span class="text-xs text-orange-500">– Rs. {{ number_format($totalDiscount, 2) }}</span>
                    </div>
                @endif
            </div>

            {{-- Cost of Goods --}}
            <div class="mb-4 border-t border-gray-50 pt-3">
                <div class="flex items-center justify-between py-1.5 pl-4">
                    <span class="text-sm text-gray-500">Less: Cost of Goods Sold</span>
                    <span class="text-sm text-gray-600">– Rs. {{ number_format($costOfGoods, 2) }}</span>
                </div>
                <div class="flex items-center justify-between py-2 mt-1 bg-gray-50 rounded-lg px-3">
                    <span class="text-sm font-semibold text-gray-700">Gross Profit</span>
                    <span class="text-sm font-bold {{ $grossProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        Rs. {{ number_format($grossProfit, 2) }}
                    </span>
                </div>
            </div>

            {{-- Expenses section --}}
            @if($totalExpenses > 0)
                <div class="mb-4 border-t border-gray-50 pt-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2 pl-0">Operating Expenses</p>
                    @foreach($expensesByCategory as $categoryName => $amount)
                        <div class="flex items-center justify-between py-1.5 pl-4">
                            <span class="text-sm text-gray-500">{{ $categoryName }}</span>
                            <span class="text-sm text-red-500">– Rs. {{ number_format($amount, 2) }}</span>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-between py-1.5 pl-4 mt-1 border-t border-dashed border-gray-200">
                        <span class="text-sm font-semibold text-gray-600">Total Expenses</span>
                        <span class="text-sm font-semibold text-red-600">– Rs. {{ number_format($totalExpenses, 2) }}</span>
                    </div>
                </div>
            @else
                <div class="mb-4 border-t border-gray-50 pt-3">
                    <div class="flex items-center justify-between py-1.5 pl-4">
                        <span class="text-sm text-gray-400 italic">No expenses recorded for this period</span>
                        <span class="text-sm text-gray-400">Rs. 0.00</span>
                    </div>
                </div>
            @endif

            {{-- Supplier Payments --}}
            @if($totalSupplierPayments > 0)
                <div class="mb-4 border-t border-gray-50 pt-3">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Supplier Payments</p>
                    <div class="flex items-center justify-between py-1.5 pl-4">
                        <span class="text-sm text-gray-500">Cash paid to suppliers</span>
                        <span class="text-sm text-orange-500">– Rs. {{ number_format($totalSupplierPayments, 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 pl-4">
                        <span class="text-xs text-gray-400">{{ $supplierPaymentCount }} {{ Str::plural('payment', $supplierPaymentCount) }}</span>
                    </div>
                </div>
            @endif

            {{-- Net Profit / Loss --}}
            <div class="border-t-2 border-gray-200 pt-3 mt-2">
                <div class="flex items-center justify-between py-2 px-3 rounded-lg {{ $netProfit >= 0 ? 'bg-green-50' : 'bg-red-50' }}">
                    <span class="text-base font-bold text-gray-800">
                        Net {{ $netProfit >= 0 ? 'Profit' : 'Loss' }}
                    </span>
                    <span class="text-base font-bold {{ $netProfit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                        Rs. {{ number_format(abs($netProfit), 2) }}
                        @if($netProfit < 0) <span class="text-sm font-normal">(Loss)</span> @endif
                    </span>
                </div>
            </div>
        </div>

        {{-- Expense & Payment Breakdown --}}
        @if($expensesByCategory->isNotEmpty() || $totalSupplierPayments > 0)
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-base font-bold text-gray-800 mb-4 pb-3 border-b border-gray-100">
                    Expense &amp; Payment Breakdown
                </h2>
                @php
                    $combinedTotal = $totalExpenses + $totalSupplierPayments;
                    $maxBar = max((float) ($expensesByCategory->max() ?? 0), (float) $totalSupplierPayments);
                @endphp
                <div class="space-y-3">
                    @foreach($expensesByCategory as $categoryName => $amount)
                        @php $pct = $maxBar > 0 ? ($amount / $maxBar) * 100 : 0; @endphp
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-sm font-medium text-gray-700">{{ $categoryName }}</span>
                                <div class="text-right">
                                    <span class="text-sm font-bold text-red-600">Rs. {{ number_format($amount, 2) }}</span>
                                    @if($combinedTotal > 0)
                                        <span class="text-xs text-gray-400 ml-2">{{ number_format(($amount / $combinedTotal) * 100, 1) }}%</span>
                                    @endif
                                </div>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-1.5">
                                <div class="bg-red-400 h-1.5 rounded-full transition-all duration-500" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                    @if($totalSupplierPayments > 0)
                        @php $pct = $maxBar > 0 ? ($totalSupplierPayments / $maxBar) * 100 : 0; @endphp
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-sm font-medium text-gray-700">Supplier Payments</span>
                                <div class="text-right">
                                    <span class="text-sm font-bold text-orange-600">Rs. {{ number_format($totalSupplierPayments, 2) }}</span>
                                    @if($combinedTotal > 0)
                                        <span class="text-xs text-gray-400 ml-2">{{ number_format(($totalSupplierPayments / $combinedTotal) * 100, 1) }}%</span>
                                    @endif
                                </div>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-1.5">
                                <div class="bg-orange-400 h-1.5 rounded-full transition-all duration-500" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

    @endif
</div>
@endsection
