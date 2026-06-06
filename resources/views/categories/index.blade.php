@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Product Categories</h1>
        <a href="{{ route('categories.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
            + New Category
        </a>
    </div>

    @if($categories->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center text-gray-500">
            <p>No categories found.</p>
            <a href="{{ route('categories.create') }}" class="text-blue-600 font-semibold hover:underline mt-2 inline-block">Add your first category</a>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Name</th>
                        <th class="px-5 py-3 text-center">Subcategories</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($categories as $category)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3 font-semibold text-gray-800">{{ $category->name }}</td>
                            <td class="px-5 py-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                    {{ $category->sub_categories_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-gray-500 max-w-xs truncate">{{ $category->description ?? '—' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('categories.subcategories.index', $category) }}" class="text-green-700 hover:text-green-900 text-sm font-medium px-2 py-1 rounded hover:bg-green-50">Manage</a>
                                <a href="{{ route('categories.edit', $category) }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium px-2 py-1 rounded hover:bg-blue-50">Edit</a>
                                <form action="{{ route('categories.destroy', $category) }}" method="POST"
                                      onsubmit="return confirm('Delete category {{ addslashes($category->name) }}?')"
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
            @foreach($categories as $category)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <div class="flex items-start justify-between mb-2">
                        <div>
                            <h3 class="text-base font-bold text-gray-800">{{ $category->name }}</h3>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 mt-1">
                                {{ $category->sub_categories_count }} subcategories
                            </span>
                        </div>
                        <a href="{{ route('categories.subcategories.index', $category) }}" class="text-green-700 hover:bg-green-50 rounded px-2 py-1 text-xs font-bold">Manage</a>
                    </div>
                    @if($category->description)
                        <p class="text-sm text-gray-500 mb-2">{{ $category->description }}</p>
                    @endif
                    <div class="flex gap-2 pt-2 border-t border-gray-50">
                        <a href="{{ route('categories.edit', $category) }}" class="text-sm text-blue-600 font-medium py-1 px-3 rounded hover:bg-blue-50">Edit</a>
                        <form action="{{ route('categories.destroy', $category) }}" method="POST"
                              onsubmit="return confirm('Delete category {{ addslashes($category->name) }}?')"
                              class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 font-medium py-1 px-3 rounded hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <x-list-pagination :paginator="$categories" />

    @endif
</div>
@endsection
