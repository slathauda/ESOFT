<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Grn;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\SupplierPayable;
use Illuminate\Support\Facades\DB;

class GrnController extends Controller
{
    public function index()
    {
        $grns = Grn::with('supplier')->orderBy('id', 'desc')->paginate(15)->withQueryString();
        return view('grns.index', compact('grns'));
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();
        $products = Product::with(['brand', 'category'])->orderBy('name')->get();
        return view('grns.create', compact('suppliers', 'products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'grn_date' => 'required|date',
            'discount_type' => 'required|in:none,item,overall,both',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.cost_price' => 'required|numeric|min:0',
            'items.*.selling_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.item_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.item_discount_amount' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            // Generate GRN Number
            $latestGrn = Grn::latest('id')->first();
            $nextNumber = $latestGrn ? ($latestGrn->id + 1) : 1;
            $grnPrefix = Setting::get('pos.grn_prefix', 'GRN-');
            $grnNumber = $grnPrefix.str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            $subtotal = 0;
            $totalItemDiscount = 0;
            $itemsData = [];
            $applyItemDiscounts = in_array($request->discount_type, ['item', 'both'], true);

            foreach ($request->items as $item) {
                $itemSubtotal = round($item['cost_price'] * $item['quantity'], 2);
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
            $totalAmount = max(0, $subtotal - $totalDiscount);

            // Create GRN
            $grn = Grn::create([
                'grn_number' => $grnNumber,
                'supplier_id' => $request->supplier_id,
                'grn_date' => $request->grn_date,
                'discount_type' => $discountType,
                'discount_percentage' => $request->discount_percentage,
                'discount_amount' => $request->discount_amount,
                'subtotal' => $subtotal,
                'total_discount' => $totalDiscount,
                'total_amount' => $totalAmount,
            ]);

            // Add Items and Stock Transactions
            foreach ($itemsData as $item) {
                // 1. Add GRN Item
                $grnItem = $grn->grnItems()->create([
                    'product_id' => $item['product_id'],
                    'cost_price' => $item['cost_price'],
                    'selling_price' => $item['selling_price'],
                    'quantity' => $item['quantity'],
                    'item_discount_percentage' => $item['item_discount_percentage'],
                    'item_discount_amount' => $item['item_discount_amount'],
                    'subtotal' => $item['subtotal'],
                    'discount' => $item['discount'],
                    'total' => $item['total'],
                ]);

                // 2. Add Stock Transaction (IN)
                $grn->supplier()->first(); // relation loading check
                
                // Effective cost price per unit for stock valuation after item-specific discount
                $netUnitCost = $item['quantity'] > 0 ? ($item['total'] / $item['quantity']) : $item['cost_price'];
                
                $grnItem->product->stockTransactions()->create([
                    'reference_type' => get_class($grn),
                    'reference_id' => $grn->id,
                    'type' => 'in',
                    'cost_price' => $netUnitCost,
                    'selling_price' => $item['selling_price'],
                    'quantity' => $item['quantity'],
                ]);
            }

            // 3. Record payable to supplier for this GRN
            SupplierPayable::create([
                'supplier_id' => $grn->supplier_id,
                'grn_id'      => $grn->id,
                'amount'      => $totalAmount,
            ]);
        });

        return redirect()->route('grns.index')
            ->with('success', 'GRN created successfully. Stock updated.');
    }

    public function show(Grn $grn)
    {
        $grn->load(['supplier', 'grnItems.product.brand']);
        return view('grns.show', compact('grn'));
    }

    // Edit, Update, Destroy omitted per typical GRN immutability rules in Phase 1
    public function edit(Grn $grn) { abort(404); }
    public function update(Request $request, Grn $grn) { abort(404); }
    public function destroy(Grn $grn) { abort(404); }
}
