@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<div class="max-w-2xl mx-auto w-full"
     x-data="cashRegistryClose({
         openingBalance: {{ $registry->opening_balance }},
         cashSales: {{ $cashSales }}
     })">

    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Close Cash Registry</h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">Count your cash drawer and enter the denomination breakdown.</p>
    </div>

    <form action="{{ route('cash-registry.update', ['registry' => $registry, 'embed' => request()->query('embed')]) }}" method="POST">
        @csrf
        @method('PUT')

        {{-- Notes Section --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-4">
            <h2 class="text-base font-semibold text-gray-800 mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                Bank Notes
            </h2>
            <div class="space-y-2">
                @foreach([5000, 2000, 1000, 500, 100, 50, 20] as $denom)
                    <div class="flex items-center gap-3">
                        <input type="hidden" name="denominations[{{ $loop->index }}][type]" value="note">
                        <input type="hidden" name="denominations[{{ $loop->index }}][value]" value="{{ $denom }}">
                        <span class="w-20 text-right text-sm font-medium text-gray-700 shrink-0">Rs. {{ number_format($denom) }}</span>
                        <span class="text-gray-400 text-xs shrink-0">×</span>
                        <input
                            type="number"
                            name="denominations[{{ $loop->index }}][count]"
                            min="0"
                            value="0"
                            x-model.number="notes[{{ $denom }}]"
                            @input="calculate()"
                            class="w-24 border border-gray-300 rounded-lg px-3 py-1.5 text-sm text-center focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        >
                        <span class="text-gray-400 text-xs shrink-0">=</span>
                        <span class="text-sm font-semibold text-gray-800 tabular-nums w-28 text-right">
                            Rs. <span x-text="formatAmount(notes[{{ $denom }}] * {{ $denom }})">0.00</span>
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Coins Section --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-4">
            <h2 class="text-base font-semibold text-gray-800 mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Coins
            </h2>
            <div class="space-y-2">
                @php $offset = 7; @endphp
                @foreach([10, 5, 2, 1] as $i => $denom)
                    <div class="flex items-center gap-3">
                        <input type="hidden" name="denominations[{{ $offset + $i }}][type]" value="coin">
                        <input type="hidden" name="denominations[{{ $offset + $i }}][value]" value="{{ $denom }}">
                        <span class="w-20 text-right text-sm font-medium text-gray-700 shrink-0">Rs. {{ number_format($denom) }}</span>
                        <span class="text-gray-400 text-xs shrink-0">×</span>
                        <input
                            type="number"
                            name="denominations[{{ $offset + $i }}][count]"
                            min="0"
                            value="0"
                            x-model.number="coins[{{ $denom }}]"
                            @input="calculate()"
                            class="w-24 border border-gray-300 rounded-lg px-3 py-1.5 text-sm text-center focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        >
                        <span class="text-gray-400 text-xs shrink-0">=</span>
                        <span class="text-sm font-semibold text-gray-800 tabular-nums w-28 text-right">
                            Rs. <span x-text="formatAmount(coins[{{ $denom }}] * {{ $denom }})">0.00</span>
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Summary --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-4">
            <h2 class="text-base font-semibold text-gray-800 mb-4">Summary</h2>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-600">Opening Balance</span>
                    <span class="font-semibold tabular-nums">Rs. {{ number_format($registry->opening_balance, 2) }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-600">Cash Sales Today</span>
                    <span class="font-semibold text-green-600 tabular-nums">+ Rs. {{ number_format($cashSales, 2) }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-600">Expected Closing Balance</span>
                    <span class="font-semibold text-blue-600 tabular-nums">Rs. {{ number_format($expected, 2) }}</span>
                </div>
                <div class="flex justify-between py-2 border-b border-gray-100">
                    <span class="text-gray-600">Total Counted</span>
                    <span class="font-bold text-lg tabular-nums">Rs. <span x-text="formatAmount(totalCounted)">0.00</span></span>
                </div>
                <div class="flex justify-between py-2 rounded-lg px-2" :class="discrepancy === 0 ? 'bg-green-50' : (discrepancy > 0 ? 'bg-blue-50' : 'bg-red-50')">
                    <span class="font-semibold" :class="discrepancy === 0 ? 'text-green-700' : (discrepancy > 0 ? 'text-blue-700' : 'text-red-700')">Discrepancy</span>
                    <span class="font-bold tabular-nums" :class="discrepancy === 0 ? 'text-green-700' : (discrepancy > 0 ? 'text-blue-700' : 'text-red-700')">
                        <span x-text="discrepancy >= 0 ? '+ Rs. ' + formatAmount(discrepancy) : '- Rs. ' + formatAmount(Math.abs(discrepancy))"></span>
                    </span>
                </div>
            </div>
        </div>

        {{-- Note --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-4">
            <label for="note" class="block text-sm font-medium text-gray-700 mb-2">Note <span class="text-gray-400 font-normal">(optional)</span></label>
            <textarea
                id="note"
                name="note"
                rows="3"
                placeholder="Any notes about today's cash registry..."
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 resize-none"
            >{{ old('note') }}</textarea>
        </div>

        {{-- Actions --}}
        <div class="flex gap-3">
            <button type="submit"
                    class="flex-1 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold py-2.5 px-4 rounded-lg transition-colors text-center">
                Close Registry
            </button>
            <a href="{{ route('cash-registry.index', ['embed' => request()->query('embed')]) }}"
               class="flex-1 border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold py-2.5 px-4 rounded-lg transition-colors text-center">
                Cancel
            </a>
        </div>
    </form>
</div>

<script>
function cashRegistryClose({ openingBalance, cashSales }) {
    return {
        notes: { 5000: 0, 2000: 0, 1000: 0, 500: 0, 100: 0, 50: 0, 20: 0 },
        coins: { 10: 0, 5: 0, 2: 0, 1: 0 },
        totalCounted: 0,
        discrepancy: 0,

        calculate() {
            const noteDenoms = [5000, 2000, 1000, 500, 100, 50, 20];
            const coinDenoms = [10, 5, 2, 1];

            let total = 0;
            noteDenoms.forEach(d => { total += (this.notes[d] || 0) * d; });
            coinDenoms.forEach(d => { total += (this.coins[d] || 0) * d; });

            this.totalCounted = total;
            this.discrepancy  = total - (openingBalance + cashSales);
        },

        formatAmount(val) {
            return Number(val).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }
}
</script>
@endsection
