<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\ShippingCarrier;
use App\Models\ShippingCategory;
use App\Models\ShippingContentType;
use App\Models\ShippingRate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample shipping calculator data: China → Bangladesh air cargo with weight
 * slabs and a per-CBM sea freight rate. Safe to run more than once.
 *
 *   php artisan db:seed --class=ShippingCalculatorSeeder
 */
class ShippingCalculatorSeeder extends Seeder
{
    public function run(): void
    {
        $china = Country::firstOrCreate(['code' => 'CN'], ['name' => 'China', 'phone_code' => '+86', 'is_active' => true]);
        $bangladesh = Country::firstOrCreate(['code' => 'BD'], ['name' => 'Bangladesh', 'phone_code' => '+880', 'is_active' => true]);

        $categories = collect(['Bags', 'Shoes', 'Clothing', 'Watches', 'Calculator', 'Electronics', 'Mobile Accessories', 'Toys', 'Cosmetics', 'Home & Kitchen'])
            ->mapWithKeys(fn ($name, $i) => [$name => ShippingCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => $i])]);

        $regular = ShippingContentType::firstOrCreate(['name' => 'Regular'], ['description' => 'Non Battery & Liquid', 'is_default' => true]);
        $battery = ShippingContentType::firstOrCreate(['name' => 'Battery'], ['description' => 'Contains built-in or loose batteries']);

        $air = ShippingCarrier::firstOrCreate(['code' => 'GAC'], ['name' => 'Global Air Cargo', 'sort_order' => 1]);
        $sea = ShippingCarrier::firstOrCreate(['code' => 'OSF'], ['name' => 'Ocean Sea Freight', 'sort_order' => 2]);

        $steps = [
            ['title' => 'Seller', 'subtitle' => 'Source'],
            ['title' => 'China Warehouse', 'subtitle' => 'Receive & Ready to Ship'],
            ['title' => 'Destination Warehouse', 'subtitle' => 'Pay & Delivery Request'],
            ['title' => 'Doorstep Delivery', 'subtitle' => 'Pay Courier Fee & Complete'],
        ];
        $route = [
            'source_country_id' => $china->id,
            'destination_country_id' => $bangladesh->id,
            'origin_hub' => 'Guangzhou Warehouse, CN',
            'destination_hub' => 'Dhaka Warehouse, BD',
            'steps' => $steps,
            'process_title' => 'Delivery steps from start to finish',
            'process_description' => 'Your goods arrive at our China warehouse first, are prepared for shipment and cleared through customs, then reach our Dhaka warehouse. They are weighed there and the shipping cost is updated before you pay and request home delivery.',
        ];

        $regularAir = ShippingRate::updateOrCreate(['name' => 'Sample: CN → BD air, regular'], $route + [
            'shipping_carrier_id' => $air->id,
            'shipping_mode' => 'cargo',
            'shipping_type' => 'air',
            'shipping_content_type_id' => $regular->id,
            'rate_basis' => 'per_kg',
            'base_price' => 1100,
            'slabs' => [
                ['min' => 0.1, 'max' => 5, 'price' => 1180],
                ['min' => 5.1, 'max' => 20, 'price' => 1160],
                ['min' => 20.1, 'max' => 50, 'price' => 1140],
                ['min' => 50.1, 'max' => 100, 'price' => 1120],
                ['min' => 100.1, 'max' => 500, 'price' => 1120],
                ['min' => 500.1, 'max' => 10000, 'price' => 1100],
            ],
            'min_weight' => 0.1,
            'weight_step' => 0.1,
            'volumetric_divisor' => 6000,
            'transit_days_min' => 10,
            'transit_days_max' => 15,
        ]);

        ShippingRate::updateOrCreate(['name' => 'Sample: CN → BD air, battery'], $route + [
            'shipping_carrier_id' => $air->id,
            'shipping_mode' => 'cargo',
            'shipping_type' => 'air',
            'shipping_content_type_id' => $battery->id,
            'rate_basis' => 'per_kg',
            'base_price' => 1350,
            'slabs' => [
                ['min' => 0.1, 'max' => 10, 'price' => 1450],
                ['min' => 10.1, 'max' => 100, 'price' => 1400],
            ],
            'min_weight' => 0.5,
            'weight_step' => 0.5,
            'volumetric_divisor' => 6000,
            'transit_days_min' => 12,
            'transit_days_max' => 18,
        ])->categories()->sync([$categories['Electronics']->id, $categories['Mobile Accessories']->id, $categories['Watches']->id, $categories['Calculator']->id, $categories['Toys']->id]);

        ShippingRate::updateOrCreate(['name' => 'Sample: CN → BD sea freight'], $route + [
            'shipping_carrier_id' => $sea->id,
            'shipping_mode' => 'cargo',
            'shipping_type' => 'sea',
            'shipping_content_type_id' => null,
            'rate_basis' => 'per_cbm',
            'base_price' => 32000,
            'slabs' => [
                ['min' => 0, 'max' => 1, 'price' => 35000],
                ['min' => 1, 'max' => 5, 'price' => 32000],
                ['min' => 5, 'max' => null, 'price' => 29000],
            ],
            'min_charge' => 5000,
            'transit_days_min' => 35,
            'transit_days_max' => 45,
        ]);

        $regularAir->categories()->sync([]);
    }
}
