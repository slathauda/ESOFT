<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Models\StockTransaction;

class StockController extends Controller
{
    public function index()
    {
        $stockPickingType = Setting::get('pos.stock_picking_type', 'fifo');
        $isLifo = $stockPickingType === 'lifo';

        $paginator = Product::with(['brand', 'category', 'grnItems.grn'])
            ->orderBy('name')
            ->paginate(10);

        // Collect all grn_item ids for this page only to scope the outs query
        $grnItemIds = $paginator->flatMap(fn ($p) => $p->grnItems->pluck('id'));

        $outs = StockTransaction::query()
            ->where('type', 'out')
            ->whereNotNull('grn_item_id')
            ->whereIn('grn_item_id', $grnItemIds)
            ->selectRaw('grn_item_id, SUM(quantity) as out_qty')
            ->groupBy('grn_item_id')
            ->pluck('out_qty', 'grn_item_id');

        $ins = StockTransaction::query()
            ->where('type', 'in')
            ->whereNotNull('grn_item_id')
            ->whereIn('grn_item_id', $grnItemIds)
            ->selectRaw('grn_item_id, SUM(quantity) as in_qty')
            ->groupBy('grn_item_id')
            ->pluck('in_qty', 'grn_item_id');

        $stockRows = $paginator->getCollection()->map(function ($product) use ($outs, $ins, $isLifo) {
            // Batch order matches POS setting: FIFO = oldest first, LIFO = newest first
            $sortedItems = $product->grnItems
                ->filter(fn ($item) => $item->grn !== null)
                ->sortBy([
                    fn ($a, $b) => $isLifo
                        ? $b->grn->grn_date <=> $a->grn->grn_date
                        : $a->grn->grn_date <=> $b->grn->grn_date,
                    fn ($a, $b) => $isLifo
                        ? $b->id <=> $a->id
                        : $a->id <=> $b->id,
                ]);

            $batches = [];
            $totalAvailable = 0;
            $pickingSellingPrice = null;
            $pickingCostPrice = null;

            foreach ($sortedItems as $item) {
                $outQty    = $outs->get($item->id, 0);
                $inQty     = $ins->get($item->id, 0);
                $available = max(0, $item->quantity - $outQty + $inQty);

                if ($available <= 0) {
                    continue;
                }

                $hasDiscount = ($item->item_discount_percentage > 0 || $item->item_discount_amount > 0 || $item->discount > 0);

                if ($hasDiscount && $item->quantity > 0) {
                    $itemTotal = $item->total ?? ($item->cost_price * $item->quantity);
                    $effectiveCostPrice = ((float) $itemTotal / $item->quantity);
                } else {
                    $effectiveCostPrice = (float) $item->cost_price;
                }

                if ($pickingSellingPrice === null) {
                    $pickingSellingPrice = (float) $item->selling_price;
                    $pickingCostPrice    = $effectiveCostPrice;
                }

                $totalAvailable += $available;

                $batches[] = [
                    'grn_number'    => $item->grn->grn_number,
                    'grn_date'      => $item->grn->grn_date,
                    'available'     => $available,
                    'cost_price'    => $effectiveCostPrice,
                    'selling_price' => (float) $item->selling_price,
                ];
            }

            return [
                'product'               => $product,
                'total_available'       => $totalAvailable,
                'picking_selling_price' => $pickingSellingPrice,
                'picking_cost_price'    => $pickingCostPrice,
                'batches'               => $batches,
            ];
        });

        return view('stock.index', compact('stockRows', 'paginator', 'stockPickingType'));
    }
}
