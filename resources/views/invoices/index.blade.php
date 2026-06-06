@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full" x-data="{ activeTab: 'all' }">

    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Invoices</h1>
        <a href="{{ route('invoices.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            + New Invoice
        </a>
    </div>

    <!-- Date Filter -->
    <form method="GET" action="{{ route('invoices.index') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1 uppercase tracking-wider">From</label>
            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}"
                   class="border border-gray-300 rounded-lg py-2 px-3 text-sm focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1 uppercase tracking-wider">To</label>
            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}"
                   class="border border-gray-300 rounded-lg py-2 px-3 text-sm focus:ring-blue-500 focus:border-blue-500">
        </div>
        <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            Apply
        </button>
        @if($dateFrom || $dateTo)
            <a href="{{ route('invoices.index') }}"
               class="text-sm text-gray-500 hover:text-gray-700 font-medium py-2">
                Clear filter
            </a>
        @endif
    </form>

    <!-- Status Tabs -->
    <div class="flex gap-2 mb-5 overflow-x-auto pb-1">
        <button @click="activeTab = 'all'"
                :class="activeTab === 'all' ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 border border-gray-200'"
                class="flex-shrink-0 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
            All ({{ $invoices->count() }})
        </button>
        <button @click="activeTab = 'draft'"
                :class="activeTab === 'draft' ? 'bg-yellow-500 text-white' : 'bg-white text-gray-600 border border-gray-200'"
                class="flex-shrink-0 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
            Draft ({{ $invoices->where('status', 'draft')->count() }})
        </button>
        <button @click="activeTab = 'paid'"
                :class="activeTab === 'paid' ? 'bg-green-600 text-white' : 'bg-white text-gray-600 border border-gray-200'"
                class="flex-shrink-0 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
            Paid ({{ $invoices->where('status', 'paid')->count() }})
        </button>
        <button @click="activeTab = 'cancelled'"
                :class="activeTab === 'cancelled' ? 'bg-red-500 text-white' : 'bg-white text-gray-600 border border-gray-200'"
                class="flex-shrink-0 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
            Cancelled ({{ $invoices->where('status', 'cancelled')->count() }})
        </button>
    </div>

    @if($invoices->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="text-gray-400 mb-3">
                <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 14H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v3m-7 11l3-3m0 0l3 3m-3-3v6M9 14l-3-3m0 0l-3 3m3-3v6"></path>
                </svg>
            </div>
            <p class="text-gray-500 font-medium">No invoices yet.</p>
            <a href="{{ route('invoices.create') }}" class="mt-4 inline-block bg-blue-600 text-white py-2 px-5 rounded-lg text-sm font-semibold hover:bg-blue-700 transition-colors">
                Create First Invoice
            </a>
        </div>
    @else
        <div class="space-y-3">
            @foreach($invoices as $invoice)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md"
                     x-show="activeTab === 'all' || activeTab === '{{ $invoice->status }}'">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <span class="font-bold text-gray-800 text-base">{{ $invoice->invoice_number }}</span>
                                @if($invoice->status === 'draft')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Draft</span>
                                @elseif($invoice->status === 'paid')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-700">Paid</span>
                                @elseif($invoice->status === 'cancelled')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">Cancelled</span>
                                @endif
                                @if($invoice->payment_method)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-500 capitalize">{{ str_replace('_', ' ', $invoice->payment_method) }}</span>
                                @endif
                            </div>
                            <p class="text-sm text-gray-500">
                                {{ $invoice->invoice_date->format('M d, Y') }}
                                @if($invoice->customer_name)
                                    &middot; <span class="font-medium text-gray-700">{{ $invoice->customer_name }}</span>
                                @else
                                    &middot; <span class="italic text-gray-400">Walk-in Customer</span>
                                @endif
                            </p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $invoice->invoice_items_count }} item(s)</p>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <p class="text-lg font-bold text-gray-800">Rs. {{ number_format($invoice->total_amount, 2) }}</p>
                            @if($invoice->total_discount > 0)
                                <p class="text-xs text-green-600">-Rs. {{ number_format($invoice->total_discount, 2) }} discount</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-t border-gray-50 flex items-center gap-2 flex-wrap">
                        <a href="{{ route('invoices.show', $invoice) }}"
                           class="text-sm text-blue-600 font-medium hover:text-blue-800 flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                            View
                        </a>
                        @if($invoice->status === 'draft')
                            <a href="{{ route('invoices.show', $invoice) }}#pay"
                               class="text-sm bg-green-600 hover:bg-green-700 text-white font-medium py-1 px-3 rounded-lg transition-colors">
                                Pay
                            </a>
                            @can('cancel', $invoice)
                            <a href="{{ route('invoices.show', $invoice) }}#cancel"
                               class="text-sm text-red-500 hover:text-red-700 font-medium">
                                Cancel
                            </a>
                            @endcan
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
