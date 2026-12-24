<?php

namespace App\Admin\Resources;

use App\Models\Account;
use App\Models\Category;
use App\Models\Country;
use App\Models\CustomerGroup;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Seller;
use App\Models\SpecGroup;
use App\Models\State;
use App\Models\Supplier;
use App\Models\Warehouse;
use Closure;

/** Shared option lists for select fields, loaded lazily. */
class Options
{
    public static function products(): Closure
    {
        return fn () => Product::orderBy('title')->pluck('title', 'id')->all();
    }

    public static function categories(): Closure
    {
        return fn () => Category::orderBy('name')->pluck('name', 'id')->all();
    }

    public static function customerGroups(): Closure
    {
        return fn () => CustomerGroup::orderBy('name')->pluck('name', 'id')->all();
    }

    public static function sellers(): Closure
    {
        return fn () => Seller::orderBy('store_name')->get()
            ->mapWithKeys(fn ($seller) => [$seller->id => "{$seller->store_name} ({$seller->name})"])->all();
    }

    public static function specGroups(): Closure
    {
        return fn () => SpecGroup::orderBy('name')->pluck('name', 'id')->all();
    }

    public static function countries(): Closure
    {
        return fn () => Country::orderBy('name')->pluck('name', 'id')->all();
    }

    public static function states(): Closure
    {
        return fn () => State::with('country')->orderBy('name')->get()
            ->mapWithKeys(fn ($state) => [$state->id => "{$state->name}, {$state->country->name}"])->all();
    }

    public static function paymentChannels(): Closure
    {
        return fn () => PaymentMethod::orderBy('sort_order')->pluck('name', 'code')->all();
    }

    /** Active accounts as "code · name", optionally of the given types only. */
    public static function accounts(array $types = []): Closure
    {
        return fn () => Account::where('is_active', true)->when($types, fn ($q) => $q->whereIn('type', $types))->orderBy('code')->get()
            ->mapWithKeys(fn ($account) => [$account->id => $account->label()])->all();
    }

    /** Accounts money can be paid from: cash, bank and wallets. */
    public static function moneyAccounts(): Closure
    {
        return fn () => Account::where('is_active', true)->where('type', 'asset')->where('code', 'like', '10%')->orderBy('code')->get()
            ->mapWithKeys(fn ($account) => [$account->id => $account->label()])->all();
    }

    public static function warehouses(): Closure
    {
        return fn () => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function suppliers(): Closure
    {
        return fn () => Supplier::orderBy('name')->pluck('name', 'id')->all();
    }

    public static function stockItems(): Closure
    {
        return fn () => \App\Inventory\StockItem::options();
    }

    public const FIELD_TYPES = [
        'text' => 'Text',
        'textarea' => 'Textarea',
        'select' => 'Dropdown',
        'radio' => 'Radio',
        'checkbox' => 'Checkbox',
    ];
}
