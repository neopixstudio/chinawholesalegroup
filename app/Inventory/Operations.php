<?php

namespace App\Inventory;

use App\Accounting\Ledger;
use App\Admin\Resources\StockAdjustmentResource;
use App\Models\Account;
use App\Models\PurchaseOrder;
use App\Models\StockAdjustment;
use App\Models\StockTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Purchasing, adjustment and transfer workflows. */
class Operations
{
    /**
     * Receives every line of a purchase order. Shipping is spread over the
     * lines by value, so each unit is costed at its landed cost.
     */
    public static function receivePurchase(PurchaseOrder $order): void
    {
        DB::transaction(function () use ($order) {
            $subtotal = (float) $order->subtotal;
            // Amounts are in the order's currency; stock and the books are kept in base currency.
            $rate = (float) $order->exchange_rate ?: 1;
            // Customs duties already paid on this order are part of the landed cost.
            $duties = (float) $order->customsDeclarations()->get()->sum(fn ($d) => $d->costDuties());
            foreach ($order->items as $line) {
                $item = StockItem::fromKey($line['item']);
                $quantity = (int) $line['quantity'];
                $lineValue = $quantity * (float) $line['unit_cost'];
                $share = $subtotal > 0 ? $lineValue / $subtotal : 0;
                $landed = $quantity > 0 ? (($lineValue + (float) $order->shipping_cost * $share) * $rate + $duties * $share) / $quantity : 0;

                Stock::averageCost($item, $quantity, $landed);
                Stock::move($order->warehouse_id, $item, $quantity, 'purchase', $order, $order->number, $landed);
            }

            $totalBase = round((float) $order->total * $rate, 2);
            $order->update(['status' => 'received', 'received_date' => now()->toDateString(), 'total_base' => $totalBase]);

            Ledger::post('purchase', "Stock received on {$order->number} from {$order->supplier->name}" . ($order->currency !== 'BDT' ? " ({$order->currency} {$order->total} @ {$rate})" : ''), [
                [Account::INVENTORY, $totalBase, 0],
                [Account::PAYABLE, 0, $totalBase],
            ], $order);
        });
    }

    public static function applyAdjustment(StockAdjustment $adjustment): void
    {
        self::ensureDirection($adjustment);
        Stock::ensureAvailable($adjustment->warehouse_id, $adjustment->items);

        DB::transaction(function () use ($adjustment) {
            $value = 0.0;
            foreach ($adjustment->items as $line) {
                $item = StockItem::fromKey($line['item']);
                $cost = $item->cost();
                $value += (int) $line['quantity'] * $cost;
                Stock::move($adjustment->warehouse_id, $item, (int) $line['quantity'], 'adjustment', $adjustment, $adjustment->number, $cost);
            }
            $adjustment->update(['value' => round($value, 2)]);

            // Stock lost is an expense; stock found reduces it.
            $amount = abs($value);
            $lines = $value < 0
                ? [[Account::WRITE_OFFS, $amount, 0], [Account::INVENTORY, 0, $amount]]
                : [[Account::INVENTORY, $amount, 0], [Account::WRITE_OFFS, 0, $amount]];
            Ledger::post('stock_adjustment', $adjustment->entryDescription(), $lines, $adjustment, $adjustment->date);
        });
    }

    /** Damaged goods can't add stock, and found goods can't remove it. */
    private static function ensureDirection(StockAdjustment $adjustment): void
    {
        $direction = StockAdjustment::DIRECTIONS[$adjustment->reason] ?? null;
        $wrong = collect($adjustment->items)->filter(fn ($line) => $direction && (int) $line['quantity'] * $direction < 0);

        if ($wrong->isNotEmpty()) {
            $reason = StockAdjustmentResource::REASONS[$adjustment->reason];
            throw ValidationException::withMessages(['items' => $wrong->map(fn ($line) => StockItem::label($line['item']) . ": \"{$reason}\" can only "
                . ($direction < 0 ? 'remove stock. Enter a negative number.' : 'add stock. Enter a positive number.'))->values()->all()]);
        }
    }

    public static function dispatchTransfer(StockTransfer $transfer): void
    {
        $lines = array_map(fn ($line) => ['item' => $line['item'], 'quantity' => -(int) $line['quantity']], $transfer->items);
        Stock::ensureAvailable($transfer->from_warehouse_id, $lines);

        DB::transaction(function () use ($transfer) {
            foreach ($transfer->items as $line) {
                Stock::move($transfer->from_warehouse_id, StockItem::fromKey($line['item']), -(int) $line['quantity'], 'transfer_out', $transfer, $transfer->number);
            }
            $transfer->update(['status' => 'in_transit', 'dispatched_at' => now()]);
        });
    }

    public static function receiveTransfer(StockTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer) {
            foreach ($transfer->items as $line) {
                Stock::move($transfer->to_warehouse_id, StockItem::fromKey($line['item']), (int) $line['quantity'], 'transfer_in', $transfer, $transfer->number);
            }
            $transfer->update(['status' => 'received', 'received_at' => now()]);
        });
    }

    public static function cancelTransfer(StockTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer) {
            // Goods already on the road go back to where they came from.
            if ($transfer->status === 'in_transit') {
                foreach ($transfer->items as $line) {
                    Stock::move($transfer->from_warehouse_id, StockItem::fromKey($line['item']), (int) $line['quantity'], 'transfer_in', $transfer, "{$transfer->number} cancelled");
                }
            }
            $transfer->update(['status' => 'cancelled']);
        });
    }
}
