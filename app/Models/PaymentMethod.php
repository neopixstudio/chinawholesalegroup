<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $fillable = ['name', 'code', 'description', 'instructions', 'account_number', 'fee_percent', 'account_id', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
