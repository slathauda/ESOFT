<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $preset    = $request->get('preset', 'today');
        $dateRange = $this->parseDateRange($request);
        $startDate = $dateRange['start'];
        $endDate   = $dateRange['end'];

        $baseQuery = Expense::with('expenseCategory')
            ->whereDate('expense_date', '>=', $startDate->toDateString())
            ->whereDate('expense_date', '<=', $endDate->toDateString());

        // Accurate total across all pages
        $totalExpenses = (clone $baseQuery)->sum('amount');

        $expenses = (clone $baseQuery)
            ->orderBy('expense_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $categories = ExpenseCategory::orderBy('name')->get();

        return view('expenses.index', compact(
            'expenses',
            'categories',
            'totalExpenses',
            'startDate',
            'endDate',
            'preset'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount'              => 'required|numeric|min:0.01',
            'expense_date'        => 'required|date',
            'note'                => 'nullable|string|max:1000',
        ]);

        Expense::create($request->only('expense_category_id', 'amount', 'expense_date', 'note'));

        // Preserve current date filter when redirecting back
        $query = array_filter([
            'preset'     => $request->get('redirect_preset'),
            'start_date' => $request->get('redirect_start'),
            'end_date'   => $request->get('redirect_end'),
        ]);

        return redirect()->route('expenses.index', $query)
            ->with('success', 'Expense recorded successfully.');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();
        return redirect()->back()->with('success', 'Expense deleted.');
    }

    private function parseDateRange(Request $request): array
    {
        $preset = $request->get('preset', 'today');

        switch ($preset) {
            case 'week':
                return [
                    'start' => Carbon::now()->startOfWeek(Carbon::MONDAY)->startOfDay(),
                    'end'   => Carbon::now()->endOfWeek(Carbon::SUNDAY)->endOfDay(),
                ];
            case 'month':
                return [
                    'start' => Carbon::now()->startOfMonth()->startOfDay(),
                    'end'   => Carbon::now()->endOfMonth()->endOfDay(),
                ];
            case 'custom':
                $start = $request->get('start_date')
                    ? Carbon::parse($request->get('start_date'))->startOfDay()
                    : Carbon::today()->startOfDay();
                $end = $request->get('end_date')
                    ? Carbon::parse($request->get('end_date'))->endOfDay()
                    : Carbon::today()->endOfDay();
                if ($start->gt($end)) {
                    [$start, $end] = [$end, $start];
                }
                return ['start' => $start, 'end' => $end];
            default: // today
                return [
                    'start' => Carbon::today()->startOfDay(),
                    'end'   => Carbon::today()->endOfDay(),
                ];
        }
    }
}
