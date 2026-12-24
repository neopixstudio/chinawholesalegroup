<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WholesaleApplication extends Model
{
    protected $fillable = ['user_id', 'customer_group_id', 'business_name', 'contact_name', 'email', 'phone', 'business_type', 'tax_id', 'address', 'message', 'status'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customerGroup(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class);
    }
}
