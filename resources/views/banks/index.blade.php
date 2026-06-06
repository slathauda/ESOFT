@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto w-full">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Banks</h1>
        <a href="{{ route('banks.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            + Add Bank
        </a>
    </div>

    @foreach($errors->all() as $error)
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ $error }}</div>
    @endforeach

    @if($banks->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <p class="text-gray-500 mb-4">No banks added yet.</p>
            <a href="{{ route('banks.create') }}" class="text-blue-600 font-semibold hover:underline">Add your first bank</a>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Name</th>
                        <th class="px-5 py-3 text-center">Payments</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($banks as $bank)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3 font-semibold text-gray-800">{{ $bank->name }}</td>
                            <td class="px-5 py-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                    {{ $bank->supplier_payments_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('banks.edit', $bank) }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium px-2 py-1 rounded hover:bg-blue-50">Edit</a>
                                <form action="{{ route('banks.destroy', $bank) }}" method="POST"
                                      onsubmit="return confirm('Delete bank {{ addslashes($bank->name) }}?')"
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
            @foreach($banks as $bank)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-bold text-gray-800">{{ $bank->name }}</h3>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                            {{ $bank->supplier_payments_count }} payments
                        </span>
                    </div>
                    <div class="flex gap-2 pt-2 border-t border-gray-50">
                        <a href="{{ route('banks.edit', $bank) }}" class="text-sm text-blue-600 font-medium py-1 px-3 rounded hover:bg-blue-50">Edit</a>
                        <form action="{{ route('banks.destroy', $bank) }}" method="POST"
                              onsubmit="return confirm('Delete bank {{ addslashes($bank->name) }}?')"
                              class="inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 font-medium py-1 px-3 rounded hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <x-list-pagination :paginator="$banks" />

    @endif
</div>
@endsection
