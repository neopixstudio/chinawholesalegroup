<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\FlashSale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class FlashSaleResource extends Resource
{
    public static string $uri = 'flash-sales';
    public static string $model = FlashSale::class;
    public static string $title = 'Flash Sales';
    public static string $singular = 'Flash sale';
    public static string $subtitle = 'Time-limited sale prices on selected products';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::boolean('is_active', 'Active')->default(true),
            Field::datetime('starts_at', 'Starts at')->required(),
            Field::datetime('ends_at', 'Ends at')->required()->rules(['after:starts_at']),
            Field::repeater('items', 'Products', [
                Field::belongsTo('product_id', 'Product', Options::products())->required(),
                Field::money('price', 'Sale price')->required(),
                Field::number('quantity', 'Quantity'),
            ]),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'items.*.product_id' => ['required', 'distinct', 'exists:products,id,deleted_at,NULL'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.quantity' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        unset($data['items']);
        parent::fill($model, $data, $request);
    }

    public function afterSave(Model $model, array $data): void
    {
        $model->products()->sync(collect($data['items'] ?? [])->mapWithKeys(fn ($item) => [
            $item['product_id'] => ['price' => $item['price'], 'quantity' => $item['quantity'] ?? 0],
        ])->all());
    }

    public function formValues(Model $model): array
    {
        return [
            ...parent::formValues($model),
            'items' => $model->products->map(fn ($product) => [
                'product_id' => $product->id,
                'price' => $product->pivot->price,
                'quantity' => $product->pivot->quantity,
            ])->all(),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('starts_at', 'Starts', 'datetime'),
            Column::make('ends_at', 'Ends', 'datetime'),
            Column::make('products_count', 'Products')->value(fn ($sale) => $sale->products->count()),
            Column::make('status', 'Status', 'badge'),
        ];
    }

    public function query(): Builder
    {
        return parent::query()->with('products:id,title');
    }
}
