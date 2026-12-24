<?php

namespace App\Reports\Types;

use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Support\CartReminders;

class AbandonedCartsReport extends Report
{
    public static string $slug = 'abandoned-carts';
    public static string $title = 'Abandoned Carts';
    public static string $description = 'Customers with items left in their cart, and what those carts are worth.';
    public static bool $dateRange = false;

    public const AGES = ['1' => 'Idle 1+ day', '3' => 'Idle 3+ days', '7' => 'Idle 7+ days', '30' => 'Idle 30+ days'];

    public function filters(): array
    {
        return ['idle' => ['Any age', self::AGES]];
    }

    public function build(ReportContext $context): array
    {
        $rows = User::whereHas('cartItems')
            ->with(['cartItems.product:id,title,base_price', 'cartItems.variant:id,price', 'lastCartReminder'])
            ->withMax('cartItems', 'updated_at')
            ->get(['id', 'name', 'email', 'phone'])
            ->map(function ($user) {
                $value = $user->cartItems->sum(fn ($item) => ($item->variant?->price ?? $item->product?->base_price ?? 0) * $item->quantity);

                return [
                    'id' => $user->id,
                    'customer' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'products' => $user->cartItems->map(fn ($item) => $item->product?->title)->filter()->implode(', '),
                    'items' => (int) $user->cartItems->sum('quantity'),
                    'value' => (float) $value,
                    'last_activity' => \Illuminate\Support\Carbon::parse($user->cart_items_max_updated_at)->format('Y-m-d H:i'),
                    'idle_days' => (int) \Illuminate\Support\Carbon::parse($user->cart_items_max_updated_at)->diffInDays(now()),
                    'last_reminder' => $user->lastCartReminder?->summary(),
                ];
            })
            ->when($context->filter('idle'), fn ($rows, $days) => $rows->where('idle_days', '>=', (int) $days))
            ->sortByDesc('value')
            ->values();

        return [
            'summary' => [
                self::tile('Carts', $rows->count()),
                self::tile('Items in carts', (int) $rows->sum('items')),
                self::tile('Cart value', (float) $rows->sum('value'), 'money'),
                self::tile('Average cart', $rows->count() ? $rows->sum('value') / $rows->count() : 0, 'money'),
            ],
            'chart' => null,
            'tables' => [[
                'title' => 'Carts',
                'columns' => [
                    self::column('customer', 'Customer'),
                    self::column('email', 'Email'),
                    self::column('phone', 'Phone'),
                    self::column('products', 'Products'),
                    self::column('items', 'Items', 'number'),
                    self::column('value', 'Cart value', 'money'),
                    self::column('last_activity', 'Last activity', 'date'),
                    self::column('idle_days', 'Idle days', 'number'),
                    self::column('last_reminder', 'Last reminder'),
                ],
                'rows' => $rows,
                // Lets staff pick rows and remind those customers.
                'reminders' => CartReminders::options(),
            ]],
        ];
    }
}
