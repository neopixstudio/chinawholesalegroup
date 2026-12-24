<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'options',
        'quantity',
        'unit_price',
        'unit_cost',
        'subtotal',
        'seller_id',
        'fulfilment_status',
        'fulfilment_tracking',
        'fulfilment_note',
        'dispatched_at',
    ];

    /** A seller's progress on their line, in order. Order status itself stays with the store. */
    public const FULFILMENT = ['new' => 'New', 'accepted' => 'Accepted', 'packed' => 'Packed', 'dispatched' => 'Dispatched'];

    protected $casts = ['options' => 'array', 'dispatched_at' => 'datetime'];

    /** The seller a line is credited to is fixed when the line is made. */
    protected static function booted(): void
    {
        static::creating(function (OrderItem $item) {
            if ($item->seller_id === null && $item->product_id) {
                $item->seller_id = static::sellerFor(Product::withTrashed()->find($item->product_id));
            }
        });
    }

    /**
     * The product's owner; failing that, its one assigned seller. A product shared
     * by several sellers is the store's own and credits nobody.
     */
    public static function sellerFor(?Product $product): ?int
    {
        if (! $product) {
            return null;
        }
        if ($product->seller_id) {
            return $product->seller_id;
        }

        $assigned = $product->sellers()->pluck('sellers.id');

        return $assigned->count() === 1 ? $assigned->first() : null;
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function earning(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SellerEarning::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
