<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    public const TYPES = ['contact' => 'Contact form', 'support' => 'Support ticket', 'complaint' => 'Complaint'];

    protected $fillable = [
        'user_id',
        'order_id',
        'type',
        'name',
        'email',
        'subject',
        'message',
        'is_read',
        'status',
        'reply',
        'replied_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'replied_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
