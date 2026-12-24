<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreMessage extends Model
{
    protected $fillable = ['seller_id', 'user_id', 'name', 'email', 'phone', 'message', 'is_read'];

    protected $casts = ['is_read' => 'boolean'];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
