@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto w-full" x-data="{ showAddForm: {{ $errors->any() ? 'true' : 'false' }} }">

    {{-- Header --}}
    <div class="mb-6 flex items-center justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Expenses</h1>
            <p class="text-sm text-gray-500 mt-0.5">
                {{ $startDate->format('M d, Y') }}
                @if($startDate->toDateString() !== $endDate->toDateString())
                    – {{ $endDate->format('M d, Y') }}
                @endif
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('expense-categories.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
                Categories
            </a>
            <button type="button"
                    @click="showAddForm = !showAddForm"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg text-sm transition-colors">
                + Add Expense
            </button>
        </div>
    </div>

    {{-- Add Expense Form (collapsible) --}}
    <div x-show="showAddForm"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-5"
         style="display:none;">
        <h3 class="text-base font-bold text-gray-800 mb-4">Add Expense</h3>

        @if($errors->any())
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded text-sm">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('expenses.store') }}" method="POST">
            @csrf
            {{-- Pass current filter back so we can preserve it after store redirect --}}
            <input type="hidden" name="redirect_preset" value="{{ $preset }}">
            <input type="hidden" name="redirect_start" value="{{ $startDate->format('Y-m-d') }}">
            <input type="hidden" name="redirect_end" value="{{ $endDate->format('Y-m-d') }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Category *</label>
                    @if($categories->isEmpty())
                        <p class="text-sm text-red-500">
                            No categories yet.
                            <a href="{{ route('expense-categories.create') }}" class="underline">Add one first.</a>
                        </p>
                    @else
                        <select name="expense_category_id" required
                                class="w-full rounded-lg border-gray-300 border p-2.5 text-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('expense_category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Amount (Rs.) *</label>
                    <input type="number" name="amount" step="0.01" min="0.01"
                           value="{{ old('amount') }}" required
                           class="w-full rounded-lg border-gray-300 border p-2.5 text-sm focus:ring-blue-500 focus:border-blue-500"
                           placeholder="0.00">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Date *</label>
                    <input type="date" name="expense_date"
                           value="{{ old('expense_date', now()->format('Y-m-d')) }}" required
                           class="w-full rounded-lg border-gray-300 border p-2.5 text-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Note <span class="text-gray-300 font-normal normal-case">(optional)</span></label>
                    <input type="text" name="note" value="{{ old('note') }}" maxlength="1000"
                           class="w-full rounded-lg border-gray-300 border p-2.5 text-sm focus:ring-blue-500 focus:border-blue-500"
                           placeholder="e.g. Office supplies">
                </div>
            </div>
            <div class="mt-4 flex gap-3">
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-6 rounded-lg text-sm transition-colors">
                    Save Expense
                </button>
                <button type="button"
                        @click="showAddForm = false"
                        class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2.5 px-6 rounded-lg text-sm transition-colors">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    {{-- Date Range Filter --}}
    <form method="GET" action="{{ route('expenses.index') }}">
        <x-date-range-filter :preset="$preset"
                             :start-date="$startDate->format('Y-m-d')"
                             :end-date="$endDate->format('Y-m-d')" />
    </form>

    {{-- Summary Card --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-5">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <p class="text-sm text-gray-500 font-medium">Total Expenses</p>
                <p class="text-xl sm:text-2xl font-bold text-red-600 mt-0.5">Rs. {{ number_format($totalExpenses, 2) }}</p>
                <p class="text-xs text-gray-400 mt-0.5">{{ $expenses->total() }} {{ Str::plural('entry', $expenses->total()) }} in this period</p>
            </div>
            <div class="text-right">
                <p class="text-xs text-gray-400 font-medium uppercase tracking-wider">Period</p>
                <p class="text-sm font-semibold text-gray-700">
                    @if($startDate->toDateString() === $endDate->toDateString())
                        {{ $startDate->format('M d, Y') }}
                    @else
                        {{ $startDate->format('M d') }} – {{ $endDate->format('M d, Y') }}
                    @endif
                </p>
            </div>
        </div>
    </div>

    @if($expenses->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <div class="text-gray-300 mb-3">
                <svg class="w-12 h-12 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
            </div>
            <p class="text-gray-500 font-medium">No expenses recorded for this period.</p>
            <button type="button" @click="showAddForm = true"
                    class="mt-4 inline-block bg-blue-600 text-white py-2 px-5 rounded-lg text-sm font-semibold hover:bg-blue-700 transition-colors">
                Add First Expense
            </button>
        </div>
    @else

        {{-- Desktop Table --}}
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                        <th class="px-5 py-3">Note</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($expenses as $expense)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3 text-gray-600 whitespace-nowrap">
                                {{ $expense->expense_date->format('M d, Y') }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">
                                    {{ $expense->expenseCategory->name }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right font-bold text-red-600">
                                Rs. {{ number_format($expense->amount, 2) }}
                            </td>
                            <td class="px-5 py-3 text-gray-500 max-w-xs truncate">
                                {{ $expense->note ?? '—' }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <form action="{{ route('expenses.destroy', $expense) }}" method="POST"
                                      onsubmit="return confirm('Delete this expense?')"
                                      class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-sm font-medium px-2 py-1 rounded hover:bg-red-50">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 border-t border-gray-200">
                        <td colspan="2" class="px-5 py-3 text-xs font-bold text-gray-500 uppercase tracking-wider">
                            Page total
                        </td>
                        <td class="px-5 py-3 text-right font-bold text-red-700">
                            Rs. {{ number_format($expenses->getCollection()->sum('amount'), 2) }}
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Mobile Cards --}}
        <div class="md:hidden space-y-3">
            @foreach($expenses as $expense)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <div class="flex items-start justify-between mb-2">
                        <div>
                            <p class="text-xs text-gray-400 font-medium">{{ $expense->expense_date->format('M d, Y') }}</p>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-orange-100 text-orange-700 mt-1">
                                {{ $expense->expenseCategory->name }}
                            </span>
                        </div>
                        <p class="text-lg font-bold text-red-600">Rs. {{ number_format($expense->amount, 2) }}</p>
                    </div>
                    @if($expense->note)
                        <p class="text-sm text-gray-500 mb-2">{{ $expense->note }}</p>
                    @endif
                    <div class="pt-2 border-t border-gray-50 flex justify-end">
                        <form action="{{ route('expenses.destroy', $expense) }}" method="POST"
                              onsubmit="return confirm('Delete this expense?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-sm text-red-500 font-medium py-1 px-3 rounded hover:bg-red-50">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <x-list-pagination :paginator="$expenses" />

    @endif
</div>
@endsection
