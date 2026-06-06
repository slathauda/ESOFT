@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto py-8">
    <div class="mb-8 flex items-center">
        <a href="{{ route('brands.index') }}" class="group flex items-center justify-center w-10 h-10 bg-white shadow-sm border border-gray-100 rounded-xl mr-4 hover:shadow-md transition-all active:scale-90">
            <svg class="w-5 h-5 text-gray-500 group-hover:text-blue-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">Edit Brand</h1>
            <p class="text-sm text-gray-500">Update details for <span class="text-blue-600 font-bold">{{ $brand->name }}</span></p>
        </div>
    </div>

    <form action="{{ route('brands.update', $brand) }}" method="POST" class="bg-white rounded-3xl shadow-xl shadow-gray-200/50 border border-gray-100 overflow-hidden">
        @csrf
        @method('PUT')

        <div class="p-8 space-y-6">
            <div>
                <label for="category_id" class="block text-sm font-bold text-gray-700 mb-2 ml-1">Category <span class="text-red-500">*</span></label>
                <div class="relative">
                    <select name="category_id" id="category_id" required 
                            class="w-full rounded-2xl border-gray-200 border p-4 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all appearance-none bg-gray-50/50 @error('category_id') border-red-500 @enderror">
                        <option value="">Select Category...</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $brand->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </div>
                </div>
                @error('category_id')
                    <p class="text-red-500 text-xs mt-2 ml-1 font-medium flex items-center">
                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="name" class="block text-sm font-bold text-gray-700 mb-2 ml-1">Brand Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="name" required 
                       class="w-full rounded-2xl border-gray-200 border p-4 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all bg-gray-50/50 @error('name') border-red-500 @enderror" 
                       value="{{ old('name', $brand->name) }}">
                @error('name')
                    <p class="text-red-500 text-xs mt-2 ml-1 font-medium flex items-center">
                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-bold text-gray-700 mb-2 ml-1">Description (Optional)</label>
                <textarea name="description" id="description" rows="4" 
                          class="w-full rounded-2xl border-gray-200 border p-4 focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all bg-gray-50/50" 
                          placeholder="Update details about this brand...">{{ old('description', $brand->description) }}</textarea>
            </div>
        </div>

        <div class="px-8 py-6 bg-gray-50 border-t border-gray-100 flex flex-col sm:flex-row gap-3">
            <button type="submit" class="flex-[2] bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 px-6 rounded-2xl shadow-lg shadow-blue-200 transition-all active:scale-95">
                Update Brand
            </button>
            <a href="{{ route('brands.index') }}" class="flex-1 bg-white hover:bg-gray-100 text-gray-600 font-bold py-4 px-6 rounded-2xl border border-gray-200 text-center transition-all active:scale-95">
                Cancel
            </a>
        </div>
    </form>
</div>

@endsection

