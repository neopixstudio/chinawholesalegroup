<?php

namespace App\Models;

use App\Jobs\EmbedProductImages;
use App\Support\ImageEmbedding;
use App\Support\ImageHash;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImage extends Model
{
    protected $fillable = [
        'product_id',
        'image_path',
        'alt_text',
        'is_primary',
        'image_hash',
        'average_color',
    ];

    protected $casts = ['is_primary' => 'boolean'];

    protected $appends = ['image_url'];

    /** Packed binary vector: never sent to the browser (it would also break JSON encoding). */
    protected $hidden = ['embedding'];

    protected static function booted(): void
    {
        static::creating(function (ProductImage $image) {
            if (! $image->image_hash) {
                $image->fillFingerprint();
            }
        });

        // Index new photos for AI similar-product search once the product is saved.
        static::created(function (ProductImage $image) {
            if (ImageEmbedding::enabled()) {
                EmbedProductImages::dispatch([$image->id])->afterCommit();
            }
        });
    }

    /** Blank is stored as null: the storefront then makes the text from the product name. */
    public function setAltTextAttribute(?string $value): void
    {
        $value = trim((string) $value);
        $this->attributes['alt_text'] = $value === '' ? null : $value;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return Str::startsWith($this->image_path, ['http://', 'https://', '/']) ? $this->image_path : Storage::disk('public')->url($this->image_path);
    }

    /** Reads the stored file and records its fingerprint; remote images are skipped. */
    public function fillFingerprint(): bool
    {
        $disk = Storage::disk('public');
        if (! $this->image_path || Str::startsWith($this->image_path, ['http://', 'https://']) || ! $disk->exists($this->image_path)) {
            return false;
        }

        $print = ImageHash::fingerprint($disk->get($this->image_path));
        if (! $print) {
            return false;
        }

        $this->image_hash = $print['hash'];
        $this->average_color = $print['color'];

        return true;
    }

    /**
     * Fetches AI embeddings for these images (image + product title/category) and saves them.
     * Remote or missing files are skipped. Returns how many were indexed.
     *
     * @param  Collection<int, ProductImage>  $images  with product.category loaded
     */
    public static function embed(Collection $images): int
    {
        $disk = Storage::disk('public');
        $items = [];
        foreach ($images as $image) {
            if (! $image->image_path || Str::startsWith($image->image_path, ['http://', 'https://']) || ! $disk->exists($image->image_path)) {
                continue;
            }
            if (! @imagecreatefromstring($bytes = $disk->get($image->image_path))) {
                continue;
            }
            $product = $image->product;
            $items[$image->id] = [
                'image' => $bytes,
                'text' => $product ? trim($product->title . ($product->category ? ' — ' . $product->category->name : '')) : null,
            ];
        }

        if (! $items) {
            return 0;
        }

        try {
            $vectors = ImageEmbedding::embed($items, 'document');
        } catch (Throwable $e) {
            Log::warning('Product image embedding failed: ' . $e->getMessage(), ['image_ids' => array_keys($items)]);

            throw $e;
        }

        $model = ImageEmbedding::model();
        foreach ($images as $image) {
            if (isset($vectors[$image->id])) {
                $image->forceFill(['embedding' => ImageEmbedding::pack($vectors[$image->id]), 'embedding_model' => $model])->saveQuietly();
            }
        }

        return count($vectors);
    }
}
