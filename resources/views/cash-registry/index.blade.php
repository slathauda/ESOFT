@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<div class="max-w-2xl mx-auto w-full">
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Cash Registry</h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">{{ today()->format('l, d F Y') }}</p>
    </div>

    {{-- Status card --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-4">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-semibold text-gray-800">Today's Registry</h2>
            @if($registry->isOpen())
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                    Open
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                    Closed
                </span>
            @endif
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-5">
            <div class="bg-gray-50 rounded-lg p-3">
                <p class="text-xs text-gray-500 mb-0.5">Opening Balance</p>
                <p class="text-lg font-bold text-gray-800 tabular-nums">Rs. {{ number_format($registry->opening_balance, 2) }}</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-3">
                <p class="text-xs text-gray-500 mb-0.5">Cash Sales</p>
                <p class="text-lg font-bold text-green-600 tabular-nums">Rs. {{ number_format($cashSales, 2) }}</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-3">
                <p class="text-xs text-gray-500 mb-0.5">Expected Closing</p>
                <p class="text-lg font-bold text-blue-600 tabular-nums">Rs. {{ number_format($expected, 2) }}</p>
            </div>
        </div>

        @if($registry->isOpen())
            <p class="text-xs text-gray-400 mb-4">Opened at {{ $registry->opened_at->format('h:i A') }}</p>
            <div class="flex flex-col sm:flex-row gap-2">
                @if(!request()->boolean('embed'))
                <a href="{{ route('invoices.pos') }}"
                   class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold py-2.5 px-4 rounded-lg transition-colors text-center">
                    Go to POS
                </a>
                @endif
                <a href="{{ route('cash-registry.close', ['registry' => $registry, 'embed' => request()->query('embed')]) }}"
                   class="flex-1 border border-red-300 text-red-600 hover:bg-red-50 text-sm font-semibold py-2.5 px-4 rounded-lg transition-colors text-center">
                    Close Registry
                </a>
            </div>
        @else
            <p class="text-xs text-gray-400 mb-4">Closed at {{ $registry->closed_at->format('h:i A') }}</p>
            <a href="{{ route('cash-registry.show', ['registry' => $registry, 'embed' => request()->query('embed')]) }}"
               class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold py-2.5 px-4 rounded-lg transition-colors">
                View Full Summary
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        @endif
    </div>

    @if($registry->isClosed())
        <div class="bg-gray-50 border border-gray-200 rounded-xl p-4">
            <div class="flex gap-3">
                <svg class="w-5 h-5 text-gray-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <p class="text-xs sm:text-sm text-gray-600">
                    Your registry is closed for today. No further invoices can be created. See you tomorrow!
                </p>
            </div>
        </div>
    @endif
</div>
@endsection
