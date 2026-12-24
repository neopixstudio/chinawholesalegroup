<?php

namespace App\Http\Controllers\Admin;

use App\Jobs\EmbedProductImages;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Support\ImageEmbedding;
use App\Support\SystemSettings;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Settings → Images & photo search: product photo compression and
 * the optional AI "find similar products" search (Voyage AI).
 */
class ImageSettingController extends SettingsPageController
{
    public const KEYS = ['image_target_kb', 'image_ai_enabled', 'voyage_api_key', 'voyage_min_similarity'];

    protected function page(): array
    {
        return [
            'title'    => 'Images & photo search',
            'subtitle' => 'How product photos are compressed, and whether search by photo uses AI to find similar products.',
            'endpoint' => '/admin/image-settings',
        ];
    }

    protected function values(): array
    {
        return array_merge(
            ['image_target_kb' => '150', 'image_ai_enabled' => '0', 'voyage_min_similarity' => '0.25'],
            array_filter(Setting::whereIn('key', self::KEYS)->pluck('value', 'key')->all(), fn ($v) => $v !== null && $v !== ''),
        );
    }

    protected function saved(): void
    {
        SystemSettings::flush();
        SystemSettings::apply();
    }

    protected function sections(): array
    {
        $local = ProductImage::where('image_path', 'not like', 'http%');
        $total = (clone $local)->count();
        $indexed = (clone $local)->whereNotNull('embedding')->where('embedding_model', ImageEmbedding::model())->count();

        return [
            'Photo compression' => [
                ['image_target_kb', 'Maximum photo size (KB)', 'number', ['required', 'integer', 'min:30', 'max:2000'],
                    'New product photos are saved as WebP at or under this size. 100–200 KB suits most shops: lower loads faster, higher looks sharper when zoomed. Already-uploaded photos keep their size.'],
            ],
            'AI similar-product search' => [
                ['image_ai_enabled', 'Use AI in search by photo', 'boolean', ['boolean'],
                    'Off: search by photo only finds near-identical pictures (free, runs on your server). On: it also finds the same kind of product photographed differently, using Voyage AI.'],
                ['voyage_api_key', 'Voyage AI API key', 'password', ['nullable', 'string', 'max:255'],
                    'Create one at dash.voyageai.com. Free for roughly the first 150,000 photos, then about $0.60 per 1,000. Stored encrypted. Leave blank to keep the saved one.'],
                ['voyage_min_similarity', 'Minimum match score', 'number', ['required', 'numeric', 'min:0', 'max:1'],
                    'From 0 to 1. Raise it (e.g. 0.35) if unrelated products show up; lower it if searches return too few. Default 0.25.'],
            ],
            'Photo index' => [
                ['image_index_status', 'Photos indexed for AI search', 'text', ['nullable'],
                    "{$indexed} of {$total} product photos are indexed. New photos are indexed automatically in the background; press \"Index photos now\" after adding a key to index existing ones."],
            ],
        ];
    }

    protected function actions(): array
    {
        return [
            'AI similar-product search' => [['test-ai', 'Test API key']],
            'Photo index' => [['index-photos', 'Index photos now']],
        ];
    }

    protected function check(array $validated): void
    {
        if (($validated['image_ai_enabled'] ?? false) && blank($validated['voyage_api_key'] ?? null) && blank(SystemSettings::get('voyage_api_key'))) {
            throw ValidationException::withMessages(['voyage_api_key' => 'Enter a Voyage AI API key before switching AI search on.']);
        }
    }

    protected function actionTestAi(): string
    {
        if (blank(SystemSettings::get('voyage_api_key'))) {
            throw new \RuntimeException('Enter the API key and save first.');
        }
        config(['services.voyage.key' => SystemSettings::get('voyage_api_key')]); // test even while switched off

        $image = imagecreatetruecolor(64, 64);
        imagefill($image, 0, 0, imagecolorallocate($image, 20, 150, 140));
        ob_start();
        imagepng($image);
        ImageEmbedding::embed([['image' => ob_get_clean()]], 'query');

        return 'Voyage AI accepted the key.' . (SystemSettings::enabled('image_ai_enabled') ? '' : ' Switch on "Use AI in search by photo" and save to start using it.');
    }

    protected function actionIndexPhotos(): string
    {
        if (! ImageEmbedding::enabled()) {
            throw new \RuntimeException('Switch on AI search and save a working API key first.');
        }

        $batches = 0;
        $count = 0;
        ProductImage::where('image_path', 'not like', 'http%')
            ->where(fn ($q) => $q->whereNull('embedding')->orWhere('embedding_model', '!=', ImageEmbedding::model()))
            ->select('id')
            ->chunkById(20, function ($images) use (&$batches, &$count) {
                EmbedProductImages::dispatch($images->pluck('id')->all());
                $batches++;
                $count += $images->count();
            });

        return $count
            ? "{$count} photo(s) queued for indexing. This runs in the background and usually takes a few minutes — reload this page to see progress."
            : 'All photos are already indexed.';
    }
}
