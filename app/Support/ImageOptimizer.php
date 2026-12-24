<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shrinks product photos and stores them as WebP (much smaller than JPG/PNG,
 * supported by every current browser) for faster pages and better Core Web Vitals.
 * Falls back to storing the original file if the server can't encode WebP.
 */
class ImageOptimizer
{
    public const MAX_SIDE = 1600;

    public const QUALITY = 82;

    /** Quality is never pushed below this; the image is made smaller instead. */
    private const MIN_QUALITY = 55;

    /** Never shrink the longest side below this while chasing the size target. */
    private const MIN_SIDE = 800;

    /** Target file size in bytes (config: images.target_kb). */
    public static function targetBytes(): int
    {
        return max(20, (int) config('images.target_kb', 150)) * 1024;
    }

    public static function supported(): bool
    {
        return function_exists('imagewebp') && function_exists('imagecreatefromstring');
    }

    /** Store an uploaded image under $dir on the public disk; returns the stored path. */
    public static function storeUpload(UploadedFile $file, string $dir = 'products', ?string $name = null): string
    {
        $optimized = self::toWebp((string) file_get_contents($file->getRealPath()));

        if ($optimized === null) {
            return $file->store($dir, 'public');
        }

        $path = trim($dir, '/') . '/' . ($name ?? Str::random(40)) . '.webp';
        Storage::disk('public')->put($path, $optimized);

        return $path;
    }

    /** Store raw image bytes; $ext is the original extension used if conversion isn't possible. */
    public static function storeBytes(string $bytes, string $ext, string $dir = 'products', ?string $name = null): string
    {
        $optimized = self::toWebp($bytes);
        $name ??= Str::random(40);
        $path = trim($dir, '/') . '/' . $name . '.' . ($optimized === null ? $ext : 'webp');

        Storage::disk('public')->put($path, $optimized ?? $bytes);

        return $path;
    }

    /**
     * Resize (longest side ≤ MAX_SIDE) and encode as WebP.
     * Returns null when not possible or not worthwhile (animated GIF, SVG, larger output).
     */
    public static function toWebp(string $bytes): ?string
    {
        if (! self::supported() || $bytes === '') {
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '';
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            return null; // SVG etc. stay as they are
        }
        if ($mime === 'image/gif' && self::isAnimatedGif($bytes)) {
            return null; // keep animation
        }

        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }

        if ($mime === 'image/jpeg') {
            $src = self::applyExifOrientation($src, $bytes);
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::MAX_SIDE / max($w, $h));

        if ($scale < 1) {
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
        } elseif (! imageistruecolor($src)) {
            imagepalettetotruecolor($src);
            imagealphablending($src, false);
            imagesavealpha($src, true);
        }

        $out = self::fitToTarget($src);
        imagedestroy($src);

        if ($out === null) {
            return null;
        }

        // Already-small WebP that didn't need resizing: keep the original.
        if ($mime === 'image/webp' && $scale >= 1 && strlen($out) >= strlen($bytes)) {
            return null;
        }

        return $out;
    }

    /**
     * Encode as WebP at or under the KB target: lower the quality step by step
     * (down to MIN_QUALITY), and only then make the picture smaller (down to MIN_SIDE).
     * If the target still can't be met, the smallest attempt is returned.
     */
    private static function fitToTarget(\GdImage $src): ?string
    {
        $target = self::targetBytes();
        $best = null;
        $img = $src;

        while (true) {
            for ($quality = self::QUALITY; $quality >= self::MIN_QUALITY; $quality -= 9) {
                $out = self::encode($img, $quality);
                if ($out === null) {
                    return $best;
                }
                if ($best === null || strlen($out) < strlen($best)) {
                    $best = $out;
                }
                if (strlen($out) <= $target) {
                    break 2;
                }
            }

            $side = max(imagesx($img), imagesy($img));
            if ($side <= self::MIN_SIDE) {
                break;
            }
            $scale = max(self::MIN_SIDE / $side, 0.8);
            $smaller = imagecreatetruecolor(max(1, (int) round(imagesx($img) * $scale)), max(1, (int) round(imagesy($img) * $scale)));
            imagealphablending($smaller, false);
            imagesavealpha($smaller, true);
            imagefill($smaller, 0, 0, imagecolorallocatealpha($smaller, 0, 0, 0, 127));
            imagecopyresampled($smaller, $img, 0, 0, 0, 0, imagesx($smaller), imagesy($smaller), imagesx($img), imagesy($img));
            if ($img !== $src) {
                imagedestroy($img);
            }
            $img = $smaller;
        }

        if ($img !== $src) {
            imagedestroy($img);
        }

        return $best;
    }

    private static function encode(\GdImage $img, int $quality): ?string
    {
        ob_start();
        $ok = imagewebp($img, null, $quality);
        $out = (string) ob_get_clean();

        return $ok && $out !== '' ? $out : null;
    }

    private static function isAnimatedGif(string $bytes): bool
    {
        return preg_match_all('/\x00\x21\xF9\x04.{4}\x00[\x2C\x21]/s', $bytes) > 1;
    }

    /** Phone photos are often stored sideways with an EXIF rotation flag; bake it in. */
    private static function applyExifOrientation(\GdImage $img, string $bytes): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }
}
