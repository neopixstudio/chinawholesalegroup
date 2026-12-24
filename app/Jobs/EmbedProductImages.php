<?php

namespace App\Jobs;

use App\Models\ProductImage;
use App\Support\ImageEmbedding;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Indexes product photos for AI "find similar products" (search by photo). */
class EmbedProductImages implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public array $backoff = [30, 120];

    /** @param  array<int>  $imageIds */
    public function __construct(public array $imageIds)
    {
    }

    public function handle(): void
    {
        if (! ImageEmbedding::enabled()) {
            return;
        }

        ProductImage::embed(ProductImage::with('product.category')->whereIn('id', $this->imageIds)->get());
    }
}
