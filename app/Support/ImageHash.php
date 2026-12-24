<?php

namespace App\Support;

/**
 * Perceptual fingerprints for search by photo. A difference hash survives
 * resizing, recompression and small edits; the average colour breaks ties
 * between shapes that look alike.
 */
class ImageHash
{
    /** @return array{hash: string, color: string}|null */
    public static function fingerprint(string $contents): ?array
    {
        $image = @imagecreatefromstring($contents);
        if (! $image) {
            return null;
        }

        // 9×8 grey thumbnail: each bit says whether a pixel is brighter than its right neighbour.
        $small = imagecreatetruecolor(9, 8);
        imagecopyresampled($small, $image, 0, 0, 0, 0, 9, 8, imagesx($image), imagesy($image));
        $bits = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $bits .= self::luma($small, $x, $y) > self::luma($small, $x + 1, $y) ? '1' : '0';
            }
        }

        $pixel = imagecreatetruecolor(1, 1);
        imagecopyresampled($pixel, $image, 0, 0, 0, 0, 1, 1, imagesx($image), imagesy($image));
        $rgb = imagecolorat($pixel, 0, 0);

        return [
            'hash' => str_pad(implode('', array_map(fn ($chunk) => dechex(bindec($chunk)), str_split($bits, 4))), 16, '0', STR_PAD_LEFT),
            'color' => sprintf('#%02x%02x%02x', ($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255),
        ];
    }

    /** 0 (identical) to 64 (opposite). */
    public static function distance(string $a, string $b): int
    {
        $distance = 0;
        for ($i = 0; $i < 16; $i++) {
            $distance += substr_count(decbin(hexdec($a[$i]) ^ hexdec($b[$i])), '1');
        }

        return $distance;
    }

    /** 0 (same colour) to 1 (black against white). */
    public static function colorDistance(string $a, string $b): float
    {
        [$r1, $g1, $b1] = sscanf($a, '#%02x%02x%02x');
        [$r2, $g2, $b2] = sscanf($b, '#%02x%02x%02x');

        return sqrt(($r1 - $r2) ** 2 + ($g1 - $g2) ** 2 + ($b1 - $b2) ** 2) / 441.68;
    }

    private static function luma($image, int $x, int $y): float
    {
        $rgb = imagecolorat($image, $x, $y);

        return 0.299 * (($rgb >> 16) & 255) + 0.587 * (($rgb >> 8) & 255) + 0.114 * ($rgb & 255);
    }
}
