<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Resource;
use App\Models\ShippingQuote;
use App\Models\ShippingRate;
use Illuminate\Database\Eloquent\Builder;

/** Read-only log of calculator searches: what shoppers want to ship, and where rates are missing. */
class ShippingQuoteResource extends Resource
{
    public static string $uri = 'shipping/quotes';

    public static string $model = ShippingQuote::class;

    public static string $title = 'Calculator Searches';

    public static string $singular = 'Search';

    public static string $subtitle = 'Every quote shoppers ran. Searches with no results show routes or categories that need a rate.';

    public static array $search = ['postal_code', 'ip_address'];

    public static bool $canCreate = false;

    public static bool $canEdit = false;

    public function fields(): array
    {
        return [];
    }

    public function filters(): array
    {
        return [
            'order_type' => ['Order type', collect(ShippingRate::ORDER_TYPES)->except('any')->all()],
            'results' => ['Results', ['none' => 'No rates found', 'some' => 'Rates found']],
        ];
    }

    public function applyFilter(Builder $query, string $name, string $value): void
    {
        if ($name === 'results') {
            $value === 'none' ? $query->where('results_count', 0) : $query->where('results_count', '>', 0);

            return;
        }

        parent::applyFilter($query, $name, $value);
    }

    public function columns(): array
    {
        return [
            Column::make('created_at', 'When', 'datetime'),
            Column::make('route', 'Route')->value(fn ($q) => ($q->sourceCountry?->name ?? '?').' → '.($q->destinationCountry?->name ?? '?').($q->postal_code ? " ({$q->postal_code})" : '')),
            Column::make('parcel', 'Parcel')->value(fn ($q) => collect([
                $q->category?->name,
                $q->contentType?->name,
                rtrim(rtrim((string) $q->weight, '0'), '.').' kg',
                $q->length ? (float) $q->length.'×'.(float) $q->width.'×'.(float) $q->height.' cm' : null,
            ])->filter()->implode(' · ')),
            Column::make('order_type', 'Order type')->value(fn ($q) => ShippingRate::ORDER_TYPES[$q->order_type] ?? $q->order_type),
            Column::make('results_count', 'Rates found', 'number'),
            Column::make('lowest_total', 'Lowest')->value(fn ($q) => $q->lowest_total !== null ? '৳'.number_format((float) $q->lowest_total, 2) : '—'),
            Column::make('customer', 'Customer')->value(fn ($q) => $q->user?->name ?? 'Guest'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()
            ->with(['user:id,name', 'sourceCountry:id,name', 'destinationCountry:id,name', 'category:id,name', 'contentType:id,name'])
            ->latest('id');
    }
}
