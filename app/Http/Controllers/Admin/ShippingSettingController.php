<?php

namespace App\Http\Controllers\Admin;

use App\Models\Country;
use App\Models\Setting;
use App\Support\ShippingCalculator;

/**
 * Admin → Shipping → Calculator settings: page copy, defaults and where the
 * "Let's Order" button goes.
 */
class ShippingSettingController extends SettingsPageController
{
    protected function page(): array
    {
        return [
            'title' => 'Calculator settings',
            'subtitle' => 'The public shipping cost calculator at '.route('shipping-calculator').'. Prices come from Shipping → Shipping rates.',
            'endpoint' => '/admin/shipping/settings',
        ];
    }

    protected function values(): array
    {
        return array_merge(
            ShippingCalculator::SETTINGS,
            array_filter(Setting::whereIn('key', array_keys(ShippingCalculator::SETTINGS))->pluck('value', 'key')->all(), fn ($v) => $v !== null),
        );
    }

    protected function sections(): array
    {
        $countries = ['' => 'None'] + Country::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
        $countryRule = ['nullable', 'integer', 'exists:countries,id'];

        return [
            'Page' => [
                ['shipping_calc_enabled', 'Show the calculator', 'boolean', ['boolean'], 'When off, the calculator page returns "not found".'],
                ['shipping_calc_title', 'Page title', 'text', ['required', 'string', 'max:120']],
                ['shipping_calc_intro', 'Introduction', 'textarea', ['nullable', 'string', 'max:1000'], 'Shown under the title and used as the page description for search engines.'],
                ['shipping_calc_disclaimer', 'Disclaimer', 'textarea', ['nullable', 'string', 'max:1000'], 'Shown under the results.'],
            ],
            'Defaults' => [
                ['shipping_calc_default_source_id', 'Default "From" country', 'select', $countryRule, 'Pre-selected source country.', $countries],
                ['shipping_calc_default_destination_id', 'Default "To" country', 'select', $countryRule, 'Pre-selected destination country.', $countries],
            ],
            'Ordering' => [
                ['shipping_calc_buy_ship_url', '"Let\'s Order" link — Buy and Ship For Me', 'text', ['required', 'string', 'max:255'], 'e.g. /products'],
                ['shipping_calc_ship_only_url', '"Let\'s Order" link — Only Ship For Me', 'text', ['required', 'string', 'max:255'], 'e.g. /contact or a ship-for-me request page'],
            ],
            'Analytics' => [
                ['shipping_calc_log_quotes', 'Log calculator searches', 'boolean', ['boolean'], 'Saves each search under Shipping → Calculator searches so you can spot routes and categories without rates.'],
            ],
        ];
    }
}
