<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One calculation a shopper ran on the shipping calculator. */
class ShippingQuote extends Model
{
    protected $fillable = [
        'user_id', 'order_type', 'source_country_id', 'destination_country_id', 'postal_code',
        'shipping_category_id', 'shipping_content_type_id', 'weight', 'length', 'width', 'height',
        'results_count', 'lowest_total', 'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourceCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'source_country_id');
    }

    public function destinationCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'destination_country_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ShippingCategory::class, 'shipping_category_id');
    }

    public function contentType(): BelongsTo
    {
        return $this->belongsTo(ShippingContentType::class, 'shipping_content_type_id');
    }
}
