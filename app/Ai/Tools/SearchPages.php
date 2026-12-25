<?php

namespace App\Ai\Tools;

use App\Support\Chatbot\PublicContent;
use App\Support\Chatbot\SearchWords;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

/** Searches the shop's published pages, such as policies and about us (read-only). */
class SearchPages implements Tool
{
    private const RESULTS = 5;

    private const SNIPPET = 1200;

    public function description(): string
    {
        return 'Search the shop\'s pages (shipping, refund and privacy policy, terms, about us and others) by keywords. Returns the best matching pages with their link and an excerpt.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('A few English keywords, e.g. "return damaged product"')->required(),
        ];
    }

    public function handle(Request $request): string
    {
        $words = collect(SearchWords::from((string) ($request['query'] ?? '')));

        $hits = PublicContent::documents()
            ->map(function (array $doc) use ($words) {
                $title = mb_strtolower($doc['title']);
                $text = mb_strtolower($doc['text']);
                // Each word found counts most; a word in the page title counts like several in the text
                $score = $words->sum(fn ($word) => (str_contains($title.' '.$text, $word) ? 4 : 0) + (str_contains($title, $word) ? 8 : 0) + min(substr_count($text, $word), 5));

                return $doc + ['score' => $score];
            })
            ->where('score', '>', 0)->sortByDesc('score')->take(self::RESULTS);

        return $hits->isEmpty()
            ? "No page matches. The pages:\n".PublicContent::list()
            : $hits->map(fn ($doc) => "## {$doc['title']} → {$doc['url']}\n".$this->snippet($doc['text'], $words->values()->all()))->implode("\n\n");
    }

    /**
     * The text around the first matching word
     *
     * @param  list<string>  $words
     */
    private function snippet(string $text, array $words): string
    {
        if (mb_strlen($text) <= self::SNIPPET) {
            return $text;
        }
        $lower = mb_strtolower($text);
        $at = collect($words)->map(fn ($word) => mb_strpos($lower, $word))->filter(fn ($position) => $position !== false)->min() ?? 0;
        $start = max(0, $at - 150);

        return ($start > 0 ? '… ' : '').mb_substr($text, $start, self::SNIPPET).' … (ReadPage has the whole text)';
    }
}
