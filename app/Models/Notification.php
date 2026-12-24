<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\FirebasePush;
use Illuminate\Support\Str;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'seller_id',
        'seller_inquiry_id',
        'title',
        'message',
        'icon',
        'color',
        'bg',
        'is_read',
        'read_by_user_ids',
    ];

    protected $casts = [
        'is_read'          => 'boolean',
        'read_by_user_ids' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Notification $notification) {
            $notification->uuid ??= (string) Str::uuid();
        });

        // Customer notifications also go out as browser push, after the response is sent.
        static::created(function (Notification $notification) {
            if ($notification->seller_id || ! FirebasePush::configured()) {
                return;
            }

            defer(function () use ($notification) {
                try {
                    $devices = PushSubscription::when($notification->user_id, fn ($q) => $q->where('user_id', $notification->user_id))->get();
                    FirebasePush::send($devices, $notification->title, (string) $notification->message, route('notifications'));
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function sellerInquiry(): BelongsTo
    {
        return $this->belongsTo(SellerInquiry::class);
    }
}
