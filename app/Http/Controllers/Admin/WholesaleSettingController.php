<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerGroup;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WholesaleSettingController extends Controller
{
    public const DEFAULTS = [
        'wholesale_enabled' => '1',
        'wholesale_require_approval' => '1',
        'wholesale_hide_prices_for_guests' => '0',
        'wholesale_default_group_id' => '',
        'wholesale_min_order_amount' => '0',
        'wholesale_min_order_quantity' => '1',
        'wholesale_application_note' => '',
    ];

    public function index()
    {
        $saved = Setting::whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key')->all();

        return Inertia::render('admin/wholesale/Settings', [
            'settings' => array_merge(self::DEFAULTS, $saved),
            'groups' => CustomerGroup::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'wholesale_enabled' => ['required', 'boolean'],
            'wholesale_require_approval' => ['required', 'boolean'],
            'wholesale_hide_prices_for_guests' => ['required', 'boolean'],
            'wholesale_default_group_id' => ['nullable', 'exists:customer_groups,id'],
            'wholesale_min_order_amount' => ['required', 'numeric', 'min:0'],
            'wholesale_min_order_quantity' => ['required', 'integer', 'min:1'],
            'wholesale_application_note' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, is_bool($value) ? (int) $value : ($value ?? ''));
        }

        return response()->json(['message' => 'Wholesale settings saved.']);
    }
}
