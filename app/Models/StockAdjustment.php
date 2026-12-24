<?php

namespace App\Models;

use App\Admin\Resources\StockAdjustmentResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class StockAdjustment extends Model
{
    /** Reasons that can only move stock one way: -1 removes, 1 adds. Others go either way. */
    public const DIRECTIONS = ['damaged' => -1, 'lost' => -1, 'expired' => -1, 'found' => 1];

    /** Reasons that are a loss in the books. */
    public const LOSSES = ['damaged', 'lost', 'expired'];

    protected $fillable = ['number', 'warehouse_id', 'reason', 'date', 'items', 'value', 'notes'];

    protected $casts = ['items' => 'array', 'date' => 'date'];

    public function entryDescription(): string
    {
        return "Stock adjustment {$this->number}: " . (StockAdjustmentResource::REASONS[$this->reason] ?? $this->reason);
    }

    public function entries(): MorphMany
    {
        return $this->morphMany(JournalEntry::class, 'reference');
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
