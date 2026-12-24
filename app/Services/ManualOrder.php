<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Pricing;
use App\Support\ProductOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Orders staff enter for a customer. Prices, stock and tax follow the same
 * rules as checkout, so the customer pays what the website would charge;
 * only the delivery charge and an extra discount are set by hand.
 */
class ManualOrder
{
    /**
     * Prices the lines as they stand now.
     *
     * @param  array<string, mixed>  $data  validated by OrderController
     * @return array{lines: list<array<string, mixed>>, summary: array<string, mixed>}
     */
    public static function quote(array $data, ?User $customer): array
    {
        $lines = self::lines($data['items'], $customer);
        $withOffer = (bool) ($data['apply_offer'] ?? true);
        $before = Pricing::summary($lines, withOffer: $withOffer);
        $afterOffer = round($before['product_total'] - $before['offer_discount'], 2);

        $value = (float) ($data['discount_value'] ?? 0);
        $discount = ($data['discount_type'] ?? 'fixed') === 'percent' ? round($afterOffer * $value / 100, 2) : round($value, 2);
        if ($discount > $afterOffer) {
            throw ValidationException::withMessages(['discount_value' => 'The discount is more than the products cost.']);
        }

        return [
            'lines' => $lines,
            'summary' => Pricing::summary($lines, withOffer: $withOffer, manualDiscount: $discount, deliveryFee: (float) ($data['delivery_fee'] ?? 0)),
        ];
    }

    /** @param  array<string, mixed>  $data  validated by OrderController */
    public static function place(array $data, Admin $staff): Order
    {
        return DB::transaction(function () use ($data, $staff) {
            $customer = empty($data['customer_id']) ? null : User::findOrFail($data['customer_id']);
            ['lines' => $lines, 'summary' => $summary] = self::quote($data, $customer);

            foreach (CartService::shortages($lines) as ['line' => $line, 'available' => $available]) {
                $errors["items.{$line['index']}"] = $available > 0
                    ? "Only {$available} of {$line['title']} left in stock."
                    : "{$line['title']} is out of stock.";
            }
            if (isset($errors)) {
                throw ValidationException::withMessages($errors);
            }

            // The customer has been told a total: never save a different one unseen.
            if (abs($summary['final_price'] - (float) $data['expected_total']) > 0.009) {
                throw ValidationException::withMessages(['expected_total' => 'Prices have changed: the total is now ৳'.number_format($summary['final_price'], 2).'. Check it with the customer, then create the order again.']);
            }

            $customer ??= User::create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
            ]);
            // Keep what the customer saved themselves; only fill in what is missing.
            $customer->update(array_filter([
                'phone' => $customer->phone ? null : $data['phone'],
                'district' => $customer->address ? null : ($data['district'] ?? null),
                'city' => $customer->address ? null : ($data['city'] ?? null),
                'address' => $customer->address ? null : $data['address'],
            ]));

            $order = Order::create([
                'user_id' => $customer->id,
                'created_by' => $staff->id,
                'source' => $data['source'],
                'order_number' => Order::newNumber(),
                'customer_name' => $data['name'],
                'customer_email' => $customer->email,
                'customer_phone' => $data['phone'],
                'shipping_address' => $data['address'],
                'district' => $data['district'] ?? null,
                'city' => $data['city'] ?? null,
                'notes' => $data['notes'] ?? null,
                'shipping_method' => $data['shipping_method'],
                'payment_method' => $data['payment_method'],
                'subtotal' => $summary['product_total'],
                'offer_discount' => $summary['offer_discount'],
                'manual_discount' => $summary['manual_discount'],
                'tax_total' => $summary['tax_total'],
                'tax_included' => $summary['tax_included'],
                'tax_name' => $summary['tax_name'],
                'tax_percent' => $summary['tax_name'] ? $summary['tax_percent'] : null,
                'delivery_fee' => $summary['delivery_fee'],
                'total_price' => $summary['final_price'],
                'pay_now_amount' => $summary['pay_now'],
                'pay_on_delivery_amount' => $summary['pay_on_delivery'],
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['variant_id'],
                    'options' => $line['options'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'subtotal' => $line['subtotal'],
                ]);

                if (! Pricing::claimFlashPrice($line)) {
                    throw ValidationException::withMessages(["items.{$line['index']}" => "Not enough of {$line['title']} left at the flash sale price. Lower the quantity."]);
                }
            }

            Product::refreshSoldFor(array_column($lines, 'product_id'));

            return $order;
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function lines(array $items, ?User $customer): array
    {
        $products = Product::with(['variants', 'options'])->findMany(array_column($items, 'product_id'))->keyBy('id');
        $lines = [];

        foreach (array_values($items) as $index => $item) {
            $product = $products->get($item['product_id']);
            if (! $product || ! $product->is_active) {
                throw ValidationException::withMessages(["items.{$index}" => 'This product is no longer on sale. Remove it from the order.']);
            }

            $variant = empty($item['variant_id']) ? null : $product->variants->firstWhere('id', (int) $item['variant_id']);
            if (! $variant && (! empty($item['variant_id']) || $product->variants->isNotEmpty())) {
                throw ValidationException::withMessages(["items.{$index}" => "Choose a variant of {$product->title}."]);
            }

            try {
                $options = ProductOptions::resolve($product, $item['options'] ?? []);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages(["items.{$index}" => collect($e->errors())->flatten()->first()]);
            }

            $quantity = (int) $item['quantity'];
            $price = Pricing::unitPrice($product, $variant, $quantity, $customer);
            $unitPrice = round($price['price'] + ProductOptions::extra($options, $price['price']), 2);

            $lines[] = [
                'index' => $index,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'title' => $product->title.($variant ? " ({$variant->name})" : ''),
                'options' => $options ?: null,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'regular_price' => round($price['regular'] + ProductOptions::extra($options, $price['regular']), 2),
                'price_source' => $price['source'],
                'subtotal' => round($unitPrice * $quantity, 2),
            ];
        }

        return $lines;
    }
}
