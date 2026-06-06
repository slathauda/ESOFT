@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Supplier Payments</h1>
        <a href="{{ route('supplier-payments.create', $supplierId ? ['supplier_id' => $supplierId] : []) }}"
           class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            + Record Payment
        </a>
    </div>

    {{-- Supplier Filter --}}
    <form method="GET" action="{{ route('supplier-payments.index') }}" class="mb-5">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-end gap-3 flex-wrap">
            <div class="flex-1 min-w-[180px]">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Supplier</label>
                <select name="supplier_id"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                    <option value="">All suppliers</option>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}" {{ $supplierId == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">Apply</button>
                <a href="{{ route('supplier-payments.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold px-4 py-2 rounded-lg transition-colors">Clear</a>
            </div>
        </div>
    </form>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-3 gap-3 sm:gap-4 mb-5">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
            <p class="text-xs text-gray-500 font-medium">Total Payables</p>
            <p class="text-lg font-bold text-gray-800 mt-0.5">Rs. {{ number_format($totalPayables, 2) }}</p>
            @if($selectedSupplier)
                <p class="text-xs text-gray-400 mt-0.5">{{ $selectedSupplier->name }}</p>
            @endif
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
            <p class="text-xs text-gray-500 font-medium">Total Paid</p>
            <p class="text-lg font-bold text-green-600 mt-0.5">Rs. {{ number_format($totalPaid, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-{{ $outstanding > 0 ? 'orange' : 'green' }}-100 shadow-sm p-4">
            <p class="text-xs text-gray-500 font-medium">Outstanding</p>
            <p class="text-lg font-bold {{ $outstanding > 0 ? 'text-orange-600' : 'text-green-600' }} mt-0.5">
                Rs. {{ number_format(abs($outstanding), 2) }}
                @if($outstanding < 0) <span class="text-sm font-normal">(advance)</span> @endif
            </p>
        </div>
    </div>

    {{-- Payment List --}}
    @if($payments->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <p class="text-gray-500 mb-4">No payments recorded{{ $selectedSupplier ? ' for ' . $selectedSupplier->name : '' }}.</p>
            <a href="{{ route('supplier-payments.create', $supplierId ? ['supplier_id' => $supplierId] : []) }}"
               class="text-blue-600 font-semibold hover:underline">Record the first payment</a>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3">Method</th>
                        <th class="px-5 py-3">Cheque / Ref</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($payments as $payment)
                        @php
                            $methodColors = [
                                'cash'          => 'bg-green-100 text-green-700',
                                'card'          => 'bg-blue-100 text-blue-700',
                                'bank_transfer' => 'bg-purple-100 text-purple-700',
                                'cheque'        => 'bg-yellow-100 text-yellow-700',
                            ];
                            $methodLabels = [
                                'cash'          => 'Cash',
                                'card'          => 'Card',
                                'bank_transfer' => 'Bank Transfer',
                                'cheque'        => 'Cheque',
                            ];
                        @endphp
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3 text-gray-700 whitespace-nowrap">{{ $payment->payment_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 font-medium text-gray-800">{{ $payment->supplier->name }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $methodColors[$payment->payment_method] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ $methodLabels[$payment->payment_method] ?? $payment->payment_method }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-gray-500 text-xs">
                                @if($payment->payment_method === 'cheque')
                                    <span class="font-semibold text-gray-700">#{{ $payment->cheque_number }}</span>
                                    <span class="block text-gray-400">{{ $payment->bank?->name }}</span>
                                    <span class="block">Due: {{ $payment->cheque_date?->format('d M Y') }}</span>
                                @else
                                    @if($payment->note)
                                        <span class="truncate max-w-xs block">{{ Str::limit($payment->note, 40) }}</span>
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-semibold text-gray-800">Rs. {{ number_format($payment->amount, 2) }}</td>
                            <td class="px-5 py-3 text-right">
                                <form action="{{ route('supplier-payments.destroy', $payment) }}" method="POST"
                                      onsubmit="return confirm('Delete this payment of Rs. {{ number_format($payment->amount, 2) }}?')"
                                      class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-sm font-medium px-2 py-1 rounded hover:bg-red-50">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="md:hidden space-y-3">
            @foreach($payments as $payment)
                @php
                    $methodColors = [
                        'cash'          => 'bg-green-100 text-green-700',
                        'card'          => 'bg-blue-100 text-blue-700',
                        'bank_transfer' => 'bg-purple-100 text-purple-700',
                        'cheque'        => 'bg-yellow-100 text-yellow-700',
                    ];
                    $methodLabels = [
                        'cash'          => 'Cash',
                        'card'          => 'Card',
                        'bank_transfer' => 'Bank Transfer',
                        'cheque'        => 'Cheque',
                    ];
                @endphp
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <div class="flex items-start justify-between mb-2">
                        <div>
                            <p class="font-bold text-gray-800">{{ $payment->supplier->name }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $payment->payment_date->format('d M Y') }}</p>
                        </div>
                        <p class="text-lg font-bold text-gray-800">Rs. {{ number_format($payment->amount, 2) }}</p>
                    </div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $methodColors[$payment->payment_method] ?? 'bg-gray-100 text-gray-700' }}">
                            {{ $methodLabels[$payment->payment_method] ?? $payment->payment_method }}
                        </span>
                        @if($payment->payment_method === 'cheque')
                            <span class="text-xs text-gray-500">#{{ $payment->cheque_number }} · {{ $payment->bank?->name }}</span>
                        @endif
                    </div>
                    @if($payment->payment_method === 'cheque')
                        <p class="text-xs text-gray-400">Issued: {{ $payment->cheque_issued_date?->format('d M Y') }} · Due: {{ $payment->cheque_date?->format('d M Y') }}</p>
                    @endif
                    @if($payment->note)
                        <p class="text-xs text-gray-500 mt-1 italic">{{ $payment->note }}</p>
                    @endif
                    <div class="mt-3 pt-2 border-t border-gray-50">
                        <form action="{{ route('supplier-payments.destroy', $payment) }}" method="POST"
                              onsubmit="return confirm('Delete this payment?')"
                              class="inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 font-medium py-1 px-3 rounded hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <x-list-pagination :paginator="$payments" />
    @endif

</div>
@endsection
