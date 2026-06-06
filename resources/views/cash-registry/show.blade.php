@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<div class="max-w-2xl mx-auto w-full">
    <div class="mb-6 flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Registry Summary</h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                {{ $registry->registry_date->format('l, d F Y') }}
                &bull; {{ $registry->user->name }}
            </p>
        </div>
        @if($registry->isOpen())
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800 shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>Open
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>Closed
            </span>
        @endif
    </div>

    {{-- Financials --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-4">
        <h2 class="text-base font-semibold text-gray-800 mb-4">Financial Summary</h2>
        <div class="space-y-2 text-sm">
            <div class="flex justify-between py-2 border-b border-gray-100">
                <span class="text-gray-600">Opened At</span>
                <span class="tabular-nums text-gray-800">{{ $registry->opened_at->format('h:i A') }}</span>
            </div>
            @if($registry->isClosed())
            <div class="flex justify-between py-2 border-b border-gray-100">
                <span class="text-gray-600">Closed At</span>
                <span class="tabular-nums text-gray-800">{{ $registry->closed_at->format('h:i A') }}</span>
            </div>
            @endif
            <div class="flex justify-between py-2 border-b border-gray-100">
                <span class="text-gray-600">Opening Balance</span>
                <span class="font-semibold tabular-nums">Rs. {{ number_format($registry->opening_balance, 2) }}</span>
            </div>
            <div class="flex justify-between py-2 border-b border-gray-100">
                <span class="text-gray-600">Cash Sales</span>
                <span class="font-semibold text-green-600 tabular-nums">Rs. {{ number_format($cashSales, 2) }}</span>
            </div>
            <div class="flex justify-between py-2 border-b border-gray-100">
                <span class="text-gray-600">Expected Closing Balance</span>
                <span class="font-semibold text-blue-600 tabular-nums">Rs. {{ number_format($expected, 2) }}</span>
            </div>
            @if($registry->isClosed())
            <div class="flex justify-between py-2 border-b border-gray-100">
                <span class="text-gray-600">Actual Closing (Counted)</span>
                <span class="font-bold tabular-nums">Rs. {{ number_format($registry->closing_balance, 2) }}</span>
            </div>
            <div class="flex justify-between py-2 rounded-lg px-2 {{ $discrepancy == 0 ? 'bg-green-50' : ($discrepancy > 0 ? 'bg-blue-50' : 'bg-red-50') }}">
                <span class="font-semibold {{ $discrepancy == 0 ? 'text-green-700' : ($discrepancy > 0 ? 'text-blue-700' : 'text-red-700') }}">Discrepancy</span>
                <span class="font-bold tabular-nums {{ $discrepancy == 0 ? 'text-green-700' : ($discrepancy > 0 ? 'text-blue-700' : 'text-red-700') }}">
                    {{ $discrepancy >= 0 ? '+ ' : '- ' }}Rs. {{ number_format(abs($discrepancy), 2) }}
                </span>
            </div>
            @endif
        </div>
    </div>

    @if($registry->isClosed() && ($notes->isNotEmpty() || $coins->isNotEmpty()))
    {{-- Denomination Breakdown --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-4">
        <h2 class="text-base font-semibold text-gray-800 mb-4">Denomination Breakdown</h2>

        @if($notes->isNotEmpty())
        <h3 class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">Bank Notes</h3>
        <div class="space-y-1 mb-4">
            @foreach($notes as $denom)
                @if($denom->count > 0)
                <div class="flex items-center justify-between text-sm py-1 border-b border-gray-50">
                    <span class="text-gray-700">Rs. {{ number_format($denom->denomination, 0) }} × {{ $denom->count }}</span>
                    <span class="font-semibold tabular-nums text-gray-800">Rs. {{ number_format($denom->amount, 2) }}</span>
                </div>
                @endif
            @endforeach
        </div>
        @endif

        @if($coins->isNotEmpty())
        <h3 class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">Coins</h3>
        <div class="space-y-1 mb-4">
            @foreach($coins as $denom)
                @if($denom->count > 0)
                <div class="flex items-center justify-between text-sm py-1 border-b border-gray-50">
                    <span class="text-gray-700">Rs. {{ number_format($denom->denomination, 0) }} × {{ $denom->count }}</span>
                    <span class="font-semibold tabular-nums text-gray-800">Rs. {{ number_format($denom->amount, 2) }}</span>
                </div>
                @endif
            @endforeach
        </div>
        @endif

        <div class="flex justify-between pt-2 font-bold text-sm">
            <span>Total Counted</span>
            <span class="tabular-nums">Rs. {{ number_format($registry->closing_balance, 2) }}</span>
        </div>
    </div>
    @endif

    @if($registry->note)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-4">
        <h2 class="text-base font-semibold text-gray-800 mb-2">Note</h2>
        <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ $registry->note }}</p>
    </div>
    @endif

    <a href="{{ route('cash-registry.index', ['embed' => request()->query('embed')]) }}"
       class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold py-2.5 px-4 rounded-lg transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Back
    </a>
</div>
@endsection
