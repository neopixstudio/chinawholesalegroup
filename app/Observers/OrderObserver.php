<?php

namespace App\Observers;

use App\Accounting\Ledger;
use App\Accounting\Postings;
use App\Inventory\Fulfilment;
use App\Marketplace\Commissions;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/** Keeps the books and stock in step with each order's status and payments. */
class OrderObserver
{
    public function created(Order $order): void
    {
        if (! $order->isVoid()) {
            Postings::sale($order);
        }
        if (($collected = $order->collectedAmount()) > 0) {
            Postings::receipt($order, $collected);
        }

        Commissions::recordAffiliate($order);
    }

    public function updated(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $wasVoid = in_array($order->getOriginal('status'), Order::VOID, true);
            $isVoid = $order->isVoid();

            if (! $wasVoid && $isVoid) {
                Postings::sale($order, -1);
                $order->items->each(fn ($item) => Fulfilment::restock($item, $order));
            } elseif ($wasVoid && ! $isVoid) {
                Postings::sale($order);
                $order->items->each(fn ($item) => Fulfilment::ship($item, $order));
            }

            // Payment status changes move money in or out, including refunds.
            $before = $order->collectedAmount($order->getRawOriginal());
            $delta = $order->collectedAmount() - $before;
            if (abs($delta) >= 0.01) {
                Postings::receipt($order, $delta, $order->receiptDate);
            }

            if ($order->wasChanged(['status', 'return_status', 'affiliate_id', 'subtotal', 'offer_discount', 'coupon_discount', 'points_discount'])) {
                Commissions::recordAffiliate($order);
                Commissions::sync($order);
            }
        });
    }

    /** Whatever the order still has in the books or out of stock goes back before it disappears. */
    public function deleting(Order $order): void
    {
        if (! $order->isVoid()) {
            $order->items->each(fn ($item) => Fulfilment::restock($item, $order));
        }
        Ledger::reverse($order, "Deleted order {$order->order_number}");
    }
}
