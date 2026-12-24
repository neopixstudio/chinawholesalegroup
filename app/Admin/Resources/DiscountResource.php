<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Discount;
use Illuminate\Database\Eloquent\Model;

class DiscountResource extends Resource
{
    public static string $uri = 'discounts';
    public static string $model = Discount::class;
    public static string $title = 'Discounts';
    public static string $singular = 'Discount';
    public static string $subtitle = 'Coupon codes customers can apply at checkout';
    public static array $search = ['title', 'code'];

    public const TYPES = ['percent' => 'Percentage (%)', 'fixed' => 'Fixed amount (৳)', 'free_shipping' => 'Free shipping'];

    public function fields(): array
    {
        return [
            Field::text('title', 'Title')->required(),
            Field::text('code', 'Coupon code')->required()->rules(['alpha_dash']),
            Field::select('discount_type', 'Type', self::TYPES)->required()->default('percent'),
            Field::number('value', 'Value')->required()->rules(['min:0'])->default(0),
            Field::money('min_order_amount', 'Minimum order amount'),
            Field::number('usage_limit', 'Usage limit')->rules(['integer', 'min:1'])->help('Leave empty for unlimited'),
            Field::number('per_customer_limit', 'Uses per customer')->rules(['integer', 'min:1'])->help('How many orders one customer can place with this code. Leave empty for no limit.'),
            Field::datetime('starts_at', 'Starts at'),
            Field::datetime('ends_at', 'Ends at')->rules(['after_or_equal:starts_at']),
            Field::boolean('is_active', 'Active')->default(true),
        ];
    }

    public function rules(?Model $model): array
    {
        $rules = ['code' => ['required', 'alpha_dash', 'max:255', 'unique:discounts,code,' . $model?->id]];

        if (request()->has('data') && (json_decode(request('data'), true)['discount_type'] ?? null) === 'percent') {
            $rules['value'] = ['required', 'numeric', 'min:0', 'max:100'];
        }

        return $rules;
    }

    public function columns(): array
    {
        return [
            Column::make('code', 'Code', 'code'),
            Column::make('title', 'Title'),
            Column::make('value', 'Discount')->value(fn ($discount) => match ($discount->discount_type) {
                'percent' => rtrim(rtrim($discount->value, '0'), '.') . '%',
                'fixed' => '৳' . number_format($discount->value),
                default => 'Free shipping',
            }),
            Column::make('used', 'Used')->value(fn ($discount) => $discount->used_count . ' / ' . ($discount->usage_limit ?? '∞')),
            Column::make('ends_at', 'Expires', 'datetime'),
            Column::make('status', 'Status', 'badge'),
        ];
    }
}
