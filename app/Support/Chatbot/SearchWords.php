<?php

namespace App\Support\Chatbot;

/** A search text → the words to look for. Only letters and digits remain, so none can be a LIKE wildcard. */
class SearchWords
{
    /** Say nothing about what is looked for */
    private const IGNORED = ['the', 'and', 'for', 'with', 'from', 'any', 'some', 'price', 'buy', 'product', 'products', 'item', 'items'];

    private const MAX = 8;

    /** @return list<string> */
    public static function from(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{M}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_filter($words, fn ($word) => mb_strlen($word) >= 2 && ! in_array($word, self::IGNORED, true));

        return array_slice(array_values(array_unique(array_map(self::singular(...), $words))), 0, self::MAX);
    }

    /** "watches" → "watch", "headphones" → "headphone": also finds the plural, which contains it */
    private static function singular(string $word): string
    {
        return match (true) {
            strlen($word) > 4 && (bool) preg_match('/(ch|sh|ss|x)es$/', $word) => substr($word, 0, -2),
            strlen($word) > 3 && (bool) preg_match('/[^su]s$/', $word) => substr($word, 0, -1),
            default => $word,
        };
    }
}
