<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use App\Rules\MediaImage;
use App\Support\MediaInput;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::allAsArray();
        $siteLogoUrl = !empty($settings['site_logo']) ? asset('storage/' . $settings['site_logo']) : null;
        $siteFaviconUrl = !empty($settings['site_favicon']) ? asset('storage/' . $settings['site_favicon']) : null;

        if ((request()->ajax() || request()->wantsJson()) && !request()->header('X-Inertia')) {
            return response()->json([
                ...$settings,
                'site_logo_url' => $siteLogoUrl,
                'site_favicon_url' => $siteFaviconUrl,
            ]);
        }

        return Inertia::render('admin/Settings', [
            'settings' => $settings,
            'siteLogoUrl' => $siteLogoUrl,
            'siteFaviconUrl' => $siteFaviconUrl,
        ]);
    }

    public function update(Request $request)
    {
        // Ignore the stored path echoed back unchanged by a form.
        foreach (['site_logo', 'site_favicon'] as $fileKey) {
            if (!$request->hasFile($fileKey) && $request->input($fileKey) === Setting::get($fileKey)) {
                $request->request->remove($fileKey);
            }
        }

        $validated = $request->validate([
            'site_name'       => 'nullable|string|max:255',
            'site_tagline'    => 'nullable|string|max:500',
            'contact_address' => 'nullable|string|max:500',
            'contact_phone'   => 'nullable|string|max:50',
            'contact_email'   => 'nullable|email|max:255',
            'facebook_url'    => 'nullable|url|max:500',
            'youtube_url'     => 'nullable|url|max:500',
            'instagram_url'   => 'nullable|url|max:500',
            'tiktok_url'      => 'nullable|url|max:500',
            'whatsapp_number'        => 'nullable|string|max:50',
            'whatsapp_message'       => 'nullable|string|max:500',
            'tawk_property_id'       => 'nullable|string|max:100',
            'tawk_widget_id'         => 'nullable|string|max:100',
            'tawk_direct_chat_link'  => 'nullable|url|max:500',
            'enable_whatsapp_button' => 'nullable',
            'enable_tawk_to'         => 'nullable',
            'company_legal_name'     => 'nullable|string|max:255',
            'company_trade_name'     => 'nullable|string|max:255',
            'company_type'           => 'nullable|string|max:100',
            'company_registration_no'=> 'nullable|string|max:100',
            'company_form_xii'       => 'nullable|string|max:1000',
            'company_moa_aoa'        => 'nullable|string|max:1000',
            'company_trade_license'  => 'nullable|string|max:100',
            'company_tin'            => 'nullable|string|max:50',
            'company_bin'            => 'nullable|string|max:50',
            'company_duns'           => 'nullable|string|max:50',
            'company_iso'            => 'nullable|string|max:100',
            'company_irc'            => 'nullable|string|max:100',
            'company_erc'            => 'nullable|string|max:100',
            'company_directors_nid'  => 'nullable|string|max:1000',
            'company_directors_tin'  => 'nullable|string|max:1000',
            'company_directors_images'=> 'nullable|string|max:1000',
            'company_bank_resolution'=> 'nullable|string|max:1000',
            'company_bank_name'      => 'nullable|string|max:100',
            'company_bank_account_name'=> 'nullable|string|max:255',
            'company_bank_account_no'=> 'nullable|string|max:100',
            'company_bank_branch'    => 'nullable|string|max:255',
            'company_bank_routing_no'=> 'nullable|string|max:50',
            'company_bank_swift'     => 'nullable|string|max:50',
            'company_bank_purposes'  => 'nullable|string|max:1000',
            'site_logo'              => ['nullable', new MediaImage(2048)],
            'site_favicon'           => ['nullable', new MediaImage(1024)],
            'remove_logo'            => 'nullable|boolean',
            'remove_favicon'         => 'nullable|boolean',
        ]);

        foreach ([
            'site_name', 'site_tagline', 'contact_address', 'contact_phone', 'contact_email',
            'facebook_url', 'youtube_url', 'instagram_url', 'tiktok_url',
            'whatsapp_number', 'whatsapp_message',
            'tawk_property_id', 'tawk_widget_id', 'tawk_direct_chat_link',
            'enable_whatsapp_button', 'enable_tawk_to',
            'company_legal_name', 'company_trade_name', 'company_type', 'company_registration_no',
            'company_form_xii', 'company_moa_aoa', 'company_trade_license', 'company_tin',
            'company_bin', 'company_duns', 'company_iso', 'company_irc', 'company_erc',
            'company_directors_nid', 'company_directors_tin', 'company_directors_images',
            'company_bank_resolution', 'company_bank_name', 'company_bank_account_name',
            'company_bank_account_no', 'company_bank_branch', 'company_bank_routing_no',
            'company_bank_swift', 'company_bank_purposes',
        ] as $key) {
            if ($request->has($key)) {
                Setting::set($key, $request->input($key) ?? '');
            }
        }

        // Logo and favicon: an upload or a library pick. Old files stay in the media library.
        foreach (['site_logo' => 'remove_logo', 'site_favicon' => 'remove_favicon'] as $key => $removeFlag) {
            $path = $request->boolean($removeFlag) ? null : MediaInput::resolve($request, $key, 'settings');
            if ($path !== false) {
                Setting::set($key, $path ?? '');
            }
        }

        $settings = Setting::allAsArray();
        $siteLogoUrl = !empty($settings['site_logo']) ? asset('storage/' . $settings['site_logo']) : null;
        $siteFaviconUrl = !empty($settings['site_favicon']) ? asset('storage/' . $settings['site_favicon']) : null;

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => 'Settings saved successfully!',
                'site_logo_url' => $siteLogoUrl,
                'site_favicon_url' => $siteFaviconUrl,
                'settings' => $settings,
            ]);
        }

        return back()->with('success', 'Settings saved successfully!');
    }
}
