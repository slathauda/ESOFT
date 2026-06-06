<?php

namespace App\Http\Controllers;

use App\Models\GrnItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\ProductReturnItem;
use App\Models\Setting;
use App\Models\StockTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $query = Invoice::withCount('invoiceItems')
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('invoice_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('invoice_date', '<=', $request->date_to));

        // Cashiers only see their own invoices
        if (auth()->user()->isCashier()) {
            $query->where('user_id', auth()->id());
        }

        $invoices = $query->orderBy('id', 'desc')->get();

        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        return view('invoices.index', compact('invoices', 'dateFrom', 'dateTo'));
    }

    public function create()
    {
        $stockPickingType = Setting::get('pos.stock_picking_type', 'fifo');

        return view('invoices.create', compact('stockPickingType'));
    }

    public function pos()
    {
        $barcodeType        = Setting::get('barcode_type', 'CODE128');
        $printerName        = Setting::get('printer.name', '');
        $autoPrintInvoiceId = session('auto_print_invoice');
        $stockPickingType   = Setting::get('pos.stock_picking_type', 'fifo');
        $screenLayout       = Setting::get('pos.screen_layout', 'layout_01');

        $view = $screenLayout === 'layout_02' ? 'invoices.pos_2' : 'invoices.pos';

        return view($view, compact('barcodeType', 'printerName', 'autoPrintInvoiceId', 'stockPickingType'));
    }

    public function searchProducts(Request $request)
    {
        $q = $request->get('q', '');

        $products = Product::with(['brand', 'category'])
            ->when($q, function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$q}%"))
                        ->orWhere('barcode', $q);
                });
            })
            ->orderBy('name')
            ->get();

        // Compute available stock and next pick selling price (FIFO or LIFO per POS settings)
        $result = $products->map(function ($product) use ($q) {
            $stockIn = StockTransaction::where('product_id', $product->id)->where('type', 'in')->sum('quantity');
            $stockOut = StockTransaction::where('product_id', $product->id)->where('type', 'out')->sum('quantity');
            $available = $stockIn - $stockOut;

            if ($available <= 0) {
                return null;
            }

            // Batch price: determined by stock picking method (FIFO = oldest first, LIFO = newest first)
            $pickingOrder = Setting::get('pos.stock_picking_type', 'fifo') === 'lifo' ? 'desc' : 'asc';
            $batches = DB::table('grn_items')
                ->join('grns', 'grns.id', '=', 'grn_items.grn_id')
                ->where('grn_items.product_id', $product->id)
                ->select('grn_items.id', 'grn_items.quantity', 'grn_items.selling_price')
                ->orderBy('grns.grn_date', $pickingOrder)
                ->orderBy('grn_items.id', $pickingOrder)
                ->get();

            $batchPrice = null;
            foreach ($batches as $batch) {
                $soldQty = StockTransaction::where('grn_item_id', $batch->id)->where('type', 'out')->sum('quantity');
                $returnedQty = StockTransaction::where('grn_item_id', $batch->id)->where('type', 'in')->sum('quantity');
                if (($batch->quantity - $soldQty + $returnedQty) > 0) {
                    $batchPrice = (float) $batch->selling_price;
                    break;
                }
            }

            return [
                'id' => $product->id,
                'name' => $product->name,
                'brand' => $product->brand?->name,
                'category' => $product->category?->name,
                'description' => $product->description,
                'selling_price' => $batchPrice,
                'available_stock' => $available,
                'barcode_exact_match' => $q !== '' && $product->barcode !== null && $product->barcode === $q,
            ];
        })->filter()->values();

        return response()->json($result);
    }

    public function getProductBatches(Product $product)
    {
        $pickingOrder = Setting::get('pos.stock_picking_type', 'fifo') === 'lifo' ? 'desc' : 'asc';
        $batches = DB::table('grn_items')
            ->join('grns', 'grns.id', '=', 'grn_items.grn_id')
            ->where('grn_items.product_id', $product->id)
            ->select(
                'grn_items.id as grn_item_id',
                'grn_items.quantity as original_quantity',
                DB::raw('IF(grn_items.total > 0, grn_items.total / grn_items.quantity, grn_items.cost_price) as cost_price'),
                'grn_items.selling_price',
                'grns.grn_number',
                'grns.grn_date'
            )
            ->orderBy('grns.grn_date', $pickingOrder)
            ->orderBy('grn_items.id', $pickingOrder)
            ->get();

        $result = $batches->map(function ($batch) {
            $soldQty = StockTransaction::where('grn_item_id', $batch->grn_item_id)->where('type', 'out')->sum('quantity');
            $returnedQty = StockTransaction::where('grn_item_id', $batch->grn_item_id)->where('type', 'in')->sum('quantity');
            $available = $batch->original_quantity - $soldQty + $returnedQty;

            if ($available <= 0) {
                return null;
            }

            return [
                'grn_item_id' => $batch->grn_item_id,
                'grn_number' => $batch->grn_number,
                'grn_date' => $batch->grn_date,
                'selling_price' => (float) $batch->selling_price,
                'cost_price' => (float) $batch->cost_price,
                'available_quantity' => $available,
            ];
        })->filter()->values();

        return response()->json($result);
    }

    public function lookupForReturn(Request $request)
    {
        $request->validate(['invoice_number' => 'required|string']);

        $invoice = Invoice::where('invoice_number', $request->invoice_number)
            ->where('status', 'paid')
            ->with('invoiceItems.product')
            ->first();

        if (! $invoice) {
            return response()->json(['error' => 'Invoice not found or not eligible for return. Only paid invoices can be returned.'], 404);
        }

        $items = $invoice->invoiceItems->map(function ($item) {
            $alreadyReturned = ProductReturnItem::where('original_invoice_item_id', $item->id)
                ->whereHas('productReturn', fn ($q) => $q->where('status', 'completed'))
                ->sum('quantity');

            $returnableQty = $item->quantity - $alreadyReturned;

            if ($returnableQty <= 0) {
                return null;
            }

            return [
                'invoice_item_id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name ?? 'Unknown',
                'product_description' => $item->product?->description,
                'grn_item_id' => $item->grn_item_id,
                'selling_price' => (float) $item->selling_price,
                'cost_price' => (float) $item->cost_price,
                'original_quantity' => $item->quantity,
                'already_returned' => (int) $alreadyReturned,
                'returnable_quantity' => (int) $returnableQty,
            ];
        })->filter()->values();

        return response()->json([
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'invoice_date' => $invoice->invoice_date->format('Y-m-d'),
            'customer_name' => $invoice->customer_name,
            'items' => $items,
        ]);
    }

    /**
     * Return the last paid invoice for the current user (POS recall-last-bill).
     */
    public function getLastInvoice()
    {
        $query = Invoice::where('status', 'paid')->orderByDesc('id');

        if (auth()->user()->isCashier()) {
            $query->where('user_id', auth()->id());
        }

        $invoice = $query->first();

        if (! $invoice) {
            return response()->json(['error' => 'No paid invoice found.'], 404);
        }

        $printerName = Setting::get('printer.name', '');
        $isCashier   = auth()->user()->isCashier();

        // Cashiers use print-preview (HTML), admins can use PDF
        if ($printerName || $isCashier) {
            $printUrl = route('invoices.print.preview', ['invoice' => $invoice->id, 'return_to' => 'pos']);
        } else {
            $printUrl = route('invoices.print', ['invoice' => $invoice->id]);
        }

        return response()->json([
            'id'             => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'invoice_date'   => $invoice->invoice_date?->format('Y-m-d'),
            'customer_name'  => $invoice->customer_name,
            'total_amount'   => (float) $invoice->total_amount,
            'print_url'      => $printUrl,
            'show_url'       => route('invoices.show', $invoice->id),
        ]);
    }

    /**
     * Return recent invoices for the POS "All Bills" modal.
     */
    public function getPosInvoices(Request $request)
    {
        $request->validate([
            'q'    => 'nullable|string|max:100',
            'date' => 'nullable|date',
        ]);

        $query = Invoice::orderByDesc('id')
            ->when($request->filled('q'), function ($q) use ($request) {
                $escaped = addcslashes($request->q, '%_\\');
                $q->where('invoice_number', 'like', '%'.$escaped.'%')
                  ->orWhere('customer_name', 'like', '%'.$escaped.'%');
            })
            ->when($request->filled('date'), fn ($q) => $q->whereDate('invoice_date', $request->date));

        if (auth()->user()->isCashier()) {
            $query->where('user_id', auth()->id());
        }

        $invoices = $query->limit(50)->get();

        $printerName = Setting::get('printer.name', '');
        $isCashier   = auth()->user()->isCashier();

        return response()->json($invoices->map(function ($invoice) use ($printerName, $isCashier) {
            if ($printerName || $isCashier) {
                $printUrl = route('invoices.print.preview', ['invoice' => $invoice->id, 'return_to' => 'pos']);
            } else {
                $printUrl = route('invoices.print', ['invoice' => $invoice->id]);
            }

            return [
                'id'             => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'invoice_date'   => $invoice->invoice_date?->format('Y-m-d'),
                'customer_name'  => $invoice->customer_name,
                'total_amount'   => (float) $invoice->total_amount,
                'status'         => $invoice->status,
                'payment_method' => $invoice->payment_method,
                'print_url'      => $invoice->status === 'paid' ? $printUrl : null,
                'show_url'       => route('invoices.show', $invoice->id),
            ];
        }));
    }

    public function searchInvoicesForReturn(Request $request)
    {
        $request->validate([
            'q' => 'required|string|min:1|max:100',
        ]);

        $raw = $request->get('q');
        $escaped = addcslashes($raw, '%_\\');

        $query = Invoice::query()
            ->where('status', 'paid')
            ->where('invoice_number', 'like', '%'.$escaped.'%')
            ->orderByDesc('id');

        if (auth()->user()->isCashier()) {
            $query->where('user_id', auth()->id());
        }

        $invoices = $query->limit(3)->get(['invoice_number', 'invoice_date', 'customer_name', 'total_amount']);

        return response()->json($invoices->map(fn ($inv) => [
            'invoice_number' => $inv->invoice_number,
            'invoice_date' => $inv->invoice_date?->format('Y-m-d'),
            'customer_name' => $inv->customer_name,
            'total_amount' => (float) $inv->total_amount,
        ]));
    }

    public function store(Request $request)
    {
        $request->validate([
            'invoice_date' => 'required|date',
            'customer_name' => 'nullable|string|max:255',
            'customer_contact' => 'nullable|string|max:50',
            'customer_address' => 'nullable|string',
            'customer_note' => 'nullable|string',
            'discount_type' => 'required|in:none,item,overall,both',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'items' => 'nullable|array',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.grn_item_id' => 'required_with:items|exists:grn_items,id',
            'items.*.selling_price' => 'required_with:items|numeric|min:0',
            'items.*.cost_price' => 'required_with:items|numeric|min:0',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.item_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.item_discount_amount' => 'nullable|numeric|min:0',
            'return_items' => 'nullable|array',
            'return_items.*.invoice_item_id' => 'required|exists:invoice_items,id',
            'return_items.*.original_invoice_id' => 'required|exists:invoices,id',
            'return_items.*.product_id' => 'required|exists:products,id',
            'return_items.*.grn_item_id' => 'required|exists:grn_items,id',
            'return_items.*.quantity' => 'required|integer|min:1',
            'return_items.*.selling_price' => 'required|numeric|min:0',
            'return_items.*.cost_price' => 'required|numeric|min:0',
            'return_items.*.condition' => 'required|in:good,damaged',
            'return_items.*.remark' => 'nullable|string|max:500',
            'refund_method' => 'nullable|in:cash,card,bank_transfer,store_credit',
            'pay_immediately' => 'nullable|boolean',
            'payment_method' => 'nullable|in:cash,card,bank_transfer,split',
            'amount_received' => 'nullable|numeric|min:0',
            'split_payments' => 'nullable|array',
            'from_pos' => 'nullable|boolean',
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        if (empty($request->items) && empty($request->return_items)) {
            throw ValidationException::withMessages([
                'items' => ['At least one item or return item is required.'],
            ]);
        }

        // Validate stock availability for new items
        $this->validateStockAvailability($request->items ?? []);

        // Validate return items (quantities, eligibility)
        if (! empty($request->return_items)) {
            $this->validateReturnItems($request->return_items);
        }

        // Cashiers cannot process refunds — only balanced exchanges or additional purchases
        if (auth()->user()->isCashier() && ! empty($request->return_items)) {
            $returnTotal   = $this->computeReturnAmountFromRequest($request);
            $newItemsTotal = $this->computeInvoiceTotalAmountFromRequest($request);
            if ($returnTotal > $newItemsTotal) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'return_items' => ['Cashiers cannot process refunds. Please ask an admin to handle the refund.'],
                ]);
            }
        }

        $payImmediately = $request->boolean('pay_immediately');
        if ($payImmediately) {
            $newItemsTotal = $this->computeInvoiceTotalAmountFromRequest($request);
            $returnTotal = $this->computeReturnAmountFromRequest($request);
            $netTotal = max(0, $newItemsTotal - $returnTotal);

            // Only require payment details when the customer actually owes money
            if ($netTotal > 0) {
                $request->validate([
                    'payment_method' => 'required|in:cash,card,bank_transfer,split',
                ]);
                if ($request->payment_method === 'cash') {
                    $request->validate([
                        'amount_received' => 'required|numeric|min:0',
                    ]);
                    if (round((float) $request->amount_received, 2) < round($netTotal, 2)) {
                        throw ValidationException::withMessages([
                            'amount_received' => ['Amount received must be at least the invoice total.'],
                        ]);
                    }
                } elseif ($request->payment_method === 'split') {
                    $this->validateSplitPayments($request->split_payments ?? [], $netTotal);
                }
            }
        }

        $invoice = DB::transaction(function () use ($request, $payImmediately) {
            $latestInvoice = Invoice::latest('id')->first();
            $nextNumber = $latestInvoice ? ($latestInvoice->id + 1) : 1;
            $prefix = Setting::get('pos.invoice_number_prefix', 'INV-');
            $invoiceNumber = $prefix.str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            $subtotal = 0;
            $totalItemDiscount = 0;
            $itemsData = [];
            $applyItemDiscounts = in_array($request->discount_type, ['item', 'both'], true);

            foreach ($request->items ?? [] as $item) {
                $itemSubtotal = round($item['selling_price'] * $item['quantity'], 2);
                $itemDiscount = 0;

                if ($applyItemDiscounts && ! empty($item['item_discount_percentage']) && $item['item_discount_percentage'] > 0) {
                    $itemDiscount = round($itemSubtotal * $item['item_discount_percentage'] / 100, 2);
                } elseif ($applyItemDiscounts && ! empty($item['item_discount_amount']) && $item['item_discount_amount'] > 0) {
                    $itemDiscount = min(round($item['item_discount_amount'], 2), $itemSubtotal);
                }

                $itemTotal = $itemSubtotal - $itemDiscount;
                $subtotal += $itemSubtotal;
                $totalItemDiscount += $itemDiscount;

                $itemsData[] = array_merge($item, [
                    'subtotal' => $itemSubtotal,
                    'discount' => $itemDiscount,
                    'total' => $itemTotal,
                    'item_discount_percentage' => $applyItemDiscounts ? ($item['item_discount_percentage'] ?? null) : null,
                    'item_discount_amount' => $applyItemDiscounts ? ($item['item_discount_amount'] ?? null) : null,
                ]);
            }

            $subtotalAfterItemDiscounts = $subtotal - $totalItemDiscount;
            $overallDiscount = 0;

            $discountType = $request->discount_type;
            if (in_array($discountType, ['overall', 'both'])) {
                if (! empty($request->discount_percentage) && $request->discount_percentage > 0) {
                    $overallDiscount = round($subtotalAfterItemDiscounts * $request->discount_percentage / 100, 2);
                } elseif (! empty($request->discount_amount) && $request->discount_amount > 0) {
                    $overallDiscount = min(round($request->discount_amount, 2), $subtotalAfterItemDiscounts);
                }
            }

            $totalDiscount = $totalItemDiscount + $overallDiscount;
            $totalAmount = $subtotal - $totalDiscount;

            $returnAmount = $this->computeReturnAmountFromRequest($request);

            $invoice = Invoice::create([
                'user_id' => auth()->id(),
                'customer_id' => $request->customer_id,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $request->invoice_date,
                'customer_name' => $request->customer_name,
                'customer_contact' => $request->customer_contact,
                'customer_address' => $request->customer_address,
                'customer_note' => $request->customer_note,
                'discount_type' => $discountType,
                'discount_percentage' => $request->discount_percentage,
                'discount_amount' => $request->discount_amount,
                'subtotal' => $subtotal,
                'total_discount' => $totalDiscount,
                'total_amount' => max(0, $totalAmount),
                'return_amount' => $returnAmount,
                'status' => 'draft',
            ]);

            foreach ($itemsData as $item) {
                $invoice->invoiceItems()->create([
                    'product_id' => $item['product_id'],
                    'grn_item_id' => $item['grn_item_id'],
                    'cost_price' => $item['cost_price'],
                    'selling_price' => $item['selling_price'],
                    'quantity' => $item['quantity'],
                    'item_discount_percentage' => $item['item_discount_percentage'] ?? null,
                    'item_discount_amount' => $item['item_discount_amount'] ?? null,
                    'subtotal' => $item['subtotal'],
                    'discount' => $item['discount'],
                    'total' => $item['total'],
                ]);
            }

            if (! empty($request->return_items)) {
                $latestReturn = ProductReturn::latest('id')->lockForUpdate()->first();
                $nextReturnNumber = $latestReturn ? ($latestReturn->id + 1) : 1;
                $returnPrefix = Setting::get('pos.sales_return_prefix', 'RET-');
                $returnNumber = $returnPrefix.str_pad($nextReturnNumber, 4, '0', STR_PAD_LEFT);

                $productReturn = ProductReturn::create([
                    'return_number' => $returnNumber,
                    'user_id' => auth()->id(),
                    'customer_id' => $request->customer_id,
                    'invoice_id' => $invoice->id,
                    'return_date' => $request->invoice_date,
                    'customer_name' => $request->customer_name,
                    'customer_contact' => $request->customer_contact,
                    'return_amount' => $returnAmount,
                    'refund_method' => $request->refund_method,
                    'status' => 'draft',
                ]);

                foreach ($request->return_items as $ri) {
                    $productReturn->returnItems()->create([
                        'original_invoice_id' => $ri['original_invoice_id'],
                        'original_invoice_item_id' => $ri['invoice_item_id'],
                        'product_id' => $ri['product_id'],
                        'grn_item_id' => $ri['grn_item_id'],
                        'quantity' => $ri['quantity'],
                        'selling_price' => $ri['selling_price'],
                        'cost_price' => $ri['cost_price'],
                        'subtotal' => round((float) $ri['selling_price'] * (int) $ri['quantity'], 2),
                        'condition' => $ri['condition'],
                        'remark' => $ri['remark'] ?? null,
                    ]);
                }
            }

            if ($payImmediately) {
                $invoice->load('invoiceItems');
                $this->authorize('pay', $invoice);
                $this->finalizePaidInvoice($invoice, $request->payment_method, $request->split_payments ?? []);
            }

            return $invoice;
        });

        $message = $payImmediately
            ? "Invoice {$invoice->invoice_number} created and paid successfully."
            : "Invoice {$invoice->invoice_number} created successfully.";

        if ($payImmediately && Setting::get('pos.print_invoice_automatically', '0') === '1') {
            session()->flash('auto_print_invoice', $invoice->id);
        }

        if ($request->boolean('from_pos')) {
            return redirect()->route('invoices.pos')->with('success', $message);
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('success', $message);
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $invoice->load([
            'invoiceItems.product.brand',
            'invoiceItems.grnItem.grn',
            'invoicePayments',
            'cancelledByUser',
            'productReturn.returnItems.product',
            'productReturn.returnItems.originalInvoice',
        ]);

        $printerName = Setting::get('printer.name', '');

        return view('invoices.show', compact('invoice', 'printerName'));
    }

    public function pay(Invoice $invoice, Request $request)
    {
        $this->authorize('pay', $invoice);

        if ($invoice->status !== 'draft') {
            return redirect()->route('invoices.show', $invoice)
                ->with('error', 'Only draft invoices can be paid.');
        }

        $request->validate([
            'payment_method' => 'required|in:cash,card,bank_transfer,split',
            'split_payments' => 'nullable|array',
        ]);

        if ($request->payment_method === 'split') {
            $this->validateSplitPayments($request->split_payments ?? [], (float) $invoice->total_amount);
        }

        $invoice->load('invoiceItems');

        // Re-validate stock before payment to prevent overselling
        $items = $invoice->invoiceItems->map(fn ($item) => [
            'product_id' => $item->product_id,
            'grn_item_id' => $item->grn_item_id,
            'quantity' => $item->quantity,
        ])->toArray();

        try {
            $this->validateStockAvailability($items);
        } catch (ValidationException $e) {
            return redirect()->route('invoices.show', $invoice)
                ->with('error', implode(' ', $e->errors()['items'] ?? ['Insufficient stock to complete payment.']));
        }

        DB::transaction(function () use ($invoice, $request) {
            $this->finalizePaidInvoice($invoice, $request->payment_method, $request->split_payments ?? []);
        });

        return redirect()->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} paid successfully.");
    }

    public function cancel(Invoice $invoice, Request $request)
    {
        $this->authorize('cancel', $invoice);

        if ($invoice->status === 'cancelled') {
            return redirect()->route('invoices.show', $invoice)
                ->with('error', 'Invoice is already cancelled.');
        }

        $request->validate([
            'cancellation_reason' => 'required|string|min:5|max:1000',
        ]);

        DB::transaction(function () use ($invoice, $request) {
            if ($invoice->status === 'paid') {
                $invoice->load('invoiceItems');

                foreach ($invoice->invoiceItems as $item) {
                    StockTransaction::create([
                        'product_id' => $item->product_id,
                        'grn_item_id' => $item->grn_item_id,
                        'reference_type' => Invoice::class,
                        'reference_id' => $invoice->id,
                        'type' => 'in',
                        'cost_price' => $item->cost_price,
                        'selling_price' => $item->selling_price,
                        'quantity' => $item->quantity,
                    ]);
                }

                // Reverse stock restored by any completed product return on this invoice
                $productReturn = ProductReturn::where('invoice_id', $invoice->id)
                    ->where('status', 'completed')
                    ->with('returnItems')
                    ->first();

                if ($productReturn) {
                    foreach ($productReturn->returnItems as $returnItem) {
                        if ($returnItem->condition === 'good') {
                            StockTransaction::create([
                                'product_id' => $returnItem->product_id,
                                'grn_item_id' => $returnItem->grn_item_id,
                                'reference_type' => ProductReturn::class,
                                'reference_id' => $productReturn->id,
                                'type' => 'out',
                                'cost_price' => $returnItem->cost_price,
                                'selling_price' => $returnItem->selling_price,
                                'quantity' => $returnItem->quantity,
                            ]);
                        }
                    }
                    $productReturn->update(['status' => 'cancelled']);
                }
            }

            $invoice->update([
                'status' => 'cancelled',
                'cancellation_reason' => $request->cancellation_reason,
                'cancelled_by' => auth()->id(),
                'cancelled_at' => now(),
            ]);
        });

        return redirect()->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} has been cancelled.");
    }

    public function edit(Invoice $invoice)
    {
        abort(404);
    }

    public function update(Request $request, Invoice $invoice)
    {
        abort(404);
    }

    public function destroy(Invoice $invoice)
    {
        abort(404);
    }

    private function computeReturnAmountFromRequest(Request $request): float
    {
        return array_sum(array_map(
            fn ($ri) => round((float) $ri['selling_price'] * (int) $ri['quantity'], 2),
            $request->return_items ?? []
        ));
    }

    private function validateReturnItems(array $returnItems): void
    {
        foreach ($returnItems as $index => $ri) {
            $invoiceItem = InvoiceItem::with('invoice')->find($ri['invoice_item_id']);

            if (! $invoiceItem || $invoiceItem->invoice->status !== 'paid') {
                throw ValidationException::withMessages([
                    'return_items' => ['Return item #'.($index + 1).': the original invoice is not eligible for return.'],
                ]);
            }

            $alreadyReturned = ProductReturnItem::where('original_invoice_item_id', $invoiceItem->id)
                ->whereHas('productReturn', fn ($q) => $q->where('status', 'completed'))
                ->sum('quantity');

            $returnableQty = $invoiceItem->quantity - $alreadyReturned;

            if ((int) $ri['quantity'] > $returnableQty) {
                $productName = $invoiceItem->product?->name ?? 'Item';
                throw ValidationException::withMessages([
                    'return_items' => [
                        "Cannot return {$ri['quantity']} unit(s) of \"{$productName}\". "
                        ."Only {$returnableQty} unit(s) are available for return.",
                    ],
                ]);
            }
        }
    }

    /**
     * Total payable amount from the same rules as store() (for POS pay_immediately validation).
     */
    private function computeInvoiceTotalAmountFromRequest(Request $request): float
    {
        $subtotal = 0;
        $totalItemDiscount = 0;
        $applyItemDiscounts = in_array($request->discount_type, ['item', 'both'], true);

        foreach ($request->items ?? [] as $item) {
            $itemSubtotal = round($item['selling_price'] * $item['quantity'], 2);
            $itemDiscount = 0;

            if ($applyItemDiscounts && ! empty($item['item_discount_percentage']) && $item['item_discount_percentage'] > 0) {
                $itemDiscount = round($itemSubtotal * $item['item_discount_percentage'] / 100, 2);
            } elseif ($applyItemDiscounts && ! empty($item['item_discount_amount']) && $item['item_discount_amount'] > 0) {
                $itemDiscount = min(round($item['item_discount_amount'], 2), $itemSubtotal);
            }

            $subtotal += $itemSubtotal;
            $totalItemDiscount += $itemDiscount;
        }

        $subtotalAfterItemDiscounts = $subtotal - $totalItemDiscount;
        $overallDiscount = 0;
        $discountType = $request->discount_type;

        if (in_array($discountType, ['overall', 'both'])) {
            if (! empty($request->discount_percentage) && $request->discount_percentage > 0) {
                $overallDiscount = round($subtotalAfterItemDiscounts * $request->discount_percentage / 100, 2);
            } elseif (! empty($request->discount_amount) && $request->discount_amount > 0) {
                $overallDiscount = min(round($request->discount_amount, 2), $subtotalAfterItemDiscounts);
            }
        }

        $totalDiscount = $totalItemDiscount + $overallDiscount;

        return max(0, $subtotal - $totalDiscount);
    }

    private function finalizePaidInvoice(Invoice $invoice, ?string $paymentMethod, array $splitPayments = []): void
    {
        $invoice->update([
            'status' => 'paid',
            'payment_method' => $paymentMethod,
            'paid_at' => now(),
        ]);

        if ($paymentMethod === 'split') {
            foreach ($splitPayments as $payment) {
                InvoicePayment::create([
                    'invoice_id' => $invoice->id,
                    'payment_method' => $payment['method'],
                    'amount' => $payment['amount'],
                ]);
            }
        }

        foreach ($invoice->invoiceItems as $item) {
            StockTransaction::create([
                'product_id' => $item->product_id,
                'reference_type' => Invoice::class,
                'reference_id' => $invoice->id,
                'grn_item_id' => $item->grn_item_id,
                'type' => 'out',
                'cost_price' => $item->cost_price,
                'selling_price' => $item->selling_price,
                'quantity' => $item->quantity,
            ]);
        }

        // Finalize any attached product return
        $productReturn = ProductReturn::where('invoice_id', $invoice->id)
            ->where('status', 'draft')
            ->with('returnItems')
            ->first();

        if ($productReturn) {
            foreach ($productReturn->returnItems as $returnItem) {
                if ($returnItem->condition === 'good') {
                    StockTransaction::create([
                        'product_id' => $returnItem->product_id,
                        'grn_item_id' => $returnItem->grn_item_id,
                        'reference_type' => ProductReturn::class,
                        'reference_id' => $productReturn->id,
                        'type' => 'in',
                        'cost_price' => $returnItem->cost_price,
                        'selling_price' => $returnItem->selling_price,
                        'quantity' => $returnItem->quantity,
                    ]);
                }
                // damaged condition: no StockTransaction — written off
            }

            $productReturn->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        }
    }

    private function validateSplitPayments(array $splitPayments, float $totalAmount): void
    {
        if (count($splitPayments) < 2) {
            throw ValidationException::withMessages([
                'split_payments' => ['At least two payment entries are required for split payment.'],
            ]);
        }

        $methods = array_column($splitPayments, 'method');
        if (count($methods) !== count(array_unique($methods))) {
            throw ValidationException::withMessages([
                'split_payments' => ['Each payment method can only be used once in a split payment.'],
            ]);
        }

        $totalPaid = array_sum(array_column($splitPayments, 'amount'));
        if (round($totalPaid, 2) < round($totalAmount, 2)) {
            throw ValidationException::withMessages([
                'split_payments' => ['Total split payments must cover the invoice total of Rs. '.number_format($totalAmount, 2).'.'],
            ]);
        }
    }

    private function validateStockAvailability(array $items): void
    {
        // Group by grn_item_id to sum quantities if same batch appears multiple times
        $grouped = [];
        foreach ($items as $item) {
            $grnItemId = $item['grn_item_id'];
            $grouped[$grnItemId] = ($grouped[$grnItemId] ?? 0) + $item['quantity'];
        }

        foreach ($grouped as $grnItemId => $requestedQty) {
            $grnItem = GrnItem::with(['product', 'grn'])->find($grnItemId);
            if (! $grnItem) {
                throw ValidationException::withMessages([
                    'items' => ["GRN batch #{$grnItemId} not found."],
                ]);
            }

            $soldQty = StockTransaction::where('grn_item_id', $grnItemId)->where('type', 'out')->sum('quantity');
            $returnedQty = StockTransaction::where('grn_item_id', $grnItemId)->where('type', 'in')->sum('quantity');
            $available = $grnItem->quantity - $soldQty + $returnedQty;

            if ($requestedQty > $available) {
                $productName = $grnItem->product->name ?? 'Product';
                $grnNumber = $grnItem->grn->grn_number ?? $grnItemId;
                throw ValidationException::withMessages([
                    'items' => ["Insufficient stock for {$productName} in batch GRN-{$grnNumber}. Available: {$available}, Requested: {$requestedQty}."],
                ]);
            }
        }
    }

    public function printInvoice(Invoice $invoice)
    {
        $invoice->load(['user', 'invoiceItems.product.brand', 'invoicePayments']);

        $settings = [
            'paper_size'         => Setting::get('invoice.paper_size', 'a4'),
            'paper_width'        => (int) Setting::get('invoice.paper_width', '210'),
            'paper_height'       => (int) Setting::get('invoice.paper_height', '297'),
            'show_logo'          => Setting::get('invoice.show_logo', '0') === '1',
            'logo_path'          => Setting::get('invoice.logo_path', ''),
            'header_text'        => Setting::get('invoice.header_text', ''),
            'footer_text'        => Setting::get('invoice.footer_text', ''),
            'show_header'        => Setting::get('invoice.show_header', '1') === '1',
            'show_footer'        => Setting::get('invoice.show_footer', '1') === '1',
            'show_customer_info'       => Setting::get('invoice.show_customer_info', '1') === '1',
            'show_item_code'           => Setting::get('invoice.show_item_code', '0') === '1',
            'show_product_description' => Setting::get('invoice.show_product_description', '0') === '1',
        ];

        // Encode logo as base64 — dompdf cannot fetch HTTP URLs reliably
        $logoBase64 = null;
        if ($settings['show_logo'] && $settings['logo_path']) {
            $fullPath = storage_path('app/public/' . $settings['logo_path']);
            if (file_exists($fullPath)) {
                $mime        = mime_content_type($fullPath);
                $logoBase64  = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullPath));
            }
        }

        // Map paper size to dompdf argument (1mm = 2.8346pt)
        $w = $settings['paper_width'];
        $h = $settings['paper_height'];
        $pageWidthMm = $this->resolveInvoicePageWidthMm($settings['paper_size'], $w);
        $pagePadding = $pageWidthMm <= 80 ? '5mm' : '0.5in';

        $dompdfPaper = match ($settings['paper_size']) {
            'a4'          => 'a4',
            'half_letter' => [0, 0, round(140 * 2.8346, 2), round(216 * 2.8346, 2)],
            '50mm'        => [0, 0, round(50  * 2.8346, 2), round(200 * 2.8346, 2)],
            '80mm'        => [0, 0, round(80  * 2.8346, 2), round(200 * 2.8346, 2)],
            'custom'      => [0, 0, round($w  * 2.8346, 2), round($h  * 2.8346, 2)],
            default       => 'a4',
        };

        $pdf = Pdf::loadView('invoices.print', compact('invoice', 'settings', 'logoBase64', 'pagePadding'))
            ->setPaper($dompdfPaper, 'portrait');

        return $pdf->download('invoice-' . $invoice->invoice_number . '.pdf');
    }

    public function printInvoicePreview(Request $request, Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $returnToPos = $request->query('return_to') === 'pos';

        $invoice->load(['user', 'invoiceItems.product.brand', 'invoicePayments']);

        $settings = [
            'paper_size'         => Setting::get('invoice.paper_size', 'a4'),
            'paper_width'        => (int) Setting::get('invoice.paper_width', '210'),
            'paper_height'       => (int) Setting::get('invoice.paper_height', '297'),
            'show_logo'          => Setting::get('invoice.show_logo', '0') === '1',
            'logo_path'          => Setting::get('invoice.logo_path', ''),
            'header_text'        => Setting::get('invoice.header_text', ''),
            'footer_text'        => Setting::get('invoice.footer_text', ''),
            'show_header'        => Setting::get('invoice.show_header', '1') === '1',
            'show_footer'        => Setting::get('invoice.show_footer', '1') === '1',
            'show_customer_info'       => Setting::get('invoice.show_customer_info', '1') === '1',
            'show_item_code'           => Setting::get('invoice.show_item_code', '0') === '1',
            'show_product_description' => Setting::get('invoice.show_product_description', '0') === '1',
        ];

        $logoBase64 = null;
        if ($settings['show_logo'] && $settings['logo_path']) {
            $fullPath = storage_path('app/public/' . $settings['logo_path']);
            if (file_exists($fullPath)) {
                $mime       = mime_content_type($fullPath);
                $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullPath));
            }
        }

        $w = $settings['paper_width'];
        $h = $settings['paper_height'];
        $pageWidthMm = $this->resolveInvoicePageWidthMm($settings['paper_size'], $w);
        $pagePadding = $pageWidthMm <= 80 ? '5mm' : '0.5in';

        $cssPageSize = match ($settings['paper_size']) {
            'a4'          => 'A4',
            'half_letter' => '140mm 216mm',
            '50mm'        => '50mm 200mm',
            '80mm'        => '80mm 200mm',
            'custom'      => "{$w}mm {$h}mm",
            default       => 'A4',
        };

        return view('invoices.print-preview', compact('invoice', 'settings', 'logoBase64', 'cssPageSize', 'pagePadding', 'returnToPos'));
    }

    private function resolveInvoicePageWidthMm(string $paperSize, int $customWidth): int
    {
        return match ($paperSize) {
            '50mm' => 50,
            '80mm' => 80,
            'half_letter' => 140,
            'custom' => $customWidth,
            default => 210,
        };
    }
}
