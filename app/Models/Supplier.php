<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'name',
        'contact_number',
        'description',
    ];

    public function grns()
    {
        return $this->hasMany(Grn::class);
    }

    public function supplierPayables()
    {
        return $this->hasMany(SupplierPayable::class);
    }

    public function supplierPayments()
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
