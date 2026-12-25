<?php

namespace App\Ai\Tools;

use App\Support\Money;
use App\Support\ShippingCalculator;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

/** The shipping cost calculator of the website (read-only; searches are not logged). */
class ShippingCost implements Tool
{
    private const RESULTS = 6;

    public function description(): string
    {
        return 'Estimate the shipping cost of a parcel with the shop\'s rates, by weight and optionally its size. Sea freight priced by volume needs the size.';
    }

    public function schema(JsonSchema $schema): array
    {
        $options = ShippingCalculator::formOptions();
        $names = fn (Collection $list) => $list->pluck('name')->implode(', ');

        return [
            'weight_kg' => $schema->number()->description('Total weight in kg')->required(),
            'category' => $schema->string()->description('What is in the parcel, one of: '.$names($options['categories']))->required(),
            'content_type' => $schema->string()->description('One of: '.$names($options['contentTypes']).'. Blank: the usual one'),
            'from' => $schema->string()->description('Country it ships from, one of: '.$names($options['sources']).'. Blank: the usual one'),
            'to' => $schema->string()->description('Country it ships to, one of: '.$names($options['destinations']).'. Blank: the usual one'),
            'length_cm' => $schema->number()->description('Parcel length in cm'),
            'width_cm' => $schema->number()->description('Parcel width in cm'),
            'height_cm' => $schema->number()->description('Parcel height in cm'),
            'ship_only' => $schema->boolean()->description('true: the visitor bought the goods elsewhere and only needs shipping'),
        ];
    }

    public function handle(Request $request): string
    {
        $calculator = 'The calculator: '.route('shipping-calculator');
        $number = fn (string $key) => is_numeric($request[$key] ?? null) && $request[$key] > 0 ? min((float) $request[$key], 100000) : null;
        if (($weight = $number('weight_kg')) === null) {
            return 'Ask the visitor for the weight in kg.';
        }

        $options = ShippingCalculator::formOptions();
        $settings = ShippingCalculator::settings();
        $category = $this->named($options['categories'], $request['category'] ?? null);
        $from = $this->named($options['sources'], $request['from'] ?? null, $settings['shipping_calc_default_source_id']);
        $to = $this->named($options['destinations'], $request['to'] ?? null, $settings['shipping_calc_default_destination_id']);
        foreach (['category' => [$category, 'categories'], 'from' => [$from, 'sources'], 'to' => [$to, 'destinations']] as $name => [$found, $list]) {
            if ($found === null) {
                return $options[$list]->isEmpty() ? 'There are no shipping rates at the moment.' : "Unknown {$name}. Choose one of: ".$options[$list]->pluck('name')->implode(', ').". {$calculator}";
            }
        }
        $content = $this->named($options['contentTypes'], $request['content_type'] ?? null) ?? $options['contentTypes']->firstWhere('is_default', true) ?? $options['contentTypes']->first();

        $quotes = (new ShippingCalculator)->quote([
            'order_type' => filter_var($request['ship_only'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'ship_only' : 'buy_ship',
            'source_country_id' => $from['id'], 'destination_country_id' => $to['id'],
            'shipping_category_id' => $category['id'], 'shipping_content_type_id' => $content['id'] ?? null,
            'weight' => $weight, 'length' => $number('length_cm'), 'width' => $number('width_cm'), 'height' => $number('height_cm'),
        ]);
        if ($quotes->isEmpty()) {
            return "No rate fits this parcel (some need its size or have a weight limit). {$calculator}";
        }

        return "Estimate for {$weight} kg of {$category['name']}, {$from['name']} to {$to['name']}:\n"
            .$quotes->take(self::RESULTS)->map(fn ($quote) => "- {$quote['carrier']['name']}, {$quote['type_label']}: ".Money::format($quote['total'])
                .' for '.($quote['basis'] === 'per_cbm' ? "{$quote['cbm']} CBM" : "{$quote['chargeable_weight']} kg charged").($quote['transit_label'] ? ", {$quote['transit_label']}" : ''))->implode("\n")
            ."\n".$settings['shipping_calc_disclaimer']." {$calculator}";
    }

    /** The option with this name; without a name the default one, or the only one there is */
    private function named(Collection $options, mixed $name, ?string $default = null): mixed
    {
        $name = mb_strtolower(trim(is_string($name) ? $name : ''));
        if ($name === '') {
            return $options->firstWhere('id', (int) $default) ?? ($default !== null || $options->count() === 1 ? $options->first() : null);
        }

        return $options->first(fn ($option) => mb_strtolower($option['name']) === $name)
            ?? $options->first(fn ($option) => str_contains(mb_strtolower($option['name']), $name) || str_contains($name, mb_strtolower($option['name'])));
    }
}
