<?php

namespace App\Support\Chatbot;

use App\Models\Page;
use Illuminate\Support\Collection;

/** The pages a visitor can read (about, policies and the shop's own), as plain text with their link. Read live, so always current. */
class PublicContent
{
    /** @return Collection<int, array{title: string, url: string, text: string}> */
    public static function documents(): Collection
    {
        return Page::published()->orderBy('title')->get()->map(fn (Page $page) => [
            'title' => (string) $page->title,
            'url' => $page->seoUrl(),
            'text' => self::plain($page->subtitle.' '.$page->content),
        ]);
    }

    /** "- Title → address", for the instructions and for answers that found nothing */
    public static function list(): string
    {
        return Page::published()->orderBy('title')->get(['title', 'slug'])
            ->map(fn (Page $page) => "- {$page->title} → {$page->seoUrl()}")->implode("\n");
    }

    /** HTML or text → one plain line */
    public static function plain(?string $html): string
    {
        $html = preg_replace('~<(script|style)\b.*?</\1>~is', ' ', (string) $html);
        $text = html_entity_decode(strip_tags((string) preg_replace('~<(br|/p|/li|/h\d|/div|/td|/th|/tr)\b[^>]*>~i', ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
