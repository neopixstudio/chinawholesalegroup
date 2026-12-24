<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class TrackingEvent extends Model
{
    public const CACHE_KEY = 'tracking.custom_events';

    public const TRIGGERS = [
        'page_view'    => 'Page view (URL matches)',
        'click'        => 'Click on element',
        'form_submit'  => 'Form submitted',
        'scroll_depth' => 'Scrolled down (%)',
        'time_on_page' => 'Time on page (seconds)',
    ];

    protected $fillable = ['label', 'event_name', 'trigger', 'url_match', 'selector', 'threshold', 'params', 'once_per_page', 'send_to_meta', 'meta_event', 'is_active'];

    protected $casts = ['params' => 'array', 'once_per_page' => 'boolean', 'send_to_meta' => 'boolean', 'is_active' => 'boolean', 'threshold' => 'integer'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Active custom events as plain arrays for the storefront script. */
    public static function forStorefront(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::where('is_active', true)->get()
            ->map(fn ($e) => [
                'id'       => $e->id,
                'event'    => $e->event_name,
                'trigger'  => $e->trigger,
                'url'      => $e->url_match,
                'selector' => $e->selector,
                'threshold'=> $e->threshold,
                'once'     => $e->once_per_page,
                'meta'     => $e->send_to_meta ? ($e->meta_event ?: $e->event_name) : null,
                'params'   => collect($e->params ?? [])->filter(fn ($p) => filled($p['key'] ?? null))
                    ->mapWithKeys(fn ($p) => [$p['key'] => $p['value'] ?? ''])->all(),
            ])->all());
    }
}
