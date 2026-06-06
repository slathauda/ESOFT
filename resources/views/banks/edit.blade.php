@extends('layouts.app')

@section('content')
<div class="max-w-lg mx-auto w-full">
    <div class="mb-6">
        <a href="{{ route('banks.index') }}" class="text-sm text-blue-600 hover:text-blue-800 inline-flex items-center gap-1">
            <span aria-hidden="true">←</span> Banks
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 mt-2">Edit Bank</h1>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form action="{{ route('banks.update', $bank) }}" method="POST">
            @csrf @method('PUT')
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Bank Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $bank->name) }}"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400 @error('name') border-red-400 @enderror"
                       placeholder="e.g. Commercial Bank">
                @error('name')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex gap-3">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-5 rounded-lg text-sm transition-colors">
                    Update
                </button>
                <a href="{{ route('banks.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2 px-5 rounded-lg text-sm transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
