<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\Payment;

/**
 * When a payment against an order is verified (or changed), the order's paid
 * amount and payment status follow, which in turn posts the receipt.
 */
class PaymentObserver
{
    public function saved(Payment $payment): void
    {
        $this->sync($payment->order_id, $payment);
        if ($payment->wasChanged('order_id') && $payment->getOriginal('order_id')) {
            $this->sync($payment->getOriginal('order_id'), $payment);
        }
    }

    public function deleted(Payment $payment): void
    {
        $this->sync($payment->order_id, $payment);
    }

    private function sync(?int $orderId, Payment $payment): void
    {
        $order = $orderId ? Order::find($orderId) : null;
        if (! $order || $order->isVoid()) {
            return;
        }

        $completed = $order->payments()->where('status', 'completed');
        $paid = round((float) (clone $completed)->where('type', 'payment')->sum('amount') - (float) (clone $completed)->where('type', 'refund')->sum('amount'), 2);

        $status = match (true) {
            $paid >= (float) $order->total_price - 0.009 && $paid > 0 => 'paid',
            $paid > 0 => 'partially_paid',
            default => 'unpaid',
        };

        // Book the receipt on the day the money moved, but never ahead of the books' own (UTC) date.
        $order->receiptDate = $payment->paid_at ? min($payment->paidAtLocal()->toDateString(), now()->toDateString()) : null;
        $order->update(['amount_paid' => $paid, 'payment_status' => $status]);
    }
}
