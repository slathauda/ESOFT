<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'customer_type_id',
        'address',
        'default_overall_discount',
        'default_item_discount',
    ];

    protected $casts = [
        'default_overall_discount' => 'decimal:2',
        'default_item_discount'    => 'decimal:2',
    ];

    public function customerType(): BelongsTo
    {
        return $this->belongsTo(CustomerType::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class);
    }

    public function emails(): HasMany
    {
        return $this->hasMany(CustomerEmail::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function primaryContactNumber(): ?string
    {
        $primary = $this->contacts->firstWhere('is_primary', true);
        return ($primary ?? $this->contacts->first())?->contact_number;
    }

    public function primaryEmail(): ?string
    {
        $primary = $this->emails->firstWhere('is_primary', true);
        return ($primary ?? $this->emails->first())?->email;
    }
}
