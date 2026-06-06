<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Expense;
use App\Models\SupplierPayment;
use App\Models\CashRegistry;
use App\Models\ProductReturn;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index');
    }

    public function sales(Request $request)
    {
        $preset = $request->get('preset', 'today');
        $dateRange = $this->parseDateRange($request);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        // All paid invoices in the range (filtered by invoice_date)
        $invoices = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->with(['invoiceItems.product.brand'])
            ->orderBy('invoice_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Summary metrics
        $totalSales    = $invoices->sum('total_amount');
        $totalDiscount = $invoices->sum('total_discount');
        $invoiceCount  = $invoices->count();
        $avgOrderValue = $invoiceCount > 0 ? $totalSales / $invoiceCount : 0;

        // Profit = revenue (total_amount already after discount) – cost
        $totalCost = $invoices->sum(function ($invoice) {
            return $invoice->invoiceItems->sum(fn($item) => $item->cost_price * $item->quantity);
        });
        $totalProfit  = $totalSales - $totalCost;
        $profitMargin = $totalSales > 0 ? ($totalProfit / $totalSales) * 100 : 0;

        // Items sold
        $itemsSold = $invoices->sum(fn($invoice) => $invoice->invoiceItems->sum('quantity'));

        // Payment method breakdown
        $paymentBreakdown = $invoices->groupBy('payment_method')->map(fn($group) => [
            'count'  => $group->count(),
            'amount' => $group->sum('total_amount'),
        ]);

        // Top 5 products by quantity sold
        $topProducts = InvoiceItem::select(
                'product_id',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(total) as total_revenue'),
                DB::raw('SUM(cost_price * quantity) as total_cost')
            )
            ->whereHas('invoice', fn($q) => $q->where('status', 'paid')
                ->whereBetween('invoice_date', [$startDate->toDateString(), $endDate->toDateString()]))
            ->with(['product.brand'])
            ->groupBy('product_id')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        return view('reports.sales', compact(
            'invoices',
            'totalSales',
            'totalDiscount',
            'totalCost',
            'totalProfit',
            'profitMargin',
            'invoiceCount',
            'avgOrderValue',
            'itemsSold',
            'topProducts',
            'paymentBreakdown',
            'startDate',
            'endDate',
            'preset'
        ));
    }

    public function profitLoss(Request $request)
    {
        $preset    = $request->get('preset', 'today');
        $dateRange = $this->parseDateRange($request);
        $startDate = $dateRange['start'];
        $endDate   = $dateRange['end'];

        // Paid invoices in period (by invoice_date)
        $invoices = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->with(['invoiceItems'])
            ->get();

        $revenue       = $invoices->sum('total_amount');
        $totalDiscount = $invoices->sum('total_discount');
        $invoiceCount  = $invoices->count();

        $costOfGoods = $invoices->sum(function ($invoice) {
            return $invoice->invoiceItems->sum(fn ($item) => $item->cost_price * $item->quantity);
        });

        $grossProfit = $revenue - $costOfGoods;
        $grossMargin = $revenue > 0 ? ($grossProfit / $revenue) * 100 : 0;

        // Expenses in period (by expense_date)
        $expenses = Expense::with('expenseCategory')
            ->whereDate('expense_date', '>=', $startDate->toDateString())
            ->whereDate('expense_date', '<=', $endDate->toDateString())
            ->get();

        $totalExpenses = $expenses->sum('amount');
        $expenseCount  = $expenses->count();

        // Group expenses by category name for breakdown
        $expensesByCategory = $expenses
            ->groupBy(fn ($e) => $e->expenseCategory?->name ?? 'Uncategorized')
            ->map(fn ($group) => $group->sum('amount'))
            ->sortByDesc(fn ($amount) => $amount);

        // Supplier payments in period (by payment_date)
        $supplierPayments = SupplierPayment::whereDate('payment_date', '>=', $startDate->toDateString())
            ->whereDate('payment_date', '<=', $endDate->toDateString())
            ->get();

        $totalSupplierPayments = $supplierPayments->sum('amount');
        $supplierPaymentCount  = $supplierPayments->count();

        $netProfit = $grossProfit - $totalExpenses - $totalSupplierPayments;
        $netMargin = $revenue > 0 ? ($netProfit / $revenue) * 100 : 0;

        return view('reports.profit-loss', compact(
            'revenue',
            'totalDiscount',
            'costOfGoods',
            'grossProfit',
            'grossMargin',
            'totalExpenses',
            'expensesByCategory',
            'expenseCount',
            'totalSupplierPayments',
            'supplierPaymentCount',
            'netProfit',
            'netMargin',
            'invoiceCount',
            'startDate',
            'endDate',
            'preset'
        ));
    }

    public function cashRegistry(Request $request)
    {
        $preset    = $request->get('preset', 'today');
        $dateRange = $this->parseDateRange($request);
        $startDate = $dateRange['start'];
        $endDate   = $dateRange['end'];

        $query = CashRegistry::with(['user', 'denominations'])
            ->whereBetween('registry_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('registry_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $registries = $query->get();

        // Attach computed values
        $registries->each(function ($registry) {
            $registry->cash_sales_total       = $registry->cashSalesTotal();
            $registry->expected_closing        = $registry->expectedClosingBalance();
            $registry->computed_discrepancy    = $registry->isClosed() ? $registry->discrepancy() : null;
        });

        $users = User::orderBy('name')->get();

        $totalOpeningBalance = $registries->sum('opening_balance');
        $totalCashSales      = $registries->sum('cash_sales_total');
        $totalClosingBalance = $registries->whereNotNull('closing_balance')->sum('closing_balance');

        return view('reports.cash-registry', compact(
            'registries',
            'users',
            'totalOpeningBalance',
            'totalCashSales',
            'totalClosingBalance',
            'startDate',
            'endDate',
            'preset'
        ));
    }

    public function returns(Request $request)
    {
        $preset    = $request->get('preset', 'today');
        $dateRange = $this->parseDateRange($request);
        $startDate = $dateRange['start'];
        $endDate   = $dateRange['end'];

        $returns = ProductReturn::with(['returnItems.product', 'returnItems.originalInvoice', 'invoice', 'user'])
            ->whereBetween('return_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('return_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $completedReturns = $returns->where('status', 'completed');

        $returnCount       = $completedReturns->count();
        $totalReturnAmount = $completedReturns->sum('return_amount');
        $avgReturnValue    = $returnCount > 0 ? $totalReturnAmount / $returnCount : 0;

        $allCompletedItems = $completedReturns->flatMap(fn ($r) => $r->returnItems);
        $totalItemsReturned = $allCompletedItems->sum('quantity');
        $restockedItems     = $allCompletedItems->where('condition', 'good')->sum('quantity');
        $damagedItems       = $allCompletedItems->where('condition', 'damaged')->sum('quantity');

        $refundBreakdown = $completedReturns->groupBy('refund_method')->map(fn ($group) => [
            'count'  => $group->count(),
            'amount' => $group->sum('return_amount'),
        ]);

        return view('reports.returns', compact(
            'returns',
            'returnCount',
            'totalReturnAmount',
            'avgReturnValue',
            'totalItemsReturned',
            'restockedItems',
            'damagedItems',
            'refundBreakdown',
            'startDate',
            'endDate',
            'preset'
        ));
    }

    public function reorderLevel()
    {
        ['groupedBySupplier' => $groupedBySupplier, 'totalProducts' => $totalProducts] = $this->buildReorderLevelData();

        return view('reports.reorder-level', compact('groupedBySupplier', 'totalProducts'));
    }

    public function reorderLevelPdf()
    {
        ['groupedBySupplier' => $groupedBySupplier, 'totalProducts' => $totalProducts] = $this->buildReorderLevelData();

        $pdf = Pdf::loadView('reports.reorder-level-pdf', compact('groupedBySupplier', 'totalProducts'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('reorder-level-report-' . now()->format('Y-m-d') . '.pdf');
    }

    private function buildReorderLevelData(): array
    {
        $products = Product::with('category')
            ->whereNotNull('reorder_level')
            ->withSum(['stockTransactions as stock_in' => fn ($q) => $q->where('type', 'in')], 'quantity')
            ->withSum(['stockTransactions as stock_out' => fn ($q) => $q->where('type', 'out')], 'quantity')
            ->get()
            ->map(fn ($p) => tap($p, fn ($x) => $x->current_stock = (int) ($x->stock_in ?? 0) - (int) ($x->stock_out ?? 0)))
            ->filter(fn ($p) => $p->current_stock <= $p->reorder_level);

        if ($products->isEmpty()) {
            return ['groupedBySupplier' => collect(), 'totalProducts' => 0];
        }

        $productIds = $products->pluck('id');

        $latestDates = DB::table('grn_items')
            ->join('grns', 'grn_items.grn_id', '=', 'grns.id')
            ->whereIn('grn_items.product_id', $productIds)
            ->select('grn_items.product_id', DB::raw('MAX(grns.grn_date) as max_grn_date'))
            ->groupBy('grn_items.product_id');

        $latestSupplier = DB::table('grn_items')
            ->join('grns', 'grn_items.grn_id', '=', 'grns.id')
            ->join('suppliers', 'grns.supplier_id', '=', 'suppliers.id')
            ->joinSub($latestDates, 'latest', fn ($j) =>
                $j->on('grn_items.product_id', '=', 'latest.product_id')
                  ->on('grns.grn_date', '=', 'latest.max_grn_date'))
            ->whereIn('grn_items.product_id', $productIds)
            ->select('grn_items.product_id', 'suppliers.name as supplier_name', 'grns.grn_date as last_grn_date')
            ->get()
            ->unique('product_id')
            ->keyBy('product_id');

        $rows = $products->map(function ($p) use ($latestSupplier) {
            $s = $latestSupplier->get($p->id);
            return [
                'product'       => $p,
                'supplier_name' => $s?->supplier_name ?? 'Unknown Supplier',
                'last_grn_date' => $s?->last_grn_date,
                'current_stock' => $p->current_stock,
                'reorder_level' => $p->reorder_level,
                'stock_gap'     => $p->reorder_level - $p->current_stock,
            ];
        });

        $groupedBySupplier = $rows->groupBy('supplier_name')
            ->sortBy(fn ($g, $name) => $name === 'Unknown Supplier' ? 'zzz' : $name);

        return ['groupedBySupplier' => $groupedBySupplier, 'totalProducts' => $rows->count()];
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
                $start = $request->get('start_date') ? Carbon::parse($request->get('start_date'))->startOfDay() : Carbon::today()->startOfDay();
                $end   = $request->get('end_date')   ? Carbon::parse($request->get('end_date'))->endOfDay()     : Carbon::today()->endOfDay();
                // Ensure start <= end
                if ($start->gt($end)) {
                    [$start, $end] = [$end, $start];
                }
                return ['start' => $start, 'end' => $end];
            case 'today':
            default:
                return [
                    'start' => Carbon::today()->startOfDay(),
                    'end'   => Carbon::today()->endOfDay(),
                ];
        }
    }
}
