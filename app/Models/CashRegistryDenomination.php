<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegistryDenomination extends Model
{
    protected $fillable = [
        'cash_registry_id',
        'denomination',
        'denomination_type',
        'count',
        'amount',
    ];

    protected $casts = [
        'denomination' => 'decimal:2',
        'amount'       => 'decimal:2',
    ];

    public function cashRegistry()
    {
        return $this->belongsTo(CashRegistry::class);
    }
}
