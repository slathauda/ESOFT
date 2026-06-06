@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto w-full">
    <div class="mb-6 sm:mb-8">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Reports</h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">Choose a report to view performance and financials for a selected period.</p>
    </div>

    <div class="space-y-2 sm:space-y-3">
        <a href="{{ route('reports.sales') }}" class="block bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-blue-200 hover:shadow-md transition-all group">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center group-hover:bg-blue-100 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 group-hover:text-blue-700">Sales Report</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Paid invoices, revenue, profit, top products, and payment breakdown by date range.</p>
                </div>
                <svg class="w-5 h-5 text-gray-300 group-hover:text-blue-500 flex-shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </div>
        </a>

        <a href="{{ route('reports.profit-loss') }}" class="block bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-emerald-200 hover:shadow-md transition-all group">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-100 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 group-hover:text-emerald-700">Profit &amp; Loss</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Revenue, cost of goods, operating expenses, and net profit or loss for a period.</p>
                </div>
                <svg class="w-5 h-5 text-gray-300 group-hover:text-emerald-500 flex-shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </div>
        </a>

        <a href="{{ route('reports.cash-registry') }}" class="block bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-orange-200 hover:shadow-md transition-all group">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center group-hover:bg-orange-100 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 group-hover:text-orange-700">Cash Registry</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">User-wise daily cash drawer records with opening balance, cash sales, and denomination breakdown.</p>
                </div>
                <svg class="w-5 h-5 text-gray-300 group-hover:text-orange-500 flex-shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </div>
        </a>

        <a href="{{ route('reports.returns') }}" class="block bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-rose-200 hover:shadow-md transition-all group">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center group-hover:bg-rose-100 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 group-hover:text-rose-700">Returns Report</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Returned items, stock status (restocked vs. written off), refund methods, and totals by period.</p>
                </div>
                <svg class="w-5 h-5 text-gray-300 group-hover:text-rose-500 flex-shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </div>
        </a>

        <a href="{{ route('reports.reorder-level') }}" class="block bg-white rounded-xl border border-gray-100 shadow-sm p-4 sm:p-5 hover:border-amber-200 hover:shadow-md transition-all group">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center group-hover:bg-amber-100 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800 group-hover:text-amber-700">Reorder Level Report</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Supplier-wise list of products at or below their reorder level, with current stock, gap, and last GRN date.</p>
                </div>
                <svg class="w-5 h-5 text-gray-300 group-hover:text-amber-500 flex-shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </div>
        </a>
    </div>
</div>
@endsection
