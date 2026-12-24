<?php

namespace App\Observers;

use App\Inventory\Fulfilment;
use App\Marketplace\Commissions;
use App\Models\OrderItem;

class OrderItemObserver
{
    public function created(OrderItem $item): void
    {
        if ($item->order && ! $item->order->isVoid()) {
            Fulfilment::ship($item, $item->order);
        }

        Commissions::recordItem($item);
    }

    public function updated(OrderItem $item): void
    {
        if ($item->wasChanged(['subtotal', 'seller_id'])) {
            Commissions::recordItem($item);
        }
    }
}
