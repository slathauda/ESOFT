<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class CashRegistry extends Model
{
    protected $fillable = [
        'user_id',
        'registry_date',
        'opening_balance',
        'closing_balance',
        'status',
        'note',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'registry_date'   => 'date',
        'opened_at'       => 'datetime',
        'closed_at'       => 'datetime',
        'opening_balance' => 'decimal:2',
        'closing_balance' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function denominations()
    {
        return $this->hasMany(CashRegistryDenomination::class);
    }

    public function scopeForToday(Builder $query): void
    {
        $query->whereDate('registry_date', today());
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function cashSalesTotal(): float
    {
        $direct = Invoice::where('user_id', $this->user_id)
            ->where('status', 'paid')
            ->where('payment_method', 'cash')
            ->whereDate('invoice_date', $this->registry_date)
            ->sum('total_amount');

        $split = \App\Models\InvoicePayment::whereHas('invoice', fn ($q) =>
            $q->where('user_id', $this->user_id)
              ->where('status', 'paid')
              ->whereDate('invoice_date', $this->registry_date)
        )->where('payment_method', 'cash')->sum('amount');

        $cashRefunds = \App\Models\ProductReturn::where('user_id', $this->user_id)
            ->where('refund_method', 'cash')
            ->where('status', 'completed')
            ->whereDate('return_date', $this->registry_date)
            ->sum('return_amount');

        return (float) ($direct + $split - $cashRefunds);
    }

    public function expectedClosingBalance(): float
    {
        return (float) $this->opening_balance + $this->cashSalesTotal();
    }

    public function discrepancy(): float
    {
        return (float) $this->closing_balance - $this->expectedClosingBalance();
    }
}
