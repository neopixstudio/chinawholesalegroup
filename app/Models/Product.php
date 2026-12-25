<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Support\UnusedImages;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasSeo, SoftDeletes;

    /** How long a deleted product can be restored from Trash. */
    public const TRASH_DAYS = 30;

    public const STATUSES = ['active' => 'Active', 'inactive' => 'Inactive', 'draft' => 'Draft'];

    /** Long description is rich text printed as HTML on the product page, so it is always sanitized. */
    public function setDescriptionAttribute(?string $value): void
    {
        $clean = \App\Support\HtmlSanitizer::clean($value);
        $this->attributes['description'] = $clean === '' ? null : $clean;
    }

    public function setShortDescriptionAttribute(?string $value): void
    {
        $value = trim((string) $value);
        $this->attributes['short_description'] = $value === '' ? null : $value;
    }

    protected $fillable = [
        'category_id',
        'sub_category_id',
        'seller_id',
        'brand_id',
        'hs_code_id',
        'spec_table_id',
        'title',
        'slug',
        'short_description',
        'description',
        'base_price',
        'original_price',
        'cost_price',
        'weight',
        'stock',
        'sold',
        'rating',
        'is_active',
        'is_draft',
        'is_retail',
        'is_wholesale',
        'wholesale_min_qty',
        'retail_url',
        'wholesale_url',
        'local_delivery_time',
        'air_delivery_time',
        'sea_delivery_time',
        'source',
        'external_id',
        'synced_at',
        'attributes',
        'spec_values',
        'review_status',
        'review_note',
    ];

    protected $casts = [
        'attributes' => 'array',
        'spec_values' => 'array',
        'is_active' => 'boolean',
        'is_draft' => 'boolean',
        'is_retail' => 'boolean',
        'is_wholesale' => 'boolean',
        'wholesale_min_qty' => 'integer',
        'synced_at' => 'datetime',
    ];

    /**
     * A new draft with the same details, photos, variants and price tiers. What belongs to
     * this product alone stays behind: stock, sales, reviews, SKUs, SEO texts and the 1688
     * link (a re-sync must keep updating the original, not the copy).
     */
    public function duplicate(): self
    {
        return DB::transaction(function () {
            $copy = $this->replicate(['slug', 'stock', 'sold', 'rating', 'source', 'external_id', 'synced_at'])->setRelations([]);
            $copy->fill([
                'title' => Str::limit($this->title, 240, '').' (Copy)',
                'stock' => 0,
                'is_active' => false,
                'is_draft' => true,
            ])->save();

            foreach ($this->images as $image) {
                $copy->images()->save($image->replicate(['embedding', 'embedding_model']));
            }
            foreach ($this->variants as $variant) {
                $copy->variants()->save($variant->replicate(['sku'])->fill(['stock' => 0]));
            }
            foreach ($this->wholesalePrices as $tier) {
                $copy->wholesalePrices()->save($tier->replicate());
            }
            foreach (['tags', 'labels', 'collections', 'options', 'sellers'] as $relation) {
                $copy->{$relation}()->sync($this->{$relation}->modelKeys());
            }

            return $copy;
        });
    }

    public function scopeWhereStatus($query, string $status)
    {
        return match ($status) {
            'active' => $query->where('is_active', true),
            'draft' => $query->where('is_active', false)->where('is_draft', true),
            default => $query->where('is_active', false)->where('is_draft', false),
        };
    }

    /** Products shown on the wholesale site. */
    public function scopeWholesale($query)
    {
        return $query->where('is_wholesale', true);
    }

    /** Smallest order quantity: the product's own minimum, or the shop-wide one. */
    public function minOrderQuantity(): int
    {
        $global = (int) \App\Support\StoreSettings::get('wholesale_min_order_quantity') ?: 1;

        return max(1, (int) ($this->wholesale_min_qty ?: $global));
    }

    protected $appends = ['primary_image_url'];

    /** Image files to clean up after a permanent delete, noted before the rows are gone. */
    private array $pathsToDelete = [];

    public function getPrimaryImageUrlAttribute(): ?string
    {
        if ($this->relationLoaded('images') && $this->images->isNotEmpty()) {
            return $this->images->sortByDesc('is_primary')->first()->image_url;
        }
        return null;
    }

    /** Alt text for the main photo, wherever the product is listed. */
    public function getPrimaryImageAltAttribute(): string
    {
        $image = $this->relationLoaded('images') ? $this->images->sortByDesc('is_primary')->first() : null;

        return $image?->alt_text ?: $this->title;
    }

    /** Alt text for a photo in the gallery, counting from 1: the one entered, or made from the product name. */
    public function imageAlt(?ProductImage $image, int $position): string
    {
        return $image?->alt_text ?: $this->title.($position > 1 ? " - image {$position}" : '');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = static::generateUniqueSlug($model->title);
            }
        });

        // A draft is never live: switching a product on publishes it, marking it a draft takes it off.
        static::saving(function ($model) {
            if ($model->is_active && $model->isDirty('is_active') && ! $model->isDirty('is_draft')) {
                $model->is_draft = false;
            }
            if ($model->is_draft) {
                $model->is_active = false;
            }
        });

        // Trash keeps the photos so the product can be restored; they go when it is deleted for good.
        static::forceDeleting(function ($model) {
            $model->pathsToDelete = $model->imagePaths();
        });
        static::forceDeleted(function ($model) {
            DB::afterCommit(fn () => UnusedImages::delete($model->pathsToDelete));
        });

        static::updating(function ($model) {
            if ($model->isDirty('title') && !$model->isDirty('slug')) {
                $model->slug = static::generateUniqueSlug($model->title, $model->id);
            }
        });
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $slug = Str::slug($title);
        $original = $slug;
        $count = 1;

        // Trashed products keep their slug so they can be restored.
        while (static::withTrashed()->where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $original . '-' . $count++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function sellers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Seller::class, 'product_seller');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ProductTag::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(ProductCollection::class);
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(ProductLabel::class);
    }

    public function hsCode(): BelongsTo
    {
        return $this->belongsTo(HsCode::class);
    }

    public function specTable(): BelongsTo
    {
        return $this->belongsTo(SpecTable::class);
    }

    public function options(): BelongsToMany
    {
        return $this->belongsToMany(ProductOption::class);
    }

    /**
     * The filled-in specification sheet: groups of the product's table with
     * the values entered for each attribute (or the attribute's default).
     *
     * @return array<int, array{name: string, rows: array<int, array{label: string, value: string}>}>
     */
    public function specSheet(): array
    {
        if (! $this->specTable) {
            return [];
        }

        $values = $this->spec_values ?? [];

        return $this->specTable->specGroups()->with('specAttributes')->get()
            ->map(fn ($group) => [
                'name' => $group->name,
                'rows' => $group->specAttributes->map(function ($attribute) use ($values) {
                    $value = $values[$attribute->id] ?? $attribute->default_value;

                    return ['label' => $attribute->name, 'value' => is_array($value) ? implode(', ', $value) : (string) $value];
                })->filter(fn ($row) => $row['value'] !== '')->values()->all(),
            ])
            ->filter(fn ($group) => $group['rows'])
            ->values()->all();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Trashed products that may be deleted for good. Ones that were ever ordered
     * stay in Trash: order history still shows them.
     */
    public function scopePurgeable($query)
    {
        return $query->onlyTrashed()->whereDoesntHave('orderItems');
    }

    /** Permanently removes products that have been in Trash long enough. */
    public static function purgeTrash(): int
    {
        $purged = 0;
        static::purgeable()->where('deleted_at', '<=', now()->subDays(self::TRASH_DAYS))
            ->eachById(function (Product $product) use (&$purged) {
                $product->forceDelete();
                $purged++;
            });

        return $purged;
    }

    /** Stored image files of this product: gallery, variants, and library images in the description. */
    private function imagePaths(): array
    {
        $paths = [
            ...$this->images()->pluck('image_path'),
            ...$this->variants()->whereNotNull('image_path')->pluck('image_path'),
        ];

        // Sellers type their own HTML and have no library access, so image links in it prove nothing.
        if (! $this->seller_id && preg_match_all('~/storage/([^"\'?#\s<>]+)~', (string) $this->description, $matches)) {
            $paths = [...$paths, ...Media::whereIn('path', array_map('rawurldecode', $matches[1]))->pluck('path')];
        }

        return $paths;
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wholesalePrices(): HasMany
    {
        return $this->hasMany(WholesalePrice::class);
    }

    /** Recount units sold from real orders, leaving out cancelled and returned (RTO) ones. */
    public static function refreshSoldFor(array $productIds): void
    {
        foreach (array_unique(array_filter($productIds)) as $id) {
            $units = (int) \Illuminate\Support\Facades\DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('order_items.product_id', $id)
                ->whereNotIn('orders.status', Order::VOID)
                ->sum('order_items.quantity');

            static::withTrashed()->whereKey($id)->update(['sold' => $units]);
        }
    }

    public function refreshRating(): void
    {
        // Only real customer reviews count; staff-added ones are display-only.
        $average = $this->reviews()->where('status', 'approved')->fromCustomers()->avg('rating');

        $this->updateQuietly(['rating' => round((float) $average, 2)]);
    }

    /** Most recent background image download from the bulk importer. */
    public function latestImageImport(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ProductImageImport::class)->latestOfMany();
    }

    public function seoUrl(): string
    {
        return route('product.show', $this);
    }
}
