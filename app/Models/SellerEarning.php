<?php

namespace App\Models;

use App\Models\Concerns\EarnsMoney;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What a seller earns on one order line: the line total less the platform's commission. */
class SellerEarning extends Model
{
    use EarnsMoney;

    protected $fillable = ['seller_id', 'order_id', 'order_item_id', 'gross', 'rate', 'commission', 'net', 'status', 'available_at'];

    protected $casts = ['gross' => 'float', 'rate' => 'float', 'commission' => 'float', 'net' => 'float', 'available_at' => 'datetime'];

    public static function amountColumn(): string
    {
        return 'net';
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }
}
