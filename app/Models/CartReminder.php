<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One message asking a customer to finish the order waiting in their cart. */
class CartReminder extends Model
{
    public const CHANNELS = ['sms' => 'SMS', 'email' => 'Email', 'whatsapp' => 'WhatsApp'];

    /** "opened": staff opened the WhatsApp chat; whether they pressed send is not known. "test": written to the log only. */
    public const STATUSES = ['queued' => 'sending', 'sent' => 'sent', 'opened' => 'chat opened', 'test' => 'test only, not sent', 'failed' => 'failed', 'skipped' => 'not sent'];

    protected $fillable = ['user_id', 'admin_id', 'channel', 'status', 'message', 'error'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Those that reached the customer, or are about to. */
    public function scopeDelivered(Builder $query): void
    {
        $query->whereIn('status', ['queued', 'sent', 'opened']);
    }

    public function summary(): string
    {
        return self::CHANNELS[$this->channel] . ' ' . self::STATUSES[$this->status] . ', ' . $this->created_at->format('Y-m-d H:i')
            . ($this->error ? " ({$this->error})" : '');
    }
}
