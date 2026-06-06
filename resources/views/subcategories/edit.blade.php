@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="mb-6 flex items-center">
        <a href="{{ route('categories.index') }}" class="text-gray-500 hover:text-gray-700 mr-3">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Edit Subcategory in {{ $category->name }}</h1>
    </div>

    <form action="{{ route('categories.subcategories.update', [$category, $subCategory]) }}" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        @csrf
        @method('PUT')
        
        <div class="mb-5">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Subcategory Name *</label>
            <input type="text" name="name" id="name" required class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('name') border-red-500 @enderror" value="{{ old('name', $subCategory->name) }}">
            @error('name')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description (Optional)</label>
            <textarea name="description" id="description" rows="3" class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500">{{ old('description', $subCategory->description) }}</textarea>
        </div>

        <div class="flex space-x-3">
            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg shadow-sm transition-colors">
                Update Subcategory
            </button>
            <a href="{{ route('categories.index') }}" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 px-4 rounded-lg text-center transition-colors">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
