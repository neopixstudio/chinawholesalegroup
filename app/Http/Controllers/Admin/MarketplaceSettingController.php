<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\MarketplaceSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Commission rates and payout rules for sellers and affiliates. */
class MarketplaceSettingController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/marketplace/Settings', ['settings' => MarketplaceSettings::all()]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'marketplace_seller_commission' => ['required', 'numeric', 'min:0', 'max:100'],
            'marketplace_affiliate_commission' => ['required', 'numeric', 'min:0', 'max:100'],
            'marketplace_hold_days' => ['required', 'integer', 'min:0', 'max:90'],
            'marketplace_min_payout' => ['required', 'numeric', 'min:0'],
            'marketplace_cookie_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, (string) $value);
        }

        return response()->json(['message' => 'Marketplace settings saved.']);
    }
}
