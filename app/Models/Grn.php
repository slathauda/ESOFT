<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grn extends Model
{
    protected $fillable = [
        'grn_number',
        'supplier_id',
        'grn_date',
        'discount_type',
        'discount_percentage',
        'discount_amount',
        'subtotal',
        'total_discount',
        'total_amount',
    ];

    protected $casts = [
        'grn_date' => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function grnItems()
    {
        return $this->hasMany(GrnItem::class);
    }
}
