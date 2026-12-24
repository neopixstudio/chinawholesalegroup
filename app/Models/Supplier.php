<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = ['name', 'contact_person', 'email', 'phone', 'country', 'address', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /** Received purchases not yet paid for. */
    public function balance(): float
    {
        return (float) $this->purchaseOrders()->where('status', 'received')->sum('total_base') - (float) $this->payments()->get()->sum(fn ($p) => $p->payableRelief());
    }
}
