<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Setting;
use App\Rules\MediaImage;
use App\Support\Footer;
use App\Support\MediaInput;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FooterSettingController extends Controller
{
    public function index()
    {
        $settings = Setting::whereIn('key', array_keys(Footer::DEFAULTS))->pluck('value', 'key')->all();
        $footer = array_merge(Footer::DEFAULTS, $settings);

        return Inertia::render('admin/footer/Index', [
            'settings' => [
                ...$footer,
                'footer_links' => json_decode($footer['footer_links'], true) ?: [],
                'footer_show_partners' => $footer['footer_show_partners'] === '1',
            ],
            'logoUrl' => $footer['footer_logo'] ? asset('storage/' . $footer['footer_logo']) : null,
            // Pages the admin can pick for the Information column.
            'pageOptions' => [
                ['label' => 'About Us', 'url' => '/about'],
                ['label' => 'Contact Us', 'url' => '/contact'],
                ['label' => 'Privacy Policy', 'url' => '/privacy-policy'],
                ['label' => 'Terms & Conditions', 'url' => '/terms-conditions'],
                ['label' => 'Shipping Policy', 'url' => '/shipping-policy'],
                ['label' => 'Refund Policy', 'url' => '/refund-policy'],
                ['label' => 'Shipping & Return Policy', 'url' => '/shipping-return-policy'],
                ['label' => 'All Products', 'url' => '/products'],
                ...Page::published()->orderBy('title')->get()
                    ->map(fn ($page) => ['label' => $page->title, 'url' => '/page/' . $page->slug]),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'footer_logo' => ['nullable', new MediaImage(2048)],
            'remove_logo' => ['boolean'],
            'footer_description' => ['nullable', 'string', 'max:1000'],
            'footer_contact_title' => ['required', 'string', 'max:100'],
            'footer_links_title' => ['required', 'string', 'max:100'],
            'footer_social_title' => ['required', 'string', 'max:100'],
            'footer_app_title' => ['required', 'string', 'max:100'],
            'footer_app_store_url' => ['nullable', 'url', 'max:500'],
            'footer_play_store_url' => ['nullable', 'url', 'max:500'],
            'footer_show_partners' => ['boolean'],
            'footer_copyright' => ['required', 'string', 'max:255'],
            'footer_links' => ['array', 'max:20'],
            'footer_links.*.label' => ['required', 'string', 'max:100'],
            'footer_links.*.url' => ['required', 'string', 'max:500', 'regex:#^(https?://|/|mailto:|tel:)#i'],
        ], [
            'footer_links.*.url.regex' => 'Links must start with /, http://, https://, mailto: or tel:.',
        ]);

        $logo = $request->boolean('remove_logo') ? null : MediaInput::resolve($request, 'footer_logo', 'footer');
        if ($logo !== false) {
            Setting::set('footer_logo', $logo ?? '');
        }

        Setting::set('footer_links', json_encode(array_values(array_map(
            fn ($link) => ['label' => $link['label'], 'url' => $link['url']],
            $validated['footer_links'] ?? [],
        ))));
        Setting::set('footer_show_partners', $request->boolean('footer_show_partners') ? '1' : '0');

        foreach (['footer_description', 'footer_contact_title', 'footer_links_title', 'footer_social_title', 'footer_app_title',
            'footer_app_store_url', 'footer_play_store_url', 'footer_copyright'] as $key) {
            Setting::set($key, $validated[$key] ?? '');
        }

        return response()->json(['message' => 'Footer saved.']);
    }
}
