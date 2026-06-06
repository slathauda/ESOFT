<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    protected $fillable = [
        'product_id',
        'reference_type',
        'reference_id',
        'grn_item_id',
        'type',
        'cost_price',
        'selling_price',
        'quantity',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function grnItem()
    {
        return $this->belongsTo(GrnItem::class);
    }
}
