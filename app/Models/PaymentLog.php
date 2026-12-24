<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Audit trail: entries are only ever added. Database triggers enforce the same for raw queries. */
class PaymentLog extends Model
{
    /** Follows the name in details.by when a customer, not staff, did it. */
    public const CUSTOMER_SUFFIX = ' (customer)';

    protected $fillable = ['payment_id', 'payment_channel', 'action', 'details', 'ip_address'];

    protected $casts = ['details' => 'array'];

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('Payment logs cannot be changed or deleted.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
