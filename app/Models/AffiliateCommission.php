<?php

namespace App\Models;

use App\Models\Concerns\EarnsMoney;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What an affiliate earns on one referred order. */
class AffiliateCommission extends Model
{
    use EarnsMoney;

    protected $fillable = ['affiliate_id', 'order_id', 'base', 'rate', 'amount', 'status', 'available_at'];

    protected $casts = ['base' => 'float', 'rate' => 'float', 'amount' => 'float', 'available_at' => 'datetime'];

    public static function amountColumn(): string
    {
        return 'amount';
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
