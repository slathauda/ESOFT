<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductReturn extends Model
{
    protected $fillable = [
        'return_number',
        'user_id',
        'customer_id',
        'invoice_id',
        'return_date',
        'customer_name',
        'customer_contact',
        'return_amount',
        'refund_method',
        'notes',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'return_amount' => 'decimal:2',
        'return_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(ProductReturnItem::class);
    }
}
