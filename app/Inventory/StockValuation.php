<?php

namespace App\Inventory;

use App\Accounting\Ledger;
use App\Models\Account;
use Illuminate\Database\Eloquent\Model;

/** Books stock that appears or disappears outside purchases and sales. */
class StockValuation
{
    /**
     * Opening stock is the owner's contribution; later corrections are
     * write-offs (stock lost) or reduce them (stock found).
     */
    public static function post(StockItem $item, int $quantity, string $type, ?Model $reference = null): void
    {
        $value = round(abs($quantity) * $item->cost(), 2);
        if ($quantity === 0 || $value <= 0) {
            return;
        }

        $counter = $type === 'opening' ? Account::OWNER_EQUITY : Account::WRITE_OFFS;
        $lines = $quantity > 0
            ? [[Account::INVENTORY, $value, 0], [$counter, 0, $value]]
            : [[$counter, $value, 0], [Account::INVENTORY, 0, $value]];

        Ledger::post('stock_adjustment', ($type === 'opening' ? 'Opening stock: ' : 'Stock correction: ') . StockItem::label($item->key()), $lines, $reference);
    }
}
