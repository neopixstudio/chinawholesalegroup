<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\WholesalePricingRule;
use Illuminate\Database\Eloquent\Builder;

class PricingRuleResource extends Resource
{
    public static string $uri = 'wholesale/pricing-rules';
    public static string $model = WholesalePricingRule::class;
    public static string $title = 'Pricing Rules';
    public static string $singular = 'Pricing rule';
    public static string $subtitle = 'Quantity-based discounts for a group, category or product. Leave a scope empty to apply to all.';

    public const TYPES = ['percent' => 'Percentage (%)', 'fixed' => 'Fixed amount off per unit (৳)'];

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required()->wide(),
            Field::belongsTo('customer_group_id', 'Customer group', Options::customerGroups()),
            Field::belongsTo('category_id', 'Category', Options::categories()),
            Field::belongsTo('product_id', 'Product', Options::products()),
            Field::number('min_quantity', 'Minimum quantity')->required()->rules(['integer', 'min:1'])->default(1),
            Field::select('discount_type', 'Discount type', self::TYPES)->required()->default('percent'),
            Field::number('discount_value', 'Discount value')->required()->rules(['min:0']),
            Field::number('priority', 'Priority')->default(0)->help('Higher priority rules win'),
            Field::boolean('is_active', 'Active')->default(true),
            Field::datetime('starts_at', 'Starts at'),
            Field::datetime('ends_at', 'Ends at')->rules(['after_or_equal:starts_at']),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('scope', 'Applies to')->value(fn ($rule) => collect([
                $rule->customerGroup?->name,
                $rule->category?->name,
                $rule->product?->title,
            ])->filter()->implode(' · ') ?: 'Everyone, all products'),
            Column::make('min_quantity', 'Min qty'),
            Column::make('discount', 'Discount')->value(fn ($rule) => $rule->discount_type === 'percent'
                ? rtrim(rtrim($rule->discount_value, '0'), '.') . '%'
                : '৳' . number_format($rule->discount_value) . ' / unit'),
            Column::make('priority', 'Priority'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()->with(['customerGroup:id,name', 'category:id,name', 'product:id,title'])->orderByDesc('priority')->latest('id');
    }
}
