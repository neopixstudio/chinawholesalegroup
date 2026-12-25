<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Deletes images from the public disk (and the media library) once nothing on the site
 * uses them. Library images can be shared, e.g. by a duplicated product or a slider.
 */
class UnusedImages
{
    /**
     * Every column that can hold an image path, or text with images in it.
     * Add new image fields here, or their files may be deleted while still in use.
     */
    private const USED_IN = [
        'product_images' => ['image_path'],
        'product_variants' => ['image_path'],
        'products' => ['description'],
        'product_collections' => ['image', 'description'],
        'brands' => ['logo', 'description'],
        'sellers' => ['store_logo', 'description'],
        'sliders' => ['image'],
        'partners' => ['logo'],
        'video_carousels' => ['thumbnail'],
        'shipping_carriers' => ['logo', 'description'],
        'pages' => ['content'],
        'seo_meta' => ['og_image', 'seo_content'],
        'settings' => ['value'],
        'admins' => ['avatar'],
        'users' => ['avatar'],
    ];

    /** @param  iterable<string|null>  $paths  paths on the public disk; remote images are skipped */
    public static function delete(iterable $paths): void
    {
        foreach (collect($paths)->filter()->unique() as $path) {
            if (Str::startsWith($path, ['http://', 'https://', '/']) || str_contains($path, '..') || self::inUse($path)) {
                continue;
            }

            Storage::disk('public')->delete($path);
            Media::where('path', $path)->delete();
        }
    }

    /** Matches on the file name, so full URLs and JSON-escaped paths count too. Trashed records count as well. */
    private static function inUse(string $path): bool
    {
        $like = '%'.basename($path).'%';

        foreach (self::USED_IN as $table => $columns) {
            if (DB::table($table)->whereAny($columns, 'like', $like)->exists()) {
                return true;
            }
        }

        return false;
    }
}
