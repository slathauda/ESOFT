@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto w-full">
    <div class="mb-6">
        <a href="{{ route('supplier-payments.index', $selectedSupplierId ? ['supplier_id' => $selectedSupplierId] : []) }}"
           class="text-sm text-blue-600 hover:text-blue-800 inline-flex items-center gap-1">
            <span aria-hidden="true">←</span> Payments
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight mt-2">Record Payment</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6"
         x-data="{
             method: '{{ old('payment_method', 'cash') }}',
             supplierId: '{{ old('supplier_id', $selectedSupplierId ?? '') }}',
             outstandings: {{ json_encode($suppliers->mapWithKeys(function($s) {
                 $payables = \App\Models\SupplierPayable::where('supplier_id', $s->id)->sum('amount');
                 $paid     = \App\Models\SupplierPayment::where('supplier_id', $s->id)->sum('amount');
                 return [$s->id => round($payables - $paid, 2)];
             })) }},
             get outstanding() {
                 return this.supplierId ? (this.outstandings[this.supplierId] ?? null) : null;
             }
         }">

        <form action="{{ route('supplier-payments.store') }}" method="POST" class="space-y-5">
            @csrf

            {{-- Supplier --}}
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Supplier <span class="text-red-500">*</span></label>
                <select name="supplier_id" x-model="supplierId"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 @error('supplier_id') border-red-400 @enderror">
                    <option value="">Select supplier</option>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}" {{ old('supplier_id', $selectedSupplierId) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
                @error('supplier_id')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
                <template x-if="outstanding !== null">
                    <p class="text-xs mt-1.5"
                       :class="outstanding > 0 ? 'text-orange-500' : 'text-green-500'">
                        Outstanding: Rs. <span x-text="Math.abs(outstanding).toFixed(2)"></span>
                        <span x-show="outstanding < 0"> (advance / overpaid)</span>
                    </p>
                </template>
            </div>

            {{-- Amount + Date row --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Amount (Rs.) <span class="text-red-500">*</span></label>
                    <input type="number" name="amount" value="{{ old('amount') }}" step="0.01" min="0.01"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 @error('amount') border-red-400 @enderror"
                           placeholder="0.00">
                    @error('amount')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Payment Date <span class="text-red-500">*</span></label>
                    <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 @error('payment_date') border-red-400 @enderror">
                    @error('payment_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Payment Method --}}
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Payment Method <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach([
                        ['cash',          'Cash',          'bg-green-50  border-green-300  text-green-700',  'bg-green-500'],
                        ['card',          'Card',          'bg-blue-50   border-blue-300   text-blue-700',   'bg-blue-500'],
                        ['bank_transfer', 'Bank Transfer', 'bg-purple-50 border-purple-300 text-purple-700', 'bg-purple-500'],
                        ['cheque',        'Cheque',        'bg-yellow-50 border-yellow-300 text-yellow-700', 'bg-yellow-400'],
                    ] as [$val, $label, $activeClass, $dot])
                        <label class="relative flex flex-col items-center cursor-pointer border-2 rounded-xl p-3 transition-all"
                               :class="method === '{{ $val }}' ? '{{ $activeClass }} border-opacity-100' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="payment_method" value="{{ $val }}" x-model="method" class="sr-only">
                            <span class="font-semibold text-sm text-center">{{ $label }}</span>
                            <span class="w-2 h-2 rounded-full mt-1.5 {{ $dot }}" x-show="method === '{{ $val }}'"></span>
                        </label>
                    @endforeach
                </div>
                @error('payment_method')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Cheque Fields (conditional) --}}
            <div x-show="method === 'cheque'" x-cloak class="space-y-4 bg-yellow-50 rounded-xl p-4 border border-yellow-200">
                <h3 class="text-sm font-bold text-yellow-800">Cheque Details</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Bank <span class="text-red-500">*</span></label>
                        <select name="bank_id"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-400 @error('bank_id') border-red-400 @enderror">
                            <option value="">Select bank</option>
                            @foreach($banks as $bank)
                                <option value="{{ $bank->id }}" {{ old('bank_id') == $bank->id ? 'selected' : '' }}>{{ $bank->name }}</option>
                            @endforeach
                        </select>
                        @error('bank_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                        @if($banks->isEmpty())
                            <p class="text-xs text-yellow-700 mt-1">No banks yet. <a href="{{ route('banks.create') }}" class="underline">Add one first.</a></p>
                        @endif
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Cheque Number <span class="text-red-500">*</span></label>
                        <input type="text" name="cheque_number" value="{{ old('cheque_number') }}"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-400 @error('cheque_number') border-red-400 @enderror"
                               placeholder="e.g. 001234">
                        @error('cheque_number')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Cheque Issued Date <span class="text-red-500">*</span></label>
                        <input type="date" name="cheque_issued_date" value="{{ old('cheque_issued_date') }}"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-400 @error('cheque_issued_date') border-red-400 @enderror">
                        @error('cheque_issued_date')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Cheque Date (Due) <span class="text-red-500">*</span></label>
                        <input type="date" name="cheque_date" value="{{ old('cheque_date') }}"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-yellow-400 @error('cheque_date') border-red-400 @enderror">
                        @error('cheque_date')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Note --}}
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Note <span class="text-gray-400 font-normal">(optional)</span></label>
                <textarea name="note" rows="2"
                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 @error('note') border-red-400 @enderror"
                          placeholder="Any additional details...">{{ old('note') }}</textarea>
                @error('note')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Actions --}}
            <div class="flex gap-3 pt-1">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg text-sm transition-colors">
                    Record Payment
                </button>
                <a href="{{ route('supplier-payments.index', $selectedSupplierId ? ['supplier_id' => $selectedSupplierId] : []) }}"
                   class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2 px-5 rounded-lg text-sm transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
