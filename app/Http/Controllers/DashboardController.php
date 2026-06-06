<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\CashRegistry;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Stock data – visible to all roles (read-only)
        $products = Product::with(['category', 'subCategory', 'brand'])
            ->withSum(['stockTransactions as stock_in' => fn($q) => $q->where('type', '=', 'in')], 'quantity')
            ->withSum(['stockTransactions as stock_out' => fn($q) => $q->where('type', '=', 'out')], 'quantity')
            ->orderBy('name')
            ->get()
            ->map(function ($product) {
                $product->current_stock = ($product->stock_in ?? 0) - ($product->stock_out ?? 0);
                return $product;
            });

        $totalItemsInStock = $products->sum('current_stock');
        $lowStockCount     = $products->filter(fn ($p) =>
            $p->reorder_level !== null && $p->current_stock > 0 && $p->current_stock <= $p->reorder_level
        )->count();

        if ($user->isCashier()) {
            // Cashier: metrics scoped to their own invoices today
            $myInvoicesQuery = Invoice::where('user_id', $user->id);

            $myTodayInvoices = (clone $myInvoicesQuery)
                ->whereDate('invoice_date', today())
                ->get();

            $myTodaySales   = $myTodayInvoices->where('status', 'paid')->sum('total_amount');
            $myTodayCount   = $myTodayInvoices->where('status', 'paid')->count();
            $myDraftCount   = $myTodayInvoices->where('status', 'draft')->count();
            $todayRegistry  = $user->todayRegistry();

            return view('dashboard', compact(
                'products',
                'totalItemsInStock',
                'lowStockCount',
                'myTodaySales',
                'myTodayCount',
                'myDraftCount',
                'todayRegistry',
            ));
        }

        // Admin / Super Admin: global dashboard
        return view('dashboard', compact('products', 'totalItemsInStock', 'lowStockCount'));
    }
}
