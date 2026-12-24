<?php

namespace App\Marketplace;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Seller;
use App\Support\MarketplaceSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Seller earnings (one per seller order line) and affiliate commissions (one per
 * referred order). Each row freezes its rate when it is made, then follows the
 * order: pending until delivery plus the hold period, cancelled if the sale is undone.
 */
class Commissions
{
    /** Return outcomes that undo the sale. */
    public const RETURNED = ['approved', 'refunded'];

    public static function recordItem(OrderItem $item): void
    {
        if (! $item->seller_id || ! ($seller = $item->seller) || ! ($order = $item->order)) {
            return;
        }

        $earning = $item->earning()->firstOrNew();
        // Money that is due or written off stays as it was.
        if ($earning->exists && $earning->status !== 'pending') {
            return;
        }

        $rate = $earning->exists ? (float) $earning->rate : $seller->rate();
        $gross = round((float) $item->subtotal, 2);
        $commission = round($gross * $rate / 100, 2);

        $earning->fill([
            'seller_id' => $seller->id,
            'order_id' => $order->id,
            'gross' => $gross,
            'rate' => $rate,
            'commission' => $commission,
            'net' => round($gross - $commission, 2),
        ]);

        if (! $earning->exists) {
            self::applyLifecycle($order, collect([$earning]));
        }
        $earning->save();
    }

    public static function recordAffiliate(Order $order): void
    {
        $commission = $order->affiliateCommission()->first();
        $affiliate = $order->affiliate_id ? Affiliate::find($order->affiliate_id) : null;

        // The order was moved to another affiliate, or the referral removed: a commission not yet due goes with it.
        if ($commission && $commission->affiliate_id !== $affiliate?->id) {
            if ($commission->status === 'available') {
                return;
            }
            $commission->delete();
            $commission = null;
        }

        if (! $affiliate || ($commission && $commission->status !== 'pending')) {
            return;
        }
        if (! $commission && (! $affiliate->isApproved() || self::isSelfReferral($order, $affiliate))) {
            return;
        }

        $commission ??= new AffiliateCommission(['affiliate_id' => $affiliate->id, 'order_id' => $order->id, 'rate' => $affiliate->rate()]);
        $base = max(0, round((float) $order->subtotal - (float) $order->offer_discount - (float) $order->coupon_discount - (float) $order->points_discount, 2));
        $commission->fill(['base' => $base, 'amount' => round($base * (float) $commission->rate / 100, 2)]);

        if (! $commission->exists) {
            self::applyLifecycle($order, collect([$commission]));
        }
        $commission->save();
    }

    /** Brings every earning and commission of the order in line with its status and return. */
    public static function sync(Order $order): void
    {
        $rows = $order->sellerEarnings()->get()->concat($order->affiliateCommission()->get());

        self::applyLifecycle($order, $rows);
        $rows->each(fn (Model $row) => $row->isDirty() && $row->save());
    }

    /** @return array{available: float, upcoming: float, paid: float, requested: float, lifetime: float} */
    public static function sellerBalance(Seller $seller): array
    {
        return self::balance($seller->earnings(), $seller->withdrawals(), 'net');
    }

    /** @return array{available: float, upcoming: float, paid: float, requested: float, lifetime: float} */
    public static function affiliateBalance(Affiliate $affiliate): array
    {
        return self::balance($affiliate->commissions(), $affiliate->payouts(), 'amount');
    }

    /** Whether the referred buyer is the affiliate: same email, or same phone number. */
    public static function isSelfReferral(Order $order, Affiliate $affiliate): bool
    {
        $email = fn (?string $value) => strtolower(trim((string) $value));
        if ($email($order->customer_email) !== '' && $email($order->customer_email) === $email($affiliate->email)) {
            return true;
        }

        // Compare the last 10 digits, so 017…, 88017… and +880 17… are the same number.
        $phone = fn (?string $value) => substr(preg_replace('/\D/', '', (string) $value), -10);
        $buyer = $phone($order->customer_phone);

        return strlen($buyer) === 10 && $buyer === $phone($affiliate->phone);
    }

    private static function applyLifecycle(Order $order, Collection $rows): void
    {
        $cancelled = $order->isVoid() || in_array($order->return_status, self::RETURNED, true);

        foreach ($rows as $row) {
            if ($cancelled) {
                $row->status = 'cancelled';
            } elseif ($row->status === 'available') {
                continue;
            } elseif ($order->status === 'delivered') {
                if ($row->status !== 'pending' || ! $row->available_at) {
                    $row->status = 'pending';
                    $row->available_at = now()->addDays(MarketplaceSettings::holdDays());
                }
            } else {
                $row->status = 'pending';
                $row->available_at = null;
            }
        }
    }

    private static function balance(HasMany $rows, HasMany $payouts, string $column): array
    {
        $due = (float) (clone $rows)->available()->sum($column);
        $requested = (float) (clone $payouts)->whereIn('status', ['pending', 'processing'])->sum('amount');
        $paid = (float) (clone $payouts)->where('status', 'completed')->sum('amount');

        return [
            'available' => max(0.0, round($due - $requested - $paid, 2)),
            'upcoming' => round((float) (clone $rows)->upcoming()->sum($column), 2),
            'paid' => round($paid, 2),
            'requested' => round($requested, 2),
            'lifetime' => round((float) (clone $rows)->where('status', '!=', 'cancelled')->sum($column), 2),
        ];
    }
}
