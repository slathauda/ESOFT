@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto pb-10">
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center">
            <a href="{{ route('grns.index') }}" class="text-gray-500 hover:text-gray-700 mr-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">GRN Details</h1>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-blue-100 text-blue-800">
            #{{ $grn->grn_number }}
        </span>
    </div>

    <!-- Header Info -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="text-sm font-medium text-gray-500 mb-1">Supplier</h3>
                <p class="text-lg font-bold text-gray-800">{{ $grn->supplier->name }}</p>
                <p class="text-sm text-gray-600 mt-1">{{ $grn->supplier->contact_number }}</p>
            </div>
            <div>
                <h3 class="text-sm font-medium text-gray-500 mb-1">Date Received</h3>
                <p class="text-lg font-bold text-gray-800">{{ $grn->grn_date->format('F d, Y') }}</p>
                <p class="text-sm text-gray-500 mt-1">Recorded: {{ $grn->created_at->format('M d, g:i A') }}</p>
            </div>
        </div>
    </div>

    <!-- Items List -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100 bg-gray-50/50">
            <h3 class="text-lg font-bold text-gray-800">Items Received</h3>
        </div>
        
        <!-- Mobile View -->
        <div class="block md:hidden divide-y divide-gray-100">
            @php $grandTotal = 0; @endphp
            @foreach($grn->grnItems as $item)
                @php 
                    $rowTotal = $item->cost_price * $item->quantity;
                    $grandTotal += $rowTotal;
                @endphp
                <div class="p-4">
                    <h4 class="font-bold text-gray-800">{{ $item->product->name }}</h4>
                    @if($item->product->brand)
                        <p class="text-[10px] text-gray-500 uppercase tracking-wider mb-2">{{ $item->product->brand->name }}</p>
                    @endif
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div class="text-gray-500">Unit Cost (Original):</div>
                        <div class="text-right font-medium">{{ number_format($item->cost_price, 2) }}</div>
                        
                        <div class="text-gray-500">Recv Qty:</div>
                        <div class="text-right font-medium">{{ $item->quantity }}</div>
                        
                        <div class="text-gray-500">Item Disc:</div>
                        <div class="text-right font-medium text-red-500">-{{ number_format($item->discount, 2) }}</div>
                        
                        <div class="text-gray-500">Net Unit Cost:</div>
                        <div class="text-right font-medium">{{ number_format($item->quantity > 0 ? $item->total / $item->quantity : $item->cost_price, 2) }}</div>
                        
                        <div class="text-gray-500">Selling Price:</div>
                        <div class="text-right font-medium text-green-600">{{ number_format($item->selling_price, 2) }}</div>
                        
                        <div class="text-gray-500 pt-2 border-t border-gray-50 mt-1">Total:</div>
                        <div class="text-right font-bold text-gray-800 pt-2 border-t border-gray-50 mt-1">{{ number_format($item->total > 0 ? $item->total : $rowTotal, 2) }}</div>
                    </div>
                </div>
            @endforeach
            <div class="p-4 bg-gray-50 space-y-2 text-sm">
                <div class="flex justify-between items-center text-gray-600">
                    <span>Subtotal:</span>
                    <span>{{ number_format($grn->subtotal > 0 ? $grn->subtotal : $grandTotal, 2) }}</span>
                </div>
                @if($grn->total_discount > 0)
                <div class="flex justify-between items-center text-red-500">
                    <span>Total Discount:</span>
                    <span>-{{ number_format($grn->total_discount, 2) }}</span>
                </div>
                @endif
                <div class="flex justify-between items-center text-lg pt-2 border-t border-gray-200">
                    <span class="font-bold text-gray-700">Grand Total:</span>
                    <span class="font-bold text-blue-700">{{ number_format($grn->total_amount > 0 ? $grn->total_amount : $grandTotal, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Desktop View -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="p-4 font-medium text-gray-600">Product</th>
                        <th class="p-4 font-medium text-gray-600 text-right">Orig. Cost</th>
                        <th class="p-4 font-medium text-gray-600 text-right">Item Disc.</th>
                        <th class="p-4 font-medium text-gray-600 text-right">Net Cost</th>
                        <th class="p-4 font-medium text-gray-600 text-right">Set Selling Price</th>
                        <th class="p-4 font-medium text-gray-600 text-right">Quantity</th>
                        <th class="p-4 font-medium text-gray-600 text-right">Total Cost</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @php $grandTotal = 0; @endphp
                    @foreach($grn->grnItems as $item)
                        @php 
                            $rowTotal = $item->cost_price * $item->quantity;
                            $grandTotal += $rowTotal;
                        @endphp
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="p-4">
                                <div class="font-bold text-gray-800">{{ $item->product->name }}</div>
                                @if($item->product->brand)
                                    <div class="text-[10px] text-gray-500 uppercase tracking-wider">{{ $item->product->brand->name }}</div>
                                @endif
                            </td>
                            <td class="p-4 text-right text-gray-600">{{ number_format($item->cost_price, 2) }}</td>
                            <td class="p-4 text-right text-red-500">-{{ number_format($item->discount, 2) }}</td>
                            <td class="p-4 text-right text-gray-800">{{ number_format($item->quantity > 0 ? $item->total / $item->quantity : $item->cost_price, 2) }}</td>
                            <td class="p-4 text-right text-green-600 font-medium">{{ number_format($item->selling_price, 2) }}</td>
                            <td class="p-4 text-right font-bold text-gray-700">{{ $item->quantity }}</td>
                            <td class="p-4 text-right font-bold text-gray-800">{{ number_format($item->total > 0 ? $item->total : $rowTotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 border-t border-gray-200">
                    <tr>
                        <td colspan="6" class="p-4 text-right font-bold text-gray-700">Subtotal:</td>
                        <td class="p-4 text-right font-bold text-gray-800">{{ number_format($grn->subtotal > 0 ? $grn->subtotal : $grandTotal, 2) }}</td>
                    </tr>
                    @if($grn->total_discount > 0)
                    <tr>
                        <td colspan="6" class="p-4 text-right font-bold text-gray-700 text-red-500">Total Discount:</td>
                        <td class="p-4 text-right font-bold text-red-500">-{{ number_format($grn->total_discount, 2) }}</td>
                    </tr>
                    @endif
                    <tr class="bg-blue-50/50">
                        <td colspan="6" class="p-4 text-right font-bold text-gray-700 text-lg">Grand Total:</td>
                        <td class="p-4 text-right font-bold text-xl text-blue-700">{{ number_format($grn->total_amount > 0 ? $grn->total_amount : $grandTotal, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
