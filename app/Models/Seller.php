<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Seller extends Authenticatable
{
    use HasSeo;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'store_name',
        'slug',
        'store_logo',
        'rating_product',
        'rating_level',
        'rating_service',
        'rating_delivery',
        'description',
        'store_status',
        'verified_at',
        'phone',
        'commission_rate',
        'payout_method',
        'payout_details',
        'is_active',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'commission_rate' => 'float',
        'is_active' => 'boolean',
        // Hashes a plain password on save; already-hashed values are kept as they are.
        'password' => 'hashed',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // The slug is kept when the store is renamed so shared store links keep working.
    protected static function booted(): void
    {
        static::saving(function (Seller $seller) {
            if (empty($seller->slug)) {
                $seller->slug = static::generateUniqueSlug($seller->store_name ?: $seller->name, $seller->id);
            }
        });
    }

    public static function generateUniqueSlug(?string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug((string) $name) ?: 'store';
        $original = $slug;
        $count = 1;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $original . '-' . $count++;
        }

        return $slug;
    }

    private ?array $customerRatingCache = null;

    /**
     * Public store rating: the average of approved customer reviews on this
     * store's products. ['average' => float|null, 'count' => int]
     * (rating_product / rating_level / rating_service / rating_delivery are internal admin scores and are never shown.)
     */
    public function customerRating(): array
    {
        if ($this->customerRatingCache !== null) {
            return $this->customerRatingCache;
        }

        $row = Review::query()
            ->where('status', 'approved')
            ->where('source', Review::SOURCE_CUSTOMER)
            ->whereIn('product_id', $this->products()->select('products.id'))
            ->selectRaw('AVG(rating) as average, COUNT(*) as total')
            ->first();

        return $this->customerRatingCache = [
            'average' => $row && $row->total > 0 ? round((float) $row->average, 1) : null,
            'count'   => (int) ($row->total ?? 0),
        ];
    }

    public function products(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_seller');
    }

    /** Products this seller listed or owns, as opposed to ones they are only assigned to. */
    public function ownProducts(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(SellerEarning::class);
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /** This seller's own commission rate, or the store-wide default. */
    public function rate(): float
    {
        return $this->commission_rate ?? \App\Support\MarketplaceSettings::sellerRate();
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(SellerWithdrawal::class);
    }

    public function storeMessages(): HasMany
    {
        return $this->hasMany(StoreMessage::class);
    }

    public function seoUrl(): string
    {
        return route('store.show', $this);
    }
}
