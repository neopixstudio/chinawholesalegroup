<?php

namespace App\Jobs;

use App\Models\ProductImageImport;
use App\Support\GoogleDrive;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

/**
 * Downloads a product's primary image and gallery from Google Drive
 * (as given in the bulk import sheet) and attaches them to the product.
 */
class ImportProductImages implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const GALLERY_LIMIT = 30;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(public int $importId)
    {
    }

    public function backoff(): array
    {
        return [60];
    }

    public function handle(GoogleDrive $drive): void
    {
        $import = ProductImageImport::with('product')->find($this->importId);
        if (! $import || ! $import->product || $import->status === ProductImageImport::DONE) {
            return;
        }

        $import->update(['status' => ProductImageImport::PROCESSING, 'error' => null]);

        $product = $import->product;
        $errors = [];
        $added = 0;

        // Primary image
        if ($link = GoogleDrive::parse($import->primary_url)) {
            if ($link['type'] !== 'file') {
                $errors[] = 'Product image link must be a single file, not a folder.';
            } elseif ($product->images()->where('is_primary', true)->exists()) {
                // Already has one (e.g. a retry after partial success) - don't duplicate.
            } else {
                try {
                    $this->store($drive, $product, $link['id'], true);
                    $added++;
                } catch (Throwable $e) {
                    $errors[] = 'Product image: ' . $e->getMessage();
                }
            }
        }

        // Gallery: a folder link, or one or more file links separated by |
        $fileIds = [];
        foreach (array_filter(array_map('trim', explode('|', (string) $import->gallery_url))) as $url) {
            $link = GoogleDrive::parse($url);
            if (! $link) {
                continue;
            }
            if ($link['type'] === 'folder') {
                try {
                    $ids = $drive->listFolder($link['id'], self::GALLERY_LIMIT);
                    if (! $ids) {
                        $errors[] = 'Gallery folder is empty or not shared publicly.';
                    }
                    array_push($fileIds, ...$ids);
                } catch (Throwable $e) {
                    $errors[] = $e->getMessage();
                }
            } else {
                $fileIds[] = $link['id'];
            }
        }

        // Skip files already attached on a previous attempt.
        $done = $product->images()->pluck('image_path')
            ->map(fn ($p) => Str::before(basename($p), '__'))
            ->all();

        foreach (array_slice(array_unique($fileIds), 0, self::GALLERY_LIMIT) as $fileId) {
            if (in_array($this->key($fileId), $done, true)) {
                continue;
            }
            try {
                // If no primary image ended up being set, the first gallery image becomes primary.
                $makePrimary = ! $product->images()->where('is_primary', true)->exists();
                $this->store($drive, $product, $fileId, $makePrimary);
                $added++;
            } catch (Throwable $e) {
                $errors[] = 'Gallery: ' . $e->getMessage();
            }
        }

        $status = match (true) {
            ! $errors                => ProductImageImport::DONE,
            $added > 0               => ProductImageImport::PARTIAL,
            default                  => ProductImageImport::FAILED,
        };

        $import->update([
            'status'       => $status,
            'images_added' => $import->images_added + $added,
            'error'        => $errors ? Str::limit(implode("\n", $errors), 2000) : null,
        ]);
    }

    public function failed(Throwable $e): void
    {
        ProductImageImport::whereKey($this->importId)->update([
            'status' => ProductImageImport::FAILED,
            'error'  => Str::limit($e->getMessage(), 2000),
        ]);
    }

    private function store(GoogleDrive $drive, $product, string $fileId, bool $primary): void
    {
        [$contents, $ext] = $drive->downloadImage($fileId);

        // File name starts with a hash of the Drive ID so retries can skip finished files.
        $path = \App\Support\ImageOptimizer::storeBytes($contents, $ext, 'products', $this->key($fileId) . '__' . Str::random(8));

        \App\Models\Media::register($path);
        $product->images()->create(['image_path' => $path, 'is_primary' => $primary]);
    }

    private function key(string $fileId): string
    {
        return 'gd' . substr(sha1($fileId), 0, 16);
    }
}
