<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Site-wide SEO settings (Admin → SEO → Settings) and the helpers the storefront
 * uses to turn them into titles, descriptions, robots rules and tracking codes.
 */
class Seo
{
    public const DEFAULTS = [
        // Titles & descriptions
        'seo_title_template'                 => '{title} {sep} {site}',
        'seo_title_separator'                => '|',
        'seo_home_title'                     => '{site} | Best eCommerce Platform',
        'seo_home_description'               => '',
        'seo_default_keywords'               => '',
        'seo_default_og_image'               => '',
        'seo_product_title_template'         => '{title}',
        'seo_product_description_template'   => '',
        'seo_category_title_template'        => '{name}',
        'seo_category_description_template'  => 'Shop {name} imported directly from China. Best prices, air & sea shipping and doorstep delivery across Bangladesh.',
        'seo_store_description_template'     => 'Shop products from {name} on {site}. Imported from China with delivery across Bangladesh.',

        // Indexing
        'seo_discourage_indexing'            => '0',
        'seo_noindex_search'                 => '1',
        'seo_noindex_filtered'               => '1',
        'seo_robots_txt'                     => '',
        'seo_sitemap_products'               => '1',
        'seo_sitemap_categories'             => '1',
        'seo_sitemap_pages'                  => '1',
        'seo_sitemap_stores'                 => '1',
        'seo_sitemap_images'                 => '1',

        // Verification
        'seo_google_verification'            => '',
        'seo_bing_verification'              => '',
        'seo_yandex_verification'            => '',
        'seo_pinterest_verification'         => '',
        'seo_baidu_verification'             => '',
        'seo_facebook_domain_verification'   => '',

        // Analytics & tracking
        'seo_ga4_id'                         => '',
        'seo_gtm_id'                         => '',
        'seo_fb_pixel_id'                    => '',
        'seo_tiktok_pixel_id'                => '',
        'seo_clarity_id'                     => '',
        'seo_head_code'                      => '',
        'seo_body_code'                      => '',
        'seo_head_code_category'             => 'marketing',
        'seo_body_code_category'             => 'marketing',

        // Social
        'seo_twitter_handle'                 => '',
        'seo_facebook_app_id'                => '',
        'seo_og_locale'                      => 'en_US',

        // Structured data
        'seo_org_type'                       => 'OnlineStore',
        'seo_org_name'                       => '',
        'seo_org_logo'                       => '',
        'seo_org_street'                     => '',
        'seo_org_city'                       => '',
        'seo_org_region'                     => '',
        'seo_org_postal_code'                => '',
        'seo_org_country'                    => 'BD',
        'seo_currency'                       => 'BDT',
        'seo_return_days'                    => '',
        'seo_shipping_country'               => 'BD',

        // Feeds & instant indexing
        'seo_merchant_feed_enabled'          => '1',
        'seo_indexnow_enabled'               => '0',
        'seo_indexnow_key'                   => '',

        // Cookie consent banner (App\Support\Consent)
        'cc_enabled'                         => '1',
        'cc_privacy_url'                     => '',
    ];

    public const DEFAULT_ROBOTS = <<<'TXT'
User-agent: *
Disallow: /admin
Disallow: /seller
Disallow: /cart
Disallow: /checkout
Disallow: /wishlist
Disallow: /notifications
Disallow: /history
Disallow: /dashboard
Disallow: /orders
Disallow: /guest-order
Disallow: /payments
Disallow: /qc
Disallow: /complain
Disallow: /support
Disallow: /points
Disallow: /delivery
Disallow: /refunds
Disallow: /settings
Disallow: /chat
Disallow: /login
Disallow: /register
Disallow: /*?*search=
Disallow: /*?*sort=
TXT;

    private static ?array $values = null;

    private static ?int $app = null;

    public static function all(): array
    {
        // Re-read per application instance (tests, Octane) and whenever settings change.
        if (self::$app !== spl_object_id(app())) {
            self::$values = null;
            self::$app = spl_object_id(app());
        }

        if (self::$values === null) {
            $stored = Setting::whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key')->all();
            self::$values = array_merge(self::DEFAULTS, array_filter($stored, fn ($v) => $v !== null));
        }

        return self::$values;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = self::all()[$key] ?? null;

        return filled($value) ? (string) $value : $default;
    }

    public static function enabled(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function flush(): void
    {
        self::$values = null;
    }

    public static function siteName(): string
    {
        return (string) (Setting::get('site_name') ?: config('app.name'));
    }

    /** Replace {placeholders}; collapses doubled spaces/separators left by empty values. */
    public static function fill(string $template, array $vars): string
    {
        $vars = ['site' => self::siteName(), 'sep' => self::get('seo_title_separator', '|')] + $vars;
        $out = preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($vars[$m[1]] ?? ''), $template);
        $out = preg_replace('/\s+/', ' ', $out);
        $out = preg_replace('/\s*([.,])\s*\./', '$1', $out);

        return trim($out, " \t\n\r\0\x0B" . self::get('seo_title_separator', '|'));
    }

    /** Full <title> for a page title, using the site title template. */
    public static function documentTitle(?string $pageTitle): string
    {
        if (blank($pageTitle)) {
            return self::fill(self::get('seo_home_title', '{site}'), []);
        }

        return self::fill(self::get('seo_title_template', '{title} {sep} {site}'), ['title' => $pageTitle]);
    }

    public static function plain(?string $html, int $limit = 160): string
    {
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5)));

        return Str::limit($text, $limit, '…');
    }

    /** SEO override record for a model, if any. */
    public static function meta(?Model $model): ?\App\Models\SeoMeta
    {
        if (! $model || ! method_exists($model, 'seo')) {
            return null;
        }

        return $model->relationLoaded('seo') ? $model->seo : $model->seo()->first();
    }

    /** robots meta for the current page, honouring the site-wide "discourage" switch. */
    public static function robots(string $pageRobots = 'index, follow'): string
    {
        if (self::enabled('seo_discourage_indexing')) {
            return 'noindex, nofollow';
        }

        $directives = $pageRobots;
        if (! str_contains($directives, 'noindex')) {
            $directives .= ', max-image-preview:large, max-snippet:-1, max-video-preview:-1';
        }

        return $directives;
    }

    /** Verification meta tags as name => content. Accepts a bare code or the full <meta> tag pasted from the console. */
    public static function verificationTags(): array
    {
        $map = [
            'seo_google_verification'          => 'google-site-verification',
            'seo_bing_verification'            => 'msvalidate.01',
            'seo_yandex_verification'          => 'yandex-verification',
            'seo_pinterest_verification'       => 'p:domain_verify',
            'seo_baidu_verification'           => 'baidu-site-verification',
            'seo_facebook_domain_verification' => 'facebook-domain-verification',
        ];

        $tags = [];
        foreach ($map as $key => $name) {
            if ($code = self::verificationCode(self::get($key))) {
                $tags[$name] = $code;
            }
        }

        return $tags;
    }

    public static function verificationCode(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $value, $m)) {
            return $m[1];
        }

        return strip_tags($value);
    }

    public static function defaultOgImage(): string
    {
        foreach (['seo_default_og_image' => self::get('seo_default_og_image'), 'site_logo' => Setting::get('site_logo')] as $path) {
            if ($path) {
                return Str::startsWith($path, ['http://', 'https://']) ? $path : asset('storage/' . $path);
            }
        }

        return asset('apple-touch-icon.png');
    }

    public static function logoUrl(): string
    {
        foreach ([self::get('seo_org_logo'), Setting::get('site_logo')] as $path) {
            if ($path) {
                return asset('storage/' . $path);
            }
        }

        return asset('apple-touch-icon.png');
    }

    public static function robotsTxt(): string
    {
        $body = trim(self::get('seo_robots_txt') ?: self::DEFAULT_ROBOTS);

        if (self::enabled('seo_discourage_indexing')) {
            $body = "User-agent: *\nDisallow: /";
        }

        // Always point crawlers at the sitemap (absolute URL, current domain).
        $body = preg_replace('/^\s*Sitemap:.*$/mi', '', $body);

        return trim($body) . "\n\nSitemap: " . route('sitemap') . "\n";
    }

    /** Safe tracking IDs (letters, digits, dash, underscore). */
    public static function trackingId(string $key): ?string
    {
        $id = trim((string) self::get($key));

        return preg_match('/^[A-Za-z0-9_-]{3,40}$/', $id) ? $id : null;
    }

    public static function currency(): string
    {
        return strtoupper(self::get('seo_currency', 'BDT'));
    }
}
