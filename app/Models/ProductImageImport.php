<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImageImport extends Model
{
    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const DONE = 'done';
    public const PARTIAL = 'partial';
    public const FAILED = 'failed';

    protected $fillable = ['product_id', 'primary_url', 'gallery_url', 'status', 'images_added', 'error'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
