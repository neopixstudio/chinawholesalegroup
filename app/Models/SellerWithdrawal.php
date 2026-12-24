<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerWithdrawal extends Model
{
    protected $fillable = ['seller_id', 'amount', 'fee', 'payment_channel', 'bank_info', 'transaction_id', 'status', 'notes'];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
