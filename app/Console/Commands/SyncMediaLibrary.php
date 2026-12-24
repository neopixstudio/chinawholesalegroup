<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Adds images uploaded through the site's content forms to the media library. */
class SyncMediaLibrary extends Command
{
    protected $signature = 'media:sync';

    protected $description = 'Add existing site images on the public disk to the media library';

    /**
     * Only folders holding site content. Customer avatars, staff photos and
     * company documents stay out of the shared library.
     */
    private const FOLDERS = [
        'media', 'products', 'settings', 'footer', 'sliders', 'partners', 'video_thumbnails', 'seo',
        'brands', 'product-collections', 'shipping-carriers',
    ];

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $added = 0;

        foreach (self::FOLDERS as $folder) {
            foreach ($disk->allFiles($folder) as $path) {
                if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), Media::IMAGE_EXTENSIONS, true)) {
                    continue;
                }
                if (Media::register($path)->wasRecentlyCreated) {
                    $added++;
                }
            }
        }

        $this->info("Added {$added} image(s) to the media library.");

        return self::SUCCESS;
    }
}
