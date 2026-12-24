<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\CustomerGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class CustomerGroupResource extends Resource
{
    public static string $uri = 'wholesale/customer-groups';
    public static string $model = CustomerGroup::class;
    public static string $title = 'Customer Groups';
    public static string $singular = 'Customer group';
    public static string $subtitle = 'Groups of wholesale customers that share pricing';

    public function fields(): array
    {
        return [
            Field::text('name', 'Name')->required(),
            Field::number('discount_percent', 'Group discount (%)')->rules(['min:0', 'max:100'])->default(0),
            Field::boolean('is_active', 'Active')->default(true),
            Field::textarea('description', 'Description'),
            Field::many('users', 'Customers', fn () => User::orderBy('name')->get()
                ->mapWithKeys(fn ($user) => [$user->id => "{$user->name} ({$user->email})"])->all()),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('name', 'Name'),
            Column::make('discount_percent', 'Discount')->value(fn ($group) => rtrim(rtrim($group->discount_percent, '0'), '.') . '%'),
            Column::make('users_count', 'Customers'),
            Column::make('is_active', 'Active', 'boolean'),
        ];
    }

    public function query(): Builder
    {
        return parent::query()->withCount('users');
    }
}
