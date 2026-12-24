<?php

namespace App\Http\Controllers\Admin;

use App\Support\StoreSettings;

class StoreSettingController extends SettingsPageController
{
    protected function page(): array
    {
        return ['title' => 'Store rules', 'subtitle' => 'Payment, shipping, offers and loyalty rules the storefront, cart and checkout all follow.', 'endpoint' => '/admin/store-settings'];
    }

    protected function values(): array
    {
        return StoreSettings::all();
    }

    protected function saved(): void
    {
        StoreSettings::flush();
    }

    protected function sections(): array
    {
        return [
            'Payment & shipping' => [
                ['advance_percent', 'Advance payment (%)', 'number', ['required', 'numeric', 'min:0', 'max:100'], 'Paid at checkout; the rest is paid on delivery'],
                ['shipping_air_rate', 'Air shipping rate', 'text', ['required', 'string', 'max:100'], 'e.g. ৳750 / ৳1150 per kg'],
                ['shipping_air_time', 'Air delivery time', 'text', ['required', 'string', 'max:100']],
                ['shipping_sea_rate', 'Sea shipping rate', 'text', ['required', 'string', 'max:100']],
                ['shipping_sea_time', 'Sea delivery time', 'text', ['required', 'string', 'max:100']],
                ['customs_note', 'Customs & duty note', 'text', ['nullable', 'string', 'max:255']],
                ['weight_note', 'Weight disclaimer', 'textarea', ['nullable', 'string', 'max:1000'], 'Shown under the product weight'],
                ['min_order_quantity', 'Minimum order quantity', 'number', ['required', 'integer', 'min:1']],
                ['prices_include_tax', 'Prices include tax', 'boolean', ['boolean'], 'On: the default tax from Marketing → Taxes is part of your prices. Off: it is added at checkout. Either way it is posted to VAT Payable, not Sales'],
            ],
            'Store offer' => [
                ['offer_enabled', 'Offer is on', 'boolean', ['boolean']],
                ['offer_percent', 'Discount (%)', 'number', ['required', 'numeric', 'min:0', 'max:100'], 'Taken off every product except flash-sale items'],
                ['offer_title', 'Title', 'text', ['required', 'string', 'max:100']],
                ['offer_note', 'Note', 'text', ['nullable', 'string', 'max:255']],
                ['offer_ends_at', 'Ends at', 'datetime', ['nullable', 'date'], 'Leave empty to run until switched off. Product pages count down to it.'],
            ],
            'VIP programme' => [
                ['vip_enabled', 'Show VIP programme', 'boolean', ['boolean']],
                ['vip_title', 'Title', 'text', ['required', 'string', 'max:100']],
                ['vip_threshold', 'Monthly spend to qualify (৳)', 'number', ['required', 'numeric', 'min:0']],
                ['vip_description', 'Description', 'textarea', ['nullable', 'string', 'max:1000']],
                ['vip_perks', 'Benefits', 'textarea', ['nullable', 'string', 'max:2000'], 'One per line'],
            ],
            'Loyalty points' => [
                ['points_per_100', 'Points per ৳100 spent', 'number', ['required', 'numeric', 'min:0', 'max:1000'], 'Added when an order is delivered. A change applies to orders delivered from now on'],
                ['points_vip_multiplier', 'VIP points multiplier', 'number', ['required', 'numeric', 'min:1', 'max:100'], 'e.g. 2 gives double points to customers who reached the VIP monthly spend in the month before they ordered. 1 gives everyone the same'],
                ['points_redeem_enabled', 'Customers can pay with points', 'boolean', ['boolean'], 'Signed-in customers can use points as a discount at checkout, on this site and the retail site'],
                ['points_value', 'Value of one point (৳)', 'number', ['required', 'numeric', 'min:0.01', 'max:1000']],
                ['points_min_redeem', 'Points needed before they can be used', 'number', ['required', 'integer', 'min:1']],
                ['points_max_percent', 'Most of an order that points can pay (%)', 'number', ['required', 'numeric', 'min:1', 'max:100'], 'Of the products, after other discounts'],
            ],
            'Account manager' => [
                ['manager_name', 'Name', 'text', ['nullable', 'string', 'max:100'], 'Shown on every customer dashboard. Leave empty to hide.'],
                ['manager_phone', 'Phone', 'text', ['nullable', 'string', 'max:30']],
                ['manager_message', 'Greeting', 'textarea', ['nullable', 'string', 'max:500'], 'Also the first message in customer chat'],
            ],
            'Contact' => [
                ['contact_hours', 'Working hours', 'textarea', ['nullable', 'string', 'max:255'], 'Shown on the contact page'],
            ],
        ];
    }
}
