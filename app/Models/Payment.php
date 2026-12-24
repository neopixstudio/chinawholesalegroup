<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = ['order_id', 'user_id', 'transaction_id', 'payment_channel', 'amount', 'currency', 'type', 'status', 'description', 'paid_at'];

    protected $casts = ['paid_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (Payment $payment) {
            $payment->paid_at ??= now();
        });

        static::created(fn (Payment $payment) => $payment->log('created'));

        static::updated(function (Payment $payment) {
            $changes = collect($payment->getChanges())->except('updated_at')
                // Saving "500" over "500.00" is not a change.
                ->reject(fn ($value, $key) => $key === 'amount' && (float) $value === (float) $payment->getOriginal('amount'));
            if ($changes->isNotEmpty()) {
                $payment->log('updated', [
                    'from' => collect($payment->getOriginal())->only($changes->keys())->all(),
                    'to' => $changes->all(),
                ]);
            }
        });

        static::deleted(fn (Payment $payment) => $payment->log('deleted',
            $payment->only(['order_id', 'transaction_id', 'amount', 'currency', 'type', 'status'])));
    }

    /** Stored trimmed, and as null when blank, so the unique index compares like with like. */
    public function setTransactionIdAttribute(?string $value): void
    {
        $value = trim((string) $value);
        $this->attributes['transaction_id'] = $value === '' ? null : $value;
    }

    /** When the money moved, in the shop's timezone. */
    public function paidAtLocal(): ?CarbonInterface
    {
        return $this->paid_at?->setTimezone(config('app.shop_timezone'));
    }

    /** Every entry names who did it, when anyone did (a command has no name). */
    public function log(string $action, array $details = []): PaymentLog
    {
        return $this->logs()->create([
            'payment_channel' => $this->payment_channel,
            'action' => $action,
            'details' => array_filter(['by' => self::actor()])
                + ($details ?: $this->only(['transaction_id', 'amount', 'currency', 'type', 'status'])),
            'ip_address' => request()->ip(),
        ]);
    }

    /** Staff only count inside the admin panel: one browser can be signed in to both sides. */
    private static function actor(): ?string
    {
        if (request()->is('admin/*')) {
            return auth('admin')->user()?->name;
        }

        $customer = auth('web')->user()?->name;

        return $customer ? $customer . PaymentLog::CUSTOMER_SUFFIX : null;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PaymentLog::class);
    }
}
