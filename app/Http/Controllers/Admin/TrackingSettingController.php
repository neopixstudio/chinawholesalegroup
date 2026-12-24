<?php

namespace App\Http\Controllers\Admin;

use App\Support\Seo;
use App\Support\Tracking;

class TrackingSettingController extends SettingsPageController
{
    protected function page(): array
    {
        return [
            'title'    => 'Tracking events',
            'subtitle' => 'Shopping events sent to Google Tag Manager (dataLayer), GA4, Meta Pixel and TikTok Pixel. Add your GTM / GA4 / pixel IDs in SEO settings → Analytics & tracking. Build your own events in SEO → Custom events.',
            'endpoint' => '/admin/seo/tracking',
        ];
    }

    protected function values(): array
    {
        $seo = Seo::all();

        return Tracking::settings() + ['cc_enabled' => $seo['cc_enabled'], 'cc_privacy_url' => $seo['cc_privacy_url']];
    }

    protected function sections(): array
    {
        $events = [];
        foreach (Tracking::STANDARD as $name => [$label, $meta, $tiktok]) {
            $sentTo = collect(['GTM dataLayer', 'GA4', $meta ? "Meta: {$meta}" : null, $tiktok ? "TikTok: {$tiktok}" : null])->filter()->implode(' · ');
            $events[] = ["trk_{$name}_enabled", $label, 'boolean', ['boolean'], "Sent to: {$sentTo}"];
            $events[] = ["trk_{$name}_name", "{$label}: event name", 'text', ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z][A-Za-z0-9_]*$/'], "Default: {$name} (GA4 standard). Change only if your GTM setup expects another name."];
        }

        return [
            'Where to send' => [
                ['trk_send_ga4', 'Send events to GA4 directly (gtag)', 'boolean', ['boolean'], 'Only used when a GA4 ID is set in SEO settings. If GA4 runs inside Tag Manager instead, leave the GA4 ID empty and create GA4 event tags in GTM.'],
                ['trk_send_meta', 'Send matching events to Meta Pixel', 'boolean', ['boolean'], 'ViewContent, AddToCart, InitiateCheckout, Purchase… (needs the Pixel ID)'],
                ['trk_send_tiktok', 'Send matching events to TikTok Pixel', 'boolean', ['boolean'], 'Needs the TikTok Pixel ID'],
                ['trk_debug', 'Debug mode', 'boolean', ['boolean'], 'While you are logged in as admin, the storefront shows a small panel listing every event as it fires. Visitors never see it.'],
            ],
            'Cookie consent (GDPR)' => [
                ['cc_enabled', 'Show cookie consent banner', 'boolean', ['boolean'], 'Visitors choose Analytics / Marketing cookies. GA4, Clarity (analytics) and Meta / TikTok Pixel (marketing) only load after they agree; Google Tag Manager runs in Consent Mode v2. Turn off only if you don\'t serve EU/UK visitors; then all tracking loads straight away.'],
                ['cc_privacy_url', 'Privacy / cookie policy link', 'text', ['nullable', 'string', 'max:500'], 'Linked from the banner. Default: your Privacy policy page.'],
            ],
            'Standard ecommerce events' => $events,
        ];
    }
}
