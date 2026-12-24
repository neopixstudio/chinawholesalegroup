<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SupplierResource extends Resource
{
    public static string $uri = 'inventory/suppliers';
    public static string $model = Supplier::class;
    public static string $title = 'Suppliers';
    public static string $singular = 'Supplier';
    public static string $subtitle = 'Factories and wholesalers you buy stock from, and what you owe each of them.';
    public static array $search = ['name', 'contact_person', 'email', 'phone'];

    public function fields(): array
    {
        return [
            Field::text('name', 'Company name')->required(),
            Field::text('contact_person', 'Contact person'),
            Field::email('email', 'Email'),
            Field::text('phone', 'Phone / WeChat'),
            Field::text('country', 'Country')->default('China'),
            Field::boolean('is_active', 'Active')->default(true),
            Field::textarea('address', 'Address'),
            Field::textarea('notes', 'Notes'),
        ];
    }

    public function deletable(Model $model): bool
    {
        return ! $model->purchaseOrders()->exists() && ! $model->payments()->exists();
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Supplier'),
            Column::make('contact_person', 'Contact'),
            Column::make('phone', 'Phone'),
            Column::make('purchase_orders_count', 'Orders', 'number'),
            Column::make('purchased', 'Received', 'money')->value(fn ($supplier) => (float) $supplier->purchased),
            Column::make('paid', 'Paid', 'money')->value(fn ($supplier) => (float) $supplier->paid),
            Column::make('balance', 'Owed', 'money')->value(fn ($supplier) => round($supplier->balance(), 2)),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return static::$model::query()
            ->withCount('purchaseOrders')
            ->withSum(['purchaseOrders as purchased' => fn ($q) => $q->where('status', 'received')], 'total_base')
            ->withSum('payments as paid', 'amount')
            ->orderBy('name');
    }
}
