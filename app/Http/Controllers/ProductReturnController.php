<?php

namespace App\Http\Controllers;

use App\Models\ProductReturn;
use Illuminate\Http\Request;

class ProductReturnController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $query = ProductReturn::with(['returnItems.product', 'invoice', 'user'])
            ->withCount('returnItems')
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('return_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('return_date', '<=', $request->date_to));

        if (auth()->user()->isCashier()) {
            $query->where('user_id', auth()->id());
        }

        $returns = $query->orderBy('id', 'desc')->get();
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        return view('returns.index', compact('returns', 'dateFrom', 'dateTo'));
    }
}
