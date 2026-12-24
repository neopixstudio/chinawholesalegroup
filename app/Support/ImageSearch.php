<?php

namespace App\Support;

use App\Models\ProductImage;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Finds products whose photos look like an uploaded one.
 *
 * Near-identical pictures (perceptual hash) always rank first. With a Voyage API key,
 * AI embeddings then add visually and semantically similar products — the same kind
 * of item photographed differently. Without a key, or if the API fails, only the
 * hash search runs.
 */
class ImageSearch
{
    /** Hashes further apart than this are different pictures. */
    public const MAX_DISTANCE = 22;

    /** Hash distance treated as "the same photo" — these lead the AI results. */
    public const SAME_PHOTO_DISTANCE = 8;

    /** AI results scoring this far below the best match are dropped as noise. */
    private const RELATIVE_CUTOFF = 0.15;

    /** @return array<int> product ids, closest first; null when the upload isn't a readable image */
    public static function similar(string $contents, int $limit = 40): ?array
    {
        $print = ImageHash::fingerprint($contents);
        if (! $print) {
            return null;
        }

        $hashScores = self::hashScores($print);

        if (ImageEmbedding::enabled() && ($aiIds = self::aiMatches($contents, $limit)) !== null) {
            $samePhoto = array_keys(array_filter($hashScores, fn ($s) => $s['distance'] <= self::SAME_PHOTO_DISTANCE));
            usort($samePhoto, fn ($a, $b) => $hashScores[$a]['score'] <=> $hashScores[$b]['score']);

            return array_slice(array_values(array_unique([...$samePhoto, ...$aiIds])), 0, $limit);
        }

        uasort($hashScores, fn ($a, $b) => $a['score'] <=> $b['score']);

        return array_slice(array_keys($hashScores), 0, $limit);
    }

    /** @return array<int, array{distance: int, score: float}> keyed by product id (best image per product) */
    private static function hashScores(array $print): array
    {
        $scores = [];
        ProductImage::whereNotNull('image_hash')
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->select(['id', 'product_id', 'image_hash', 'average_color'])
            ->each(function (ProductImage $image) use ($print, &$scores) {
                $distance = ImageHash::distance($print['hash'], $image->image_hash);
                if ($distance > self::MAX_DISTANCE) {
                    return;
                }
                $score = $distance + 16 * ImageHash::colorDistance($print['color'], $image->average_color ?? $print['color']);
                if ($score < ($scores[$image->product_id]['score'] ?? INF)) {
                    $scores[$image->product_id] = ['distance' => $distance, 'score' => $score];
                }
            });

        return $scores;
    }

    /** @return array<int>|null product ids by AI similarity; null when AI search is unavailable */
    private static function aiMatches(string $contents, int $limit): ?array
    {
        $model = ImageEmbedding::model();
        if (! ProductImage::whereNotNull('embedding')->where('embedding_model', $model)->exists()) {
            return null; // catalogue not indexed yet: `php artisan products:embed-images`
        }

        try {
            $query = ImageEmbedding::embed([['image' => $contents]], 'query')[0];
        } catch (Throwable $e) {
            Log::warning('Search by photo: AI lookup failed, using picture matching only. ' . $e->getMessage());

            return null;
        }

        $scores = [];
        ProductImage::whereNotNull('embedding')
            ->where('embedding_model', $model)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->select(['id', 'product_id', 'embedding'])
            ->each(function (ProductImage $image) use ($query, &$scores) {
                $similarity = ImageEmbedding::similarity($query, ImageEmbedding::unpack($image->embedding));
                $scores[$image->product_id] = max($scores[$image->product_id] ?? -1, $similarity);
            });

        if (! $scores) {
            return [];
        }

        arsort($scores);
        $floor = max((float) config('services.voyage.min_similarity'), reset($scores) - self::RELATIVE_CUTOFF);

        return array_slice(array_keys(array_filter($scores, fn ($s) => $s >= $floor)), 0, $limit);
    }
}
