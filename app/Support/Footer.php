<?php

namespace App\Support;

/**
 * Footer content stored in the settings table, with defaults that match the
 * original hard-coded footer.
 */
class Footer
{
    public const DEFAULTS = [
        'footer_logo' => '',
        'footer_description' => '',
        'footer_contact_title' => 'Contact',
        'footer_links_title' => 'Information',
        'footer_social_title' => 'Social Links',
        'footer_app_title' => 'Get Our App',
        'footer_app_store_url' => '',
        'footer_play_store_url' => '',
        'footer_show_partners' => '1',
        'footer_copyright' => '© {year} {site_name} Ltd. All rights reserved.',
        'footer_links' => '[{"label":"About Us","url":"/about"},{"label":"Contact Us","url":"/contact"},{"label":"Shipping Cost Calculator","url":"/shipping-calculator"},{"label":"Privacy Policy","url":"/privacy-policy"},{"label":"Terms & Conditions","url":"/terms-conditions"},{"label":"Shipping & Return Policy","url":"/shipping-return-policy"}]',
    ];

    /** Footer values from the full settings array, with defaults filled in. */
    public static function fromSettings(array $settings): array
    {
        $footer = [];
        foreach (self::DEFAULTS as $key => $default) {
            $footer[$key] = array_key_exists($key, $settings) ? (string) $settings[$key] : $default;
        }

        $siteName = $settings['site_name'] ?? config('app.name');

        return [
            ...$footer,
            'logo_url' => $footer['footer_logo'] 
                ? asset('storage/' . $footer['footer_logo']) 
                : (!empty($settings['site_logo']) ? asset('storage/' . $settings['site_logo']) : null),
            'description' => $footer['footer_description'] ?: ($settings['site_tagline'] ?? ''),
            'links' => json_decode($footer['footer_links'], true) ?: [],
            'show_partners' => $footer['footer_show_partners'] === '1',
            'copyright' => strtr($footer['footer_copyright'], ['{year}' => now()->year, '{site_name}' => $siteName]),
            'site_name' => $siteName,
        ];
    }
}
