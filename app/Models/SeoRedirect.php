<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SeoRedirect extends Model
{
    public const CACHE_KEY = 'seo.redirects';

    protected $fillable = ['from_path', 'to_url', 'status_code', 'is_active', 'hits', 'last_hit_at', 'note'];

    protected $casts = ['is_active' => 'boolean', 'last_hit_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (SeoRedirect $r) {
            $r->from_path = static::normalize($r->from_path);
        });
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** "/Old-Page/?x=1" and "https://site.com/old-page" both become "/old-page". */
    public static function normalize(?string $path): string
    {
        $path = (string) $path;
        if (preg_match('~^https?://~i', $path)) {
            $path = (string) parse_url($path, PHP_URL_PATH);
        }
        $path = '/' . trim(strtok($path, '?#') ?: '', '/');

        return mb_strtolower(rawurldecode($path));
    }

    /** from_path => [to, status, id] for all active redirects, cached. */
    public static function map(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::where('is_active', true)
            ->get(['id', 'from_path', 'to_url', 'status_code'])
            ->mapWithKeys(fn ($r) => [$r->from_path => [$r->to_url, $r->status_code, $r->id]])
            ->all());
    }

    /**
     * Record a permanent redirect when a public URL changes (e.g. slug edit),
     * and re-point older redirects at the new address to avoid chains.
     */
    public static function track(string $oldUrl, string $newUrl, string $note): void
    {
        $from = static::normalize($oldUrl);
        $to = static::normalize($newUrl);
        if ($from === $to || $from === '/') {
            return;
        }

        static::where('to_url', $from)->orWhere('to_url', url($from))->get()
            ->each(fn ($r) => $r->update(['to_url' => $to]));
        static::where('from_path', $to)->delete(); // the new URL is live again

        static::updateOrCreate(['from_path' => $from], ['to_url' => $to, 'status_code' => 301, 'is_active' => true, 'note' => $note]);
    }
}
