@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Customers</h1>
        <a href="{{ route('customers.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            + New Customer
        </a>
    </div>

    {{-- Search --}}
    <form method="GET" action="{{ route('customers.index') }}" class="mb-5">
        <div class="flex gap-3">
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Search by name…"
                   class="flex-1 rounded-lg border-gray-300 border p-2.5 text-sm focus:ring-blue-500 focus:border-blue-500">
            <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2.5 px-4 rounded-lg text-sm transition-colors">Search</button>
            @if($search)
                <a href="{{ route('customers.index') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-600 font-medium py-2.5 px-4 rounded-lg text-sm transition-colors">Clear</a>
            @endif
        </div>
    </form>

    @if($customers->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <p class="text-gray-500 mb-4">No customers found.</p>
            <a href="{{ route('customers.create') }}" class="text-blue-600 font-semibold hover:underline">Add your first customer</a>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Name</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Contacts</th>
                        <th class="px-5 py-3">Address</th>
                        <th class="px-5 py-3">Discounts</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($customers as $customer)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3 font-semibold text-gray-800">{{ $customer->name }}</td>
                            <td class="px-5 py-3">
                                @if($customer->customerType)
                                    <span class="inline-block bg-blue-50 text-blue-700 text-xs font-medium px-2 py-0.5 rounded-full">{{ $customer->customerType->name }}</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if($customer->contacts->isNotEmpty())
                                    <div class="space-y-0.5">
                                        @foreach($customer->contacts->take(2) as $contact)
                                            <span class="block text-sm text-gray-700 {{ $contact->is_primary ? 'font-semibold' : '' }}">
                                                {{ $contact->contact_number }}
                                                @if($contact->is_primary) <span class="text-xs text-blue-500">(primary)</span> @endif
                                            </span>
                                        @endforeach
                                        @if($customer->contacts->count() > 2)
                                            <span class="text-xs text-gray-400">+{{ $customer->contacts->count() - 2 }} more</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-gray-500 max-w-[160px] truncate">{{ $customer->address ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-600 whitespace-nowrap text-xs">
                                @if($customer->default_overall_discount > 0 || $customer->default_item_discount > 0)
                                    <div>Overall: {{ $customer->default_overall_discount }}%</div>
                                    <div>Item: {{ $customer->default_item_discount }}%</div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('customers.edit', $customer) }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium px-2 py-1 rounded hover:bg-blue-50">Edit</a>
                                <form action="{{ route('customers.destroy', $customer) }}" method="POST"
                                      onsubmit="return confirm('Delete customer \'{{ addslashes($customer->name) }}\'?')"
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
            @foreach($customers as $customer)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <div class="flex items-start justify-between mb-1">
                        <h3 class="text-base font-bold text-gray-800">{{ $customer->name }}</h3>
                        @if($customer->customerType)
                            <span class="inline-block bg-blue-50 text-blue-700 text-xs font-medium px-2 py-0.5 rounded-full ml-2 shrink-0">{{ $customer->customerType->name }}</span>
                        @endif
                    </div>
                    @if($customer->contacts->isNotEmpty())
                        <p class="text-sm text-gray-600 mb-1">
                            {{ $customer->contacts->firstWhere('is_primary', true)?->contact_number ?? $customer->contacts->first()->contact_number }}
                        </p>
                    @endif
                    @if($customer->address)
                        <p class="text-sm text-gray-500 mb-1 line-clamp-2">{{ $customer->address }}</p>
                    @endif
                    @if($customer->default_overall_discount > 0 || $customer->default_item_discount > 0)
                        <p class="text-xs text-green-700 mb-2">Discount: {{ $customer->default_overall_discount }}% overall / {{ $customer->default_item_discount }}% item</p>
                    @endif
                    <div class="flex gap-2 pt-2 border-t border-gray-50">
                        <a href="{{ route('customers.edit', $customer) }}" class="text-sm text-blue-600 font-medium py-1 px-3 rounded hover:bg-blue-50">Edit</a>
                        <form action="{{ route('customers.destroy', $customer) }}" method="POST"
                              onsubmit="return confirm('Delete customer \'{{ addslashes($customer->name) }}\'?')"
                              class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 font-medium py-1 px-3 rounded hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <x-list-pagination :paginator="$customers" />

    @endif
</div>
@endsection
