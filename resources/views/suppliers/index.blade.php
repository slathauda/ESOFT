@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Suppliers</h1>
        <a href="{{ route('suppliers.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            + New Supplier
        </a>
    </div>

    @if($suppliers->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <p class="text-gray-500 mb-4">No suppliers found.</p>
            <a href="{{ route('suppliers.create') }}" class="text-blue-600 font-semibold hover:underline">Add your first supplier</a>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Name</th>
                        <th class="px-5 py-3">Contact</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($suppliers as $supplier)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3 font-semibold text-gray-800">{{ $supplier->name }}</td>
                            <td class="px-5 py-3 text-gray-600">{{ $supplier->contact_number }}</td>
                            <td class="px-5 py-3 text-gray-500 max-w-xs truncate">{{ $supplier->description ?? '—' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('supplier-payments.index', ['supplier_id' => $supplier->id]) }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium px-2 py-1 rounded hover:bg-gray-50">Payments</a>
                                <a href="{{ route('suppliers.edit', $supplier) }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium px-2 py-1 rounded hover:bg-blue-50">Edit</a>
                                <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST"
                                      onsubmit="return confirm('Delete supplier {{ addslashes($supplier->name) }}?')"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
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
            @foreach($suppliers as $supplier)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <h3 class="text-base font-bold text-gray-800 mb-1">{{ $supplier->name }}</h3>
                    <p class="text-sm text-gray-600 mb-1 flex items-center gap-1">
                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                        {{ $supplier->contact_number }}
                    </p>
                    @if($supplier->description)
                        <p class="text-sm text-gray-500 mb-3 line-clamp-2">{{ $supplier->description }}</p>
                    @endif
                    <div class="flex gap-2 pt-2 border-t border-gray-50">
                        <a href="{{ route('supplier-payments.index', ['supplier_id' => $supplier->id]) }}" class="text-sm text-gray-600 font-medium py-1 px-3 rounded hover:bg-gray-50">Payments</a>
                        <a href="{{ route('suppliers.edit', $supplier) }}" class="text-sm text-blue-600 font-medium py-1 px-3 rounded hover:bg-blue-50">Edit</a>
                        <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST"
                              onsubmit="return confirm('Delete supplier {{ addslashes($supplier->name) }}?')"
                              class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 font-medium py-1 px-3 rounded hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <x-list-pagination :paginator="$suppliers" />

    @endif
</div>
@endsection
