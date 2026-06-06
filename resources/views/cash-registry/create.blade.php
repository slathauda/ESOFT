@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content')
<div class="max-w-lg mx-auto w-full">
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Open Cash Registry</h1>
        <p class="text-xs sm:text-sm text-gray-500 mt-1">Enter the opening balance of your cash drawer to start the day.</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form action="{{ route('cash-registry.store') }}" method="POST">
            @csrf
            @if(request()->boolean('embed'))
                <input type="hidden" name="embed" value="1">
            @endif

            <div class="mb-6">
                <label for="opening_balance" class="block text-sm font-medium text-gray-700 mb-1">
                    Opening Balance (Rs.)
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500 text-sm font-medium pointer-events-none">Rs.</span>
                    <input
                        type="number"
                        id="opening_balance"
                        name="opening_balance"
                        step="0.01"
                        min="0"
                        value="{{ old('opening_balance', '0.00') }}"
                        class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('opening_balance') border-red-400 @enderror"
                        autofocus
                        required
                    >
                </div>
                @error('opening_balance')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-400">Count the cash in your drawer and enter the total amount.</p>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold py-2.5 px-5 rounded-lg transition-colors text-center">
                    Open Registry
                </button>
                @if(request()->boolean('embed'))
                <a href="{{ route('invoices.pos') }}"
                    target="_top"
                    class="flex-1 border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold py-2.5 px-5 rounded-lg transition-colors text-center">
                    Cancel
                </a>
                @else
                <a href="{{ route('dashboard') }}"
                    class="flex-1 border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-semibold py-2.5 px-5 rounded-lg transition-colors text-center">
                    Cancel
                </a>
                @endif
            </div>
        </form>
    </div>

    <div class="mt-4 bg-amber-50 border border-amber-200 rounded-xl p-4">
        <div class="flex gap-3">
            <svg class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-xs sm:text-sm text-amber-800">
                You must open your cash registry before you can create invoices. Once you close the registry at the end of the day, no further invoices can be created for today.
            </p>
        </div>
    </div>
</div>
@endsection
