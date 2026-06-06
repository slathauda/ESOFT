@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto w-full">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Customer Types</h1>
        <a href="{{ route('customer-types.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            + New Type
        </a>
    </div>

    @if($customerTypes->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <p class="text-gray-500 mb-4">No customer types found.</p>
            <a href="{{ route('customer-types.create') }}" class="text-blue-600 font-semibold hover:underline">Add your first customer type</a>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Name</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($customerTypes as $type)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3 font-semibold text-gray-800">{{ $type->name }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('customer-types.edit', $type) }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium px-2 py-1 rounded hover:bg-blue-50">Edit</a>
                                <form action="{{ route('customer-types.destroy', $type) }}" method="POST"
                                      onsubmit="return confirm('Delete customer type \'{{ addslashes($type->name) }}\'?')"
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
            @foreach($customerTypes as $type)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <h3 class="text-base font-bold text-gray-800 mb-3">{{ $type->name }}</h3>
                    <div class="flex gap-2 pt-2 border-t border-gray-50">
                        <a href="{{ route('customer-types.edit', $type) }}" class="text-sm text-blue-600 font-medium py-1 px-3 rounded hover:bg-blue-50">Edit</a>
                        <form action="{{ route('customer-types.destroy', $type) }}" method="POST"
                              onsubmit="return confirm('Delete customer type \'{{ addslashes($type->name) }}\'?')"
                              class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 font-medium py-1 px-3 rounded hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <x-list-pagination :paginator="$customerTypes" />

    @endif
</div>
@endsection
