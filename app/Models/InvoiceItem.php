<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'product_id',
        'grn_item_id',
        'cost_price',
        'selling_price',
        'quantity',
        'item_discount_percentage',
        'item_discount_amount',
        'subtotal',
        'discount',
        'total',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'item_discount_percentage' => 'decimal:2',
        'item_discount_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function grnItem()
    {
        return $this->belongsTo(GrnItem::class);
    }
}
