<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierPayable extends Model
{
    protected $fillable = ['supplier_id', 'grn_id', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function grn()
    {
        return $this->belongsTo(Grn::class);
    }
}
