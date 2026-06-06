@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6 flex items-center">
        <a href="{{ route('suppliers.index') }}" class="text-gray-500 hover:text-gray-700 mr-3">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Edit Supplier</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
        <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="mb-5">
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Company / Supplier Name *</label>
                <input type="text" name="name" id="name" required class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('name') border-red-500 @enderror" value="{{ old('name', $supplier->name) }}">
                @error('name') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label for="contact_number" class="block text-sm font-medium text-gray-700 mb-1">Contact Number *</label>
                <input type="tel" name="contact_number" id="contact_number" required class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('contact_number') border-red-500 @enderror" value="{{ old('contact_number', $supplier->contact_number) }}">
                @error('contact_number') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="mb-6">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Notes / Description</label>
                <textarea name="description" id="description" rows="3" class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('description') border-red-500 @enderror">{{ old('description', $supplier->description) }}</textarea>
                @error('description') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-gray-100">
                <a href="{{ route('suppliers.index') }}" class="px-5 py-3 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</a>
                <button type="submit" class="px-5 py-3 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-300">Update Supplier</button>
            </div>
        </form>
    </div>
</div>
@endsection
