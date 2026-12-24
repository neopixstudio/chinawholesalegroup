<?php

namespace App\Accounting;

use App\Models\Account;
use App\Models\AffiliatePayout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\SellerWithdrawal;

/**
 * The journal entries the store's own activity produces. Each method posts
 * one side; a negative sign or amount posts the reversal.
 */
class Postings
{
    /** Revenue is recognised when an order is placed: the customer owes the order total. */
    public static function sale(Order $order, int $sign = 1): void
    {
        $total = (float) $order->total_price;
        // VAT collected on the sale is owed to the government, not revenue.
        $vat = min((float) $order->tax_total, $total);
        $lines = [[Account::RECEIVABLE, $total, 0], [Account::SALES, 0, $total - $vat], [Account::VAT_PAYABLE, 0, $vat]];

        $reversal = $order->status === 'rto' ? 'Returned (RTO) sale ' : 'Cancelled sale ';
        Ledger::post('sale', ($sign > 0 ? 'Sale ' : $reversal) . $order->order_number, $sign > 0 ? $lines : self::flip($lines), $order);
    }

    /** Money received from (or refunded to) a customer, into the payment method's account. */
    public static function receipt(Order $order, float $amount, ?string $date = null): void
    {
        $cash = self::accountForChannel($order->payment_method);
        $lines = [[$cash, abs($amount), 0], [Account::RECEIVABLE, 0, abs($amount)]];

        Ledger::post(
            'receipt',
            ($amount > 0 ? 'Payment received for ' : 'Refund for ') . $order->order_number,
            $amount > 0 ? $lines : self::flip($lines),
            $order,
            $date,
        );
    }

    /** Moves the cost of sold stock from Inventory to Cost of Goods Sold. */
    public static function costOfSale(OrderItem $item, Order $order, int $sign = 1, ?string $date = null): void
    {
        $cost = (float) $item->unit_cost * $item->quantity;
        $lines = [[Account::COGS, $cost, 0], [Account::INVENTORY, 0, $cost]];

        Ledger::post('cogs', ($sign > 0 ? 'Cost of sale ' : 'Cost reversed for ') . $order->order_number, $sign > 0 ? $lines : self::flip($lines), $order, $date);
    }

    public static function vendorPayout(SellerWithdrawal $withdrawal, float $amount): void
    {
        $cash = self::accountForChannel($withdrawal->payment_channel);
        $lines = [[Account::VENDOR_PAYOUTS, abs($amount), 0], [$cash, 0, abs($amount)]];
        $store = $withdrawal->seller?->store_name ?? 'vendor';

        Ledger::post('vendor_payout', ($amount > 0 ? 'Payout to ' : 'Payout reversed for ') . $store, $amount > 0 ? $lines : self::flip($lines), $withdrawal);
    }

    public static function affiliatePayout(AffiliatePayout $payout, float $amount): void
    {
        $cash = self::accountForChannel($payout->payment_channel);
        $lines = [[Account::AFFILIATE_COMMISSIONS, abs($amount), 0], [$cash, 0, abs($amount)]];
        $name = $payout->affiliate?->name ?? 'affiliate';

        Ledger::post('affiliate_payout', ($amount > 0 ? 'Commission paid to ' : 'Commission payout reversed for ') . $name, $amount > 0 ? $lines : self::flip($lines), $payout);
    }

    /** The cash or bank account a payment method settles into; Cash on Hand when unmapped. */
    public static function accountForChannel(?string $code): int
    {
        $accountId = $code ? PaymentMethod::whereRaw('LOWER(code) = ?', [strtolower($code)])->value('account_id') : null;

        return $accountId ?? Account::idFor(Account::CASH);
    }

    private static function flip(array $lines): array
    {
        return array_map(fn ($line) => [$line[0], $line[2], $line[1]], $lines);
    }
}
