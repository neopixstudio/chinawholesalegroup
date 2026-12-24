<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransfer extends Model
{
    protected $fillable = ['number', 'from_warehouse_id', 'to_warehouse_id', 'status', 'items', 'dispatched_at', 'received_at', 'notes'];

    protected $casts = ['items' => 'array', 'dispatched_at' => 'datetime', 'received_at' => 'datetime'];

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }
}
