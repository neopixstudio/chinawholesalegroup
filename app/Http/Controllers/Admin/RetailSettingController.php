<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;

/**
 * Branding and contact details for the separate retail shop app (chinashoppingretail),
 * which reads these retail_* keys from the shared settings table. Empty branding fields
 * fall back to defaults; contact and social details are never taken from the main site.
 */
class RetailSettingController extends SettingsPageController
{
    private const TEXT = ['nullable', 'string', 'max:255'];

    private const URL = ['nullable', 'url', 'max:500'];

    protected function page(): array
    {
        return [
            'title' => 'Retail shop',
            'subtitle' => 'Logo, name, tagline, contact and social details of the retail shop app. Contact and social details are the retail shop\'s own; branding fields left empty use the defaults.',
            'endpoint' => '/admin/retail-settings',
        ];
    }

    protected function values(): array
    {
        $keys = collect($this->sections())->flatten(1)->pluck(0)->all();

        return Setting::whereIn('key', $keys)->pluck('value', 'key')->all();
    }

    protected function sections(): array
    {
        return [
            'Branding' => [
                ['retail_brand_name', 'Shop name', 'text', ['nullable', 'string', 'max:100'], 'Shown as the wordmark when no logo is set. Default: Chinashopping'],
                ['retail_brand_badge', 'Name badge', 'text', ['nullable', 'string', 'max:30'], 'Small text after the name, e.g. Retail. Default: Retail'],
                ['retail_logo', 'Header logo', 'image', ['nullable'], 'Replaces the text wordmark in the header and on the sign-in pages. Wide PNG/SVG on a transparent background, about 40px tall.'],
                ['retail_logo_footer', 'Footer logo', 'image', ['nullable'], 'A light version for the dark footer. Falls back to the text wordmark.'],
                ['retail_favicon', 'Favicon / app icon', 'image', ['nullable'], 'Square PNG, at least 180×180. Falls back to the main site favicon.'],
                ['retail_tagline', 'Tagline', 'textarea', ['nullable', 'string', 'max:500'], 'Footer blurb and default meta description. Falls back to the main site tagline.'],
            ],
            'Top bar & footer' => [
                ['retail_announcement', 'Top bar message', 'text', self::TEXT, 'Default: Free delivery over ৳5,000 · 7-day returns'],
                ['retail_topbar_note', 'Top bar note (right)', 'text', self::TEXT, 'Default: Retail store · Inventory managed by ChinaShopping'],
                ['retail_footer_note', 'Footer bottom note', 'text', self::TEXT, 'Default: Secure checkout · Cash on delivery available'],
                ['retail_copyright', 'Copyright holder', 'text', self::TEXT, 'Shown as © year … All rights reserved. Default: the shop name and badge'],
            ],
            'Contact & social' => [
                ['retail_contact_phone', 'Phone', 'text', ['nullable', 'string', 'max:50'], 'The retail shop\'s own details, separate from the main site. Empty fields are hidden on the retail shop.'],
                ['retail_contact_email', 'Email', 'text', ['nullable', 'email', 'max:255']],
                ['retail_contact_address', 'Address', 'textarea', ['nullable', 'string', 'max:500']],
                ['retail_whatsapp_number', 'WhatsApp number', 'text', ['nullable', 'string', 'max:50']],
                ['retail_facebook_url', 'Facebook URL', 'text', self::URL],
                ['retail_instagram_url', 'Instagram URL', 'text', self::URL],
                ['retail_youtube_url', 'YouTube URL', 'text', self::URL],
                ['retail_tiktok_url', 'TikTok URL', 'text', self::URL],
            ],
        ];
    }
}
