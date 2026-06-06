<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends Model
{
    protected $fillable = [
        'supplier_id',
        'amount',
        'payment_method',
        'payment_date',
        'bank_id',
        'cheque_number',
        'cheque_issued_date',
        'cheque_date',
        'note',
    ];

    protected $casts = [
        'amount'             => 'decimal:2',
        'payment_date'       => 'date',
        'cheque_issued_date' => 'date',
        'cheque_date'        => 'date',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }
}
