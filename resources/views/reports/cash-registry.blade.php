@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">
    <div class="mb-6">
        <div class="flex items-center gap-2 text-xs sm:text-sm text-gray-500 mb-2">
            <a href="{{ route('reports.index') }}" class="hover:text-blue-600">Reports</a>
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            <span class="text-gray-700">Cash Registry</span>
        </div>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Cash Registry Report</h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">User-wise cash registry summary with denomination breakdown.</p>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('reports.cash-registry') }}" class="flex flex-col gap-3 mb-5">
        <x-date-range-filter :preset="$preset" :start-date="$startDate->format('Y-m-d')" :end-date="$endDate->format('Y-m-d')" />

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5 flex flex-wrap gap-3 items-center">
            <label class="text-xs font-medium text-gray-600">Filter by User:</label>
            <select name="user_id" onchange="this.form.submit()"
                    class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="">All Users</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 mb-5">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
            <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Registries</h3>
            <p class="text-2xl sm:text-3xl font-bold text-gray-800 tabular-nums">{{ $registries->count() }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
            <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Total Cash Sales</h3>
            <p class="text-2xl sm:text-3xl font-bold text-green-600 tabular-nums">Rs. {{ number_format($totalCashSales, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5">
            <h3 class="text-xs sm:text-sm font-medium text-gray-500 mb-1">Total Opening Balances</h3>
            <p class="text-2xl sm:text-3xl font-bold text-blue-600 tabular-nums">Rs. {{ number_format($totalOpeningBalance, 2) }}</p>
        </div>
    </div>

    {{-- Registry Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-100 bg-gray-50/50">
            <h3 class="text-base font-bold text-gray-800">Registry Records</h3>
            <p class="text-xs text-gray-500 mt-0.5">
                {{ $startDate->format('d M Y') }} – {{ $endDate->format('d M Y') }}
            </p>
        </div>

        @if($registries->isEmpty())
            <div class="p-8 text-center text-gray-500">
                <svg class="w-10 h-10 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <p class="text-sm">No registry records found for the selected period.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-gray-50 text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="p-3 sm:p-4 font-medium">Date</th>
                            <th class="p-3 sm:p-4 font-medium">User</th>
                            <th class="p-3 sm:p-4 font-medium text-right">Opening</th>
                            <th class="p-3 sm:p-4 font-medium text-right">Cash Sales</th>
                            <th class="p-3 sm:p-4 font-medium text-right">Expected</th>
                            <th class="p-3 sm:p-4 font-medium text-right hidden lg:table-cell">Actual</th>
                            <th class="p-3 sm:p-4 font-medium text-right hidden lg:table-cell">Discrepancy</th>
                            <th class="p-3 sm:p-4 font-medium text-center">Status</th>
                            <th class="p-3 sm:p-4 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($registries as $registry)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="p-3 sm:p-4 text-gray-800 font-medium whitespace-nowrap">
                                    {{ $registry->registry_date->format('d M Y') }}
                                </td>
                                <td class="p-3 sm:p-4 text-gray-700">{{ $registry->user->name }}</td>
                                <td class="p-3 sm:p-4 text-right tabular-nums text-gray-800">
                                    Rs. {{ number_format($registry->opening_balance, 2) }}
                                </td>
                                <td class="p-3 sm:p-4 text-right tabular-nums text-green-700 font-medium">
                                    Rs. {{ number_format($registry->cash_sales_total, 2) }}
                                </td>
                                <td class="p-3 sm:p-4 text-right tabular-nums text-blue-700">
                                    Rs. {{ number_format($registry->expected_closing, 2) }}
                                </td>
                                <td class="p-3 sm:p-4 text-right tabular-nums hidden lg:table-cell">
                                    @if($registry->isClosed())
                                        Rs. {{ number_format($registry->closing_balance, 2) }}
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="p-3 sm:p-4 text-right tabular-nums hidden lg:table-cell">
                                    @if($registry->isClosed() && $registry->computed_discrepancy !== null)
                                        @php $d = $registry->computed_discrepancy; @endphp
                                        <span class="{{ $d == 0 ? 'text-green-600' : ($d > 0 ? 'text-blue-600' : 'text-red-600') }} font-medium">
                                            {{ $d >= 0 ? '+' : '' }}Rs. {{ number_format($d, 2) }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="p-3 sm:p-4 text-center">
                                    @if($registry->isOpen())
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Open</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">Closed</span>
                                    @endif
                                </td>
                                <td class="p-3 sm:p-4">
                                    <a href="{{ route('cash-registry.show', $registry) }}"
                                       class="text-blue-600 hover:text-blue-800 text-xs font-medium whitespace-nowrap">
                                        View
                                    </a>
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
