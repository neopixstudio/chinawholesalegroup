<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Support\IndexNow;
use App\Support\Seo;
use App\Support\Sitemap;
use Illuminate\Support\Str;

class SeoSettingController extends SettingsPageController
{
    private const CODE = ['nullable', 'string', 'max:20000'];

    private const CODE_CATEGORIES = ['marketing' => 'Marketing', 'analytics' => 'Analytics', 'necessary' => 'Strictly necessary (always loads)'];

    private const TEXT = ['nullable', 'string', 'max:255'];

    /** Fields only a full admin may see or change. */
    private const FULL_ADMIN_ONLY = ['seo_head_code', 'seo_head_code_category', 'seo_body_code', 'seo_body_code_category'];

    protected function page(): array
    {
        return [
            'title'    => 'SEO settings',
            'subtitle' => 'Search engine titles, indexing, verification, analytics, social sharing and structured data for the whole storefront. Per-product/category overrides live in SEO → SEO manager.',
            'endpoint' => '/admin/seo/settings',
        ];
    }

    protected function values(): array
    {
        $values = Seo::all();
        if (blank($values['seo_robots_txt'])) {
            $values['seo_robots_txt'] = Seo::DEFAULT_ROBOTS;
        }

        return $values;
    }

    protected function saved(): void
    {
        Seo::flush();
        Sitemap::flush();
    }

    protected function sections(): array
    {
        $placeholders = 'Placeholders: {title} {site} {sep}';

        $sections = [
            'Titles & meta' => [
                ['seo_title_template', 'Title template', 'text', ['required', 'string', 'max:255'], "How every page title is built. {$placeholders}. e.g. {title} {sep} {site}"],
                ['seo_title_separator', 'Title separator', 'select', ['required', 'string', 'max:5'], null, ['|' => '|  (pipe)', '-' => '-  (dash)', '–' => '–  (en dash)', '•' => '•  (bullet)', '/' => '/  (slash)', '»' => '»']],
                ['seo_home_title', 'Home page title', 'text', ['required', 'string', 'max:255'], 'Aim for 50–60 characters. {site} = your site name.'],
                ['seo_home_description', 'Home page meta description', 'textarea', ['nullable', 'string', 'max:500'], 'Aim for 140–160 characters. Defaults to the site tagline.'],
                ['seo_default_keywords', 'Default meta keywords', 'text', ['nullable', 'string', 'max:500'], 'Comma separated. Used when a page has none of its own (minor ranking factor; Bing/Yandex still read it).'],
                ['seo_default_og_image', 'Default social share image', 'image', ['nullable'], 'Shown when a page is shared on Facebook/WhatsApp/X and has no image of its own. Recommended 1200×630 JPG/PNG.'],
            ],
            'Products & categories' => [
                ['seo_product_title_template', 'Product title template', 'text', ['required', 'string', 'max:255'], 'Placeholders: {title} {category} {brand} {price}. The site title template is applied after this.'],
                ['seo_product_description_template', 'Product description template', 'textarea', ['nullable', 'string', 'max:500'], 'Optional. Used when a product has no SEO description of its own. Leave empty to use each product\'s own description (recommended when descriptions are unique). Placeholders: {title} {category} {brand} {price} {site}. Example: Buy {title} at {price} in Bangladesh. Imported from China with fast delivery.'],
                ['seo_category_title_template', 'Category title template', 'text', ['required', 'string', 'max:255'], 'Placeholders: {name} {site}'],
                ['seo_category_description_template', 'Category description template', 'textarea', ['required', 'string', 'max:500'], 'Placeholders: {name} {count} {site}'],
                ['seo_store_description_template', 'Seller store description template', 'textarea', ['required', 'string', 'max:500'], 'Used when a store has no description. Placeholders: {name} {site}'],
            ],
            'Indexing & sitemap' => [
                ['seo_discourage_indexing', 'Hide the whole site from search engines', 'boolean', ['boolean'], 'Only for staging/test sites. Adds noindex everywhere and blocks all crawling in robots.txt.'],
                ['seo_noindex_search', 'Noindex search result pages', 'boolean', ['boolean'], 'Recommended. Stops thin, duplicate search pages being indexed.'],
                ['seo_noindex_filtered', 'Noindex filtered/sorted listings', 'boolean', ['boolean'], 'Recommended. Price/sort filters create endless duplicate URLs.'],
                ['seo_sitemap_products', 'Sitemap: products', 'boolean', ['boolean']],
                ['seo_sitemap_categories', 'Sitemap: categories', 'boolean', ['boolean']],
                ['seo_sitemap_pages', 'Sitemap: pages', 'boolean', ['boolean']],
                ['seo_sitemap_stores', 'Sitemap: seller stores', 'boolean', ['boolean']],
                ['seo_sitemap_images', 'Sitemap: include product images', 'boolean', ['boolean'], 'Helps products show in Google Images.'],
                ['seo_robots_txt', 'robots.txt', 'textarea', ['nullable', 'string', 'max:10000'], 'Served at /robots.txt. The Sitemap line is added automatically with your live domain.'],
            ],
            'Search console verification' => [
                ['seo_google_verification', 'Google Search Console', 'text', self::TEXT, 'Paste the HTML-tag code (or the whole <meta> tag) from Search Console → Settings → Ownership verification.'],
                ['seo_bing_verification', 'Bing Webmaster Tools', 'text', self::TEXT, 'msvalidate.01 code'],
                ['seo_yandex_verification', 'Yandex Webmaster', 'text', self::TEXT],
                ['seo_pinterest_verification', 'Pinterest', 'text', self::TEXT],
                ['seo_baidu_verification', 'Baidu', 'text', self::TEXT],
                ['seo_facebook_domain_verification', 'Facebook domain verification', 'text', self::TEXT, 'From Meta Business Settings → Brand safety → Domains'],
            ],
            'Analytics & tracking' => [
                ['seo_ga4_id', 'Google Analytics 4 ID', 'text', ['nullable', 'string', 'max:40', 'regex:/^G-[A-Z0-9]+$/i'], 'e.g. G-XXXXXXXXXX. Leave empty if you load GA through Tag Manager.'],
                ['seo_gtm_id', 'Google Tag Manager ID', 'text', ['nullable', 'string', 'max:40', 'regex:/^GTM-[A-Z0-9]+$/i'], 'e.g. GTM-XXXXXXX'],
                ['seo_fb_pixel_id', 'Meta (Facebook) Pixel ID', 'text', ['nullable', 'string', 'max:40', 'regex:/^[0-9]+$/'], 'Numbers only'],
                ['seo_tiktok_pixel_id', 'TikTok Pixel ID', 'text', ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9]+$/i']],
                ['seo_clarity_id', 'Microsoft Clarity ID', 'text', ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9]+$/i'], 'Free heatmaps & session recordings'],
                ['seo_head_code', 'Custom code in <head>', 'textarea', self::CODE, 'Any other verification/tracking snippet, added to every storefront page.'],
                ['seo_head_code_category', 'Cookie category of the <head> code', 'select', ['required', 'in:necessary,analytics,marketing'], 'With the cookie banner on, its scripts wait until the visitor accepts this category; pixels and iframes are left out until then. Verification meta tags always load.', self::CODE_CATEGORIES],
                ['seo_body_code', 'Custom code after <body>', 'textarea', self::CODE, 'e.g. chat widgets or noscript tags.'],
                ['seo_body_code_category', 'Cookie category of the <body> code', 'select', ['required', 'in:necessary,analytics,marketing'], 'Choose "Strictly necessary" only for code that sets no tracking cookies (e.g. a support chat).', self::CODE_CATEGORIES],
            ],
            'Social sharing' => [
                ['seo_og_locale', 'Content language (og:locale)', 'select', ['required', 'string', 'max:10'], null, ['en_US' => 'English (US)', 'en_GB' => 'English (UK)', 'bn_BD' => 'Bengali (Bangladesh)', 'zh_CN' => 'Chinese (Simplified)']],
                ['seo_twitter_handle', 'X / Twitter username', 'text', ['nullable', 'string', 'max:50'], 'e.g. @yourbrand'],
                ['seo_facebook_app_id', 'Facebook App ID', 'text', ['nullable', 'string', 'max:40', 'regex:/^[0-9]*$/'], 'Optional, for Facebook sharing insights'],
            ],
            'Structured data (schema)' => [
                ['seo_org_type', 'Business type', 'select', ['required', 'in:Organization,OnlineStore,Store,LocalBusiness,Corporation'], 'Used for the Organization schema Google shows in knowledge panels.', ['OnlineStore' => 'Online store', 'Store' => 'Store with a physical shop', 'LocalBusiness' => 'Local business', 'Organization' => 'Organization', 'Corporation' => 'Corporation']],
                ['seo_org_name', 'Legal / brand name', 'text', self::TEXT, 'Defaults to the site name'],
                ['seo_org_logo', 'Logo for Google', 'image', ['nullable'], 'Square or wide PNG/JPG, at least 112×112. Defaults to the site logo.'],
                ['seo_org_street', 'Street address', 'text', self::TEXT],
                ['seo_org_city', 'City', 'text', self::TEXT],
                ['seo_org_region', 'Region / division', 'text', self::TEXT],
                ['seo_org_postal_code', 'Postal code', 'text', ['nullable', 'string', 'max:20']],
                ['seo_org_country', 'Country code', 'text', ['required', 'string', 'size:2'], 'Two letters, e.g. BD'],
                ['seo_currency', 'Price currency', 'text', ['required', 'string', 'size:3'], 'Three letters, e.g. BDT. Used in product schema and the Merchant feed.'],
                ['seo_shipping_country', 'Ships to (country code)', 'text', ['required', 'string', 'size:2']],
                ['seo_return_days', 'Return window (days)', 'number', ['nullable', 'integer', 'min:0', 'max:365'], 'Adds a return policy to product schema (helps Google merchant listings). Leave empty to omit.'],
            ],
            'Feeds & instant indexing' => [
                ['seo_merchant_feed_enabled', 'Google Merchant / Facebook catalog feed', 'boolean', ['boolean'], 'Product feed at /feeds/google-merchant.xml. Add it in Google Merchant Center (free listings) and Meta Commerce Manager.'],
                ['seo_indexnow_enabled', 'IndexNow (Bing, Yandex, Seznam, Naver)', 'boolean', ['boolean'], 'Tells search engines immediately when products are added or changed. Generate a key first.'],
            ],
        ];

        // Custom code runs on the storefront, which shares the admin panel's session:
        // whoever writes it can act as any admin who visits the shop. Full admins only.
        if (! auth('admin')->user()?->isAdmin()) {
            $sections['Analytics & tracking'] = array_values(array_filter(
                $sections['Analytics & tracking'],
                fn ($field) => ! in_array($field[0], self::FULL_ADMIN_ONLY, true),
            ));
        }

        return $sections;
    }

    protected function actions(): array
    {
        return [
            'Indexing & sitemap'       => [['refresh-sitemap', 'Rebuild sitemap now']],
            'Feeds & instant indexing' => [['generate-indexnow-key', 'Generate IndexNow key'], ['submit-indexnow', 'Submit all URLs to IndexNow']],
        ];
    }

    protected function actionRefreshSitemap(): string
    {
        Sitemap::flush();

        return 'Sitemap rebuilt: ' . route('sitemap');
    }

    protected function actionGenerateIndexnowKey(): string
    {
        $key = Str::lower(Str::random(32));
        Setting::set('seo_indexnow_key', $key);
        Seo::flush();

        return "IndexNow key created. It is published at " . url("{$key}.txt") . '. Now switch IndexNow on and save.';
    }

    protected function actionSubmitIndexnow(): string
    {
        $count = IndexNow::submitAll();

        return "Submitted {$count} URLs to IndexNow.";
    }
}
