<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliatePayout extends Model
{
    public const STATUSES = ['pending' => 'Pending', 'processing' => 'Processing', 'completed' => 'Completed', 'rejected' => 'Rejected'];

    protected $fillable = ['affiliate_id', 'amount', 'fee', 'payment_channel', 'bank_info', 'transaction_id', 'status', 'notes'];

    protected $casts = ['amount' => 'float', 'fee' => 'float'];

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }
}
