<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GrnItem extends Model
{
    protected $fillable = [
        'grn_id',
        'product_id',
        'cost_price',
        'selling_price',
        'quantity',
        'item_discount_percentage',
        'item_discount_amount',
        'subtotal',
        'discount',
        'total',
    ];

    public function grn()
    {
        return $this->belongsTo(Grn::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function stockTransactions()
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function getAvailableStock(): int
    {
        $used = StockTransaction::where('grn_item_id', $this->id)
            ->where('type', 'out')
            ->sum('quantity');
        return max(0, $this->quantity - $used);
    }
}
