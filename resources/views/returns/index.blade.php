@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full" x-data="{ activeTab: 'all' }">

    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Product Returns</h1>
    </div>

    <form method="GET" action="{{ route('returns.index') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap items-end gap-3">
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
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            Apply
        </button>
        @if($dateFrom || $dateTo)
            <a href="{{ route('returns.index') }}" class="text-sm text-gray-500 hover:text-gray-700 font-medium py-2">Clear filter</a>
        @endif
    </form>

    <div class="flex gap-2 mb-5 overflow-x-auto pb-1">
        <button @click="activeTab = 'all'"
                :class="activeTab === 'all' ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 border border-gray-200'"
                class="flex-shrink-0 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
            All ({{ $returns->count() }})
        </button>
        <button @click="activeTab = 'completed'"
                :class="activeTab === 'completed' ? 'bg-green-600 text-white' : 'bg-white text-gray-600 border border-gray-200'"
                class="flex-shrink-0 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
            Completed ({{ $returns->where('status', 'completed')->count() }})
        </button>
        <button @click="activeTab = 'draft'"
                :class="activeTab === 'draft' ? 'bg-yellow-500 text-white' : 'bg-white text-gray-600 border border-gray-200'"
                class="flex-shrink-0 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
            Draft ({{ $returns->where('status', 'draft')->count() }})
        </button>
        <button @click="activeTab = 'cancelled'"
                :class="activeTab === 'cancelled' ? 'bg-red-500 text-white' : 'bg-white text-gray-600 border border-gray-200'"
                class="flex-shrink-0 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
            Cancelled ({{ $returns->where('status', 'cancelled')->count() }})
        </button>
    </div>

    @if($returns->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="text-gray-400 mb-3">
                <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                </svg>
            </div>
            <p class="text-gray-500 font-medium">No product returns yet.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($returns as $return)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md"
                     x-show="activeTab === 'all' || activeTab === '{{ $return->status }}'">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <span class="font-bold text-gray-800 text-base">{{ $return->return_number }}</span>
                                @if($return->status === 'completed')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-700">Completed</span>
                                @elseif($return->status === 'draft')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Draft</span>
                                @elseif($return->status === 'cancelled')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">Cancelled</span>
                                @endif
                                @if($return->refund_method)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-rose-100 text-rose-600 capitalize">
                                        Refund: {{ str_replace('_', ' ', $return->refund_method) }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm text-gray-500">
                                {{ $return->return_date->format('M d, Y') }}
                                @if($return->customer_name)
                                    &middot; <span class="font-medium text-gray-700">{{ $return->customer_name }}</span>
                                @else
                                    &middot; <span class="italic text-gray-400">Walk-in Customer</span>
                                @endif
                            </p>
                            <div class="text-xs text-gray-400 mt-0.5 flex items-center gap-2 flex-wrap">
                                <span>{{ $return->return_items_count }} item(s) returned</span>
                                @if($return->invoice)
                                    <span>&middot;</span>
                                    <a href="{{ route('invoices.show', $return->invoice) }}" class="text-blue-500 hover:text-blue-700 underline">
                                        {{ $return->invoice->invoice_number }}
                                    </a>
                                @endif
                                <span>&middot;</span>
                                <span>by {{ $return->user->name ?? '—' }}</span>
                            </div>

                            @if($return->returnItems->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach($return->returnItems as $item)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs border
                                            {{ $item->condition === 'good' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-orange-50 border-orange-200 text-orange-700' }}">
                                            {{ $item->product?->name ?? '—' }}
                                            &times;{{ $item->quantity }}
                                            <span class="opacity-60">({{ $item->condition }})</span>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="text-right flex-shrink-0">
                            <p class="text-lg font-bold text-rose-700">- Rs. {{ number_format($return->return_amount, 2) }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
