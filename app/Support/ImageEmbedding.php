<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * AI image embeddings (Voyage multimodal) for "find similar products" in search by photo.
 * Photos and product text share one vector space, so a shopper's own snapshot of a bag
 * lands near bag listings even when the pictures are different.
 */
class ImageEmbedding
{
    private const ENDPOINT = 'https://api.voyageai.com/v1/multimodalembeddings';

    /** Longest side sent to the API: ~1 MP keeps cost low without hurting matches. */
    private const MAX_SIDE = 1024;

    public static function enabled(): bool
    {
        return filled(config('services.voyage.key'));
    }

    public static function model(): string
    {
        return config('services.voyage.model');
    }

    /**
     * @param  array<int, array{image: string, text?: ?string}>  $items  raw image bytes + optional text
     * @return array<int, array<float>> unit-length vectors, same keys as $items
     *
     * @throws RuntimeException when the API call fails
     */
    public static function embed(array $items, string $inputType): array
    {
        $keys = array_keys($items);
        $inputs = [];
        foreach ($items as $item) {
            $content = [];
            if (filled($item['text'] ?? null)) {
                $content[] = ['type' => 'text', 'text' => $item['text']];
            }
            $content[] = ['type' => 'image_base64', 'image_base64' => self::dataUrl($item['image'])];
            $inputs[] = ['content' => $content];
        }

        $response = Http::withToken(config('services.voyage.key'))
            ->timeout(60)
            ->retry(2, 1000, throw: false)
            ->post(self::ENDPOINT, ['inputs' => $inputs, 'model' => self::model(), 'input_type' => $inputType]);

        if (! $response->successful()) {
            throw new RuntimeException('Voyage embedding failed (' . $response->status() . '): ' . ($response->json('detail') ?? $response->body()));
        }

        $vectors = [];
        foreach ($response->json('data', []) as $row) {
            $vectors[$keys[$row['index']]] = self::normalize($row['embedding']);
        }

        return $vectors;
    }

    /** Shrinks and re-encodes as JPEG; throws for unreadable images. */
    private static function dataUrl(string $bytes): string
    {
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            throw new RuntimeException('Not a readable image.');
        }

        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $canvas = imagecreatetruecolor(max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255)); // flatten transparency onto white
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas), $w, $h);

        ob_start();
        imagejpeg($canvas, null, 85);

        return 'data:image/jpeg;base64,' . base64_encode(ob_get_clean());
    }

    private static function normalize(array $vector): array
    {
        $length = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vector))) ?: 1.0;

        return array_map(fn ($v) => $v / $length, $vector);
    }

    public static function pack(array $vector): string
    {
        return pack('g*', ...$vector);
    }

    public static function unpack(string $packed): array
    {
        return array_values(unpack('g*', $packed));
    }

    /** Both vectors are unit length, so the dot product is the cosine similarity. */
    public static function similarity(array $a, array $b): float
    {
        $sum = 0.0;
        foreach ($a as $i => $v) {
            $sum += $v * $b[$i];
        }

        return $sum;
    }
}
