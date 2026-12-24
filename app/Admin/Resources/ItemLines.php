<?php

namespace App\Admin\Resources;

use App\Inventory\StockItem;

/** Shared handling for documents with a list of stock item lines. */
trait ItemLines
{
    protected static function itemRules(bool $signed = false, bool $withCost = false): array
    {
        $rules = [
            'items' => ['required', 'array', 'min:1'],
            'items.*.item' => ['required', 'string', 'distinct', 'regex:/^\d+:\d+$/'],
            'items.*.quantity' => $signed ? ['required', 'integer', 'not_in:0'] : ['required', 'integer', 'min:1'],
        ];
        if ($withCost) {
            $rules['items.*.unit_cost'] = ['required', 'numeric', 'min:0'];
        }

        return $rules;
    }

    /** Lines in a list column, e.g. "Phone — Blue × 5". */
    protected static function lineSummary(array $items, bool $signed = false): array
    {
        return array_map(function ($line) use ($signed) {
            $quantity = (int) $line['quantity'];

            return StockItem::label($line['item']) . ' ' . ($signed ? ($quantity > 0 ? "+{$quantity}" : (string) $quantity) : "× {$quantity}");
        }, $items ?? []);
    }

    /** Keeps only the known keys and casts numbers, so stored JSON stays clean. */
    protected static function cleanLines(array $items, array $keys): array
    {
        return array_values(array_map(fn ($line) => array_map(
            fn ($key) => $key === 'item' ? $line['item'] : ($key === 'quantity' ? (int) $line['quantity'] : (float) $line[$key]),
            array_combine($keys, $keys),
        ), $items));
    }
}
