@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Goods Received Notes (GRN)</h1>
        <a href="{{ route('grns.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            + New GRN
        </a>
    </div>

    @if($grns->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <p class="text-gray-500 mb-4">No GRNs recorded yet.</p>
            <a href="{{ route('grns.create') }}" class="text-blue-600 font-semibold hover:underline">Receive your first stock</a>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">GRN #</th>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($grns as $grn)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                                    #{{ $grn->grn_number }}
                                </span>
                            </td>
                            <td class="px-5 py-3 font-semibold text-gray-800">{{ $grn->supplier->name }}</td>
                            <td class="px-5 py-3 text-gray-500">{{ $grn->grn_date->format('M d, Y') }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('grns.show', $grn) }}"
                                   class="text-blue-600 hover:text-blue-800 text-sm font-medium px-2 py-1 rounded hover:bg-blue-50">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="md:hidden space-y-3">
            @foreach($grns as $grn)
                <a href="{{ route('grns.show', $grn) }}"
                   class="block bg-white rounded-xl shadow-sm border border-gray-100 p-4 hover:shadow-md hover:border-blue-200 transition-all group">
                    <div class="flex items-start justify-between mb-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                            #{{ $grn->grn_number }}
                        </span>
                        <span class="text-sm text-gray-400">{{ $grn->grn_date->format('M d, Y') }}</span>
                    </div>
                    <h3 class="text-base font-bold text-gray-800 group-hover:text-blue-600 transition-colors mb-1">
                        {{ $grn->supplier->name }}
                    </h3>
                    <div class="flex items-center justify-end text-sm text-gray-400 pt-2 border-t border-gray-50">
                        <span class="group-hover:text-blue-500 transition-colors">View Details</span>
                        <svg class="w-4 h-4 ml-1 group-hover:text-blue-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </div>
                </a>
            @endforeach
        </div>

        <x-list-pagination :paginator="$grns" />

    @endif
</div>
@endsection
