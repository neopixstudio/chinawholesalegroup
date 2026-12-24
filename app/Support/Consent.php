<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Cookie consent (vanilla-cookieconsent v3).
 *
 * The browser stores the visitor's choice in the `cc_cookie` cookie as JSON,
 * e.g. {"categories":["necessary","analytics"],"revision":0,...}. The cookie is
 * excluded from Laravel's cookie encryption (bootstrap/app.php) so PHP and JS
 * read the same value.
 *
 *     if (Consent::has('marketing')) { // fire Meta CAPI, TikTok Events API, ...
 *
 * When the banner is switched off (Admin → SEO → Tracking events → Cookie consent),
 * or no tracking tool is configured, every category counts as granted.
 */
class Consent
{
    public const COOKIE = 'cc_cookie';

    public const CATEGORIES = ['necessary', 'analytics', 'marketing'];

    /** Banner is on in the admin and there is something to consent to. */
    public static function enabled(): bool
    {
        if (Seo::get('cc_enabled', '1') !== '1') {
            return false;
        }

        foreach (['seo_gtm_id', 'seo_ga4_id', 'seo_fb_pixel_id', 'seo_tiktok_pixel_id', 'seo_clarity_id'] as $key) {
            if (Seo::trackingId($key)) {
                return true;
            }
        }

        return filled(Seo::get('seo_head_code')) || filled(Seo::get('seo_body_code'));
    }

    /** Parsed consent cookie, or null when the visitor hasn't chosen yet / cookie is invalid. */
    public static function data(?Request $request = null): ?array
    {
        $raw = ($request ?? request())->cookie(self::COOKIE);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);
        if (! is_array($data)) {
            $data = json_decode(rawurldecode($raw), true); // in case it arrives still URL-encoded
        }

        return is_array($data) && isset($data['categories']) && is_array($data['categories']) ? $data : null;
    }

    /** Has the visitor chosen yet? */
    public static function given(?Request $request = null): bool
    {
        return self::data($request) !== null;
    }

    /** Accepted categories (always includes "necessary"). */
    public static function categories(?Request $request = null): array
    {
        if (! self::enabled()) {
            return self::CATEGORIES;
        }

        $accepted = array_values(array_intersect(self::CATEGORIES, self::data($request)['categories'] ?? []));

        return array_values(array_unique(['necessary', ...$accepted]));
    }

    public static function has(string $category, ?Request $request = null): bool
    {
        return $category === 'necessary' || in_array($category, self::categories($request), true);
    }

    /**
     * Custom HTML (admin head/body code) as it may be printed for this visitor.
     *
     * With consent for $category it is returned unchanged. Without it, its
     * scripts become inert `type="text/plain" data-category` tags that the
     * banner switches on once the visitor opts in, and tags that would load
     * a tracker straight away (iframes, images, noscript pixels) are removed.
     * JSON-LD and other data scripts, and <meta>/<link> tags, are kept.
     */
    public static function gateHtml(?string $html, string $category, ?Request $request = null): string
    {
        $html = (string) $html;
        if ($html === '' || self::has($category, $request)) {
            return $html;
        }

        $html = preg_replace(['#<noscript\b[^>]*>.*?</noscript\s*>#is', '#<iframe\b[^>]*>.*?</iframe\s*>#is', '#<(iframe|img|embed|object)\b[^>]*>#i'], '', $html);

        return preg_replace_callback('#<script\b([^>]*)>#i', function (array $m) use ($category) {
            $attributes = $m[1];
            $type = preg_match('#\btype\s*=\s*(["\']?)([^"\'\s>]+)\1#i', $attributes, $t) ? strtolower($t[2]) : '';

            // Only executable scripts are deferred; JSON-LD, templates etc. stay as they are.
            if (! in_array($type, ['', 'text/javascript', 'application/javascript', 'module'], true)) {
                return $m[0];
            }

            $attributes = preg_replace('#\s(type|data-category|data-type)\s*=\s*(["\']?)[^"\'\s>]*\2#i', '', $attributes);
            $restore = $type === 'module' ? ' data-type="module"' : '';

            return '<script type="text/plain" data-category="' . $category . '"' . $restore . $attributes . '>';
        }, $html);
    }

    /** Settings for the storefront script (window.__consent). */
    public static function frontendConfig(): array
    {
        return [
            'enabled'    => self::enabled(),
            'privacyUrl' => Seo::get('cc_privacy_url') ?: route('privacy'),
            'site'       => Seo::siteName(),
        ];
    }
}
