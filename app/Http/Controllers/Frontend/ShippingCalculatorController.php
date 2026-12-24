<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ShippingQuote;
use App\Support\ShippingCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShippingCalculatorController extends Controller
{
    public function index(): View
    {
        abort_unless(ShippingCalculator::enabled(), 404);

        $settings = ShippingCalculator::settings();
        $options = ShippingCalculator::formOptions();

        $pick = fn ($list, $preferred) => $list->firstWhere('id', (int) $preferred)['id'] ?? $list->first()['id'] ?? null;

        return view('frontend.shipping-calculator', [
            'settings' => $settings,
            'options' => $options,
            'defaults' => [
                'order_type' => 'buy_ship',
                'source_country_id' => $pick($options['sources'], $settings['shipping_calc_default_source_id']),
                'destination_country_id' => $pick($options['destinations'], $settings['shipping_calc_default_destination_id']),
                'shipping_content_type_id' => $options['contentTypes']->firstWhere('is_default', true)?->id ?? $options['contentTypes']->first()?->id,
            ],
        ]);
    }

    public function quote(Request $request, ShippingCalculator $calculator): JsonResponse
    {
        abort_unless(ShippingCalculator::enabled(), 404);

        $data = $request->validate([
            'order_type' => ['required', Rule::in(['buy_ship', 'ship_only'])],
            'source_country_id' => ['required', 'integer', 'exists:countries,id'],
            'destination_country_id' => ['required', 'integer', 'exists:countries,id'],
            'postal_code' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9\- ]+$/'],
            'shipping_category_id' => ['required', 'integer', Rule::exists('shipping_categories', 'id')->where('is_active', true)],
            'shipping_content_type_id' => ['nullable', 'integer', Rule::exists('shipping_content_types', 'id')->where('is_active', true)],
            'weight' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'length' => ['nullable', 'numeric', 'gt:0', 'max:10000', 'required_with:width,height'],
            'width' => ['nullable', 'numeric', 'gt:0', 'max:10000', 'required_with:length,height'],
            'height' => ['nullable', 'numeric', 'gt:0', 'max:10000', 'required_with:length,width'],
        ], [
            'shipping_category_id.required' => 'Choose a product category.',
            'weight.gt' => 'Enter a weight above zero.',
            'postal_code.regex' => 'Postal codes may only contain letters, numbers, spaces and dashes.',
        ]);

        $results = $calculator->quote($data);

        if (ShippingCalculator::settings()['shipping_calc_log_quotes'] === '1') {
            ShippingQuote::create([
                ...collect($data)->only(['order_type', 'source_country_id', 'destination_country_id', 'postal_code', 'shipping_category_id', 'shipping_content_type_id', 'weight', 'length', 'width', 'height'])->all(),
                'user_id' => $request->user()?->id,
                'results_count' => $results->count(),
                'lowest_total' => $results->min('total'),
                'ip_address' => $request->ip(),
            ]);
        }

        return response()->json(['results' => $results]);
    }
}
