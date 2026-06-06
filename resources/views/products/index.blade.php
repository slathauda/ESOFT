@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto w-full">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Products</h1>
        <a href="{{ route('products.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            + New Product
        </a>
    </div>

    @if($products->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <p class="text-gray-500 mb-4">No products found.</p>
            <a href="{{ route('products.create') }}" class="text-blue-600 font-semibold hover:underline">Add your first product</a>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Sub-category</th>
                        <th class="px-5 py-3">Brand</th>
                        <th class="px-5 py-3">Barcode</th>
                        <th class="px-5 py-3 text-right">In stock</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($products as $product)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-gray-800">{{ $product->name }}</p>
                                @if($product->description)
                                    <p class="text-xs text-gray-400 mt-0.5 truncate max-w-xs">{{ $product->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                    {{ $product->category?->name ?? 'Uncategorized' }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                                    {{ $product->subCategory?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                    {{ $product->brand?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                @if($product->barcode)
                                    <span class="font-mono text-xs text-gray-700 bg-gray-100 px-2 py-0.5 rounded">{{ $product->barcode }}</span>
                                @else
                                    <span class="text-gray-300 text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <span class="font-bold text-lg {{ $product->current_stock > 0 ? 'text-green-600' : 'text-red-500' }}">
                                    {{ $product->current_stock }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('products.edit', $product) }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium px-2 py-1 rounded hover:bg-blue-50">Edit</a>
                                <form action="{{ route('products.destroy', $product) }}" method="POST"
                                      onsubmit="return confirm('Delete product {{ addslashes($product->name) }}?')"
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
            @foreach($products as $product)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <div class="flex items-start justify-between mb-2">
                        <h3 class="text-base font-bold text-gray-800 pr-2 leading-tight">{{ $product->name }}</h3>
                        <span class="font-bold text-xl flex-shrink-0 {{ $product->current_stock > 0 ? 'text-green-600' : 'text-red-500' }}">
                            {{ $product->current_stock }}
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                            {{ $product->category?->name ?? 'Uncategorized' }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                            {{ $product->subCategory?->name ?? 'No sub' }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                            {{ $product->brand?->name ?? 'No brand' }}
                        </span>
                    </div>
                    @if($product->description)
                        <p class="text-xs text-gray-500 mb-2 line-clamp-2">{{ $product->description }}</p>
                    @endif
                    @if($product->barcode)
                        <p class="text-xs text-gray-400 mb-2 font-mono">
                            <span class="text-gray-500 font-sans font-medium">Barcode:</span> {{ $product->barcode }}
                        </p>
                    @endif
                    <div class="flex gap-2 pt-2 border-t border-gray-50">
                        <a href="{{ route('products.edit', $product) }}" class="text-sm text-blue-600 font-medium py-1 px-3 rounded hover:bg-blue-50">Edit</a>
                        <form action="{{ route('products.destroy', $product) }}" method="POST"
                              onsubmit="return confirm('Delete product {{ addslashes($product->name) }}?')"
                              class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 font-medium py-1 px-3 rounded hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <x-list-pagination :paginator="$products" />

    @endif
</div>
@endsection
