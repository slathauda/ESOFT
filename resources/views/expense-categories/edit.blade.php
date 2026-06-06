@extends('layouts.app')

@section('content')
<div class="max-w-lg mx-auto w-full">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Edit Expense Category</h1>
        <a href="{{ route('expense-categories.index') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">Cancel</a>
    </div>

    @if($errors->any())
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <ul class="list-disc pl-5 text-sm">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form action="{{ route('expense-categories.update', $expenseCategory) }}" method="POST" class="space-y-5">
            @csrf @method('PUT')
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Category Name *</label>
                <input type="text" name="name" value="{{ old('name', $expenseCategory->name) }}" required
                       class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                <textarea name="description" rows="3"
                          class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 text-sm">{{ old('description', $expenseCategory->description) }}</textarea>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-5 rounded-lg text-sm transition-colors">
                    Update Category
                </button>
                <a href="{{ route('expense-categories.index') }}" class="flex-1 text-center bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2.5 px-5 rounded-lg text-sm transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
