<?php

namespace App\Support;

use App\Models\Order;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Loyalty points: earned when an order is delivered, spent as a discount at checkout. The rules
 * are in Admin → Settings → Store rules. The retail shop has its own copy of balance and redeemable.
 */
class LoyaltyPoints
{
    /** What an order earns, at the rates of today. */
    public static function earned(Order $order): int
    {
        $rate = (float) StoreSettings::get('points_per_100');
        if ($order->user && self::isVip($order->user, $order->created_at ?? now())) {
            $rate *= max(1, (float) StoreSettings::get('points_vip_multiplier'));
        }

        return max(0, (int) floor(round((float) $order->total_price / 100 * $rate, 6)));
    }

    /** Spending the VIP threshold in one month makes a customer VIP for the whole of the next. */
    public static function isVip(User $user, CarbonInterface $on): bool
    {
        $threshold = (float) StoreSettings::get('vip_threshold');
        if (StoreSettings::get('vip_enabled') !== '1' || $threshold <= 0) {
            return false;
        }
        $month = $on->toImmutable()->startOfMonth()->subMonth();

        return (float) $user->ownOrders()->whereNotIn('status', Order::VOID)
            ->whereBetween('created_at', [$month, $month->endOfMonth()])->sum('total_price') >= $threshold;
    }

    /** Points the customer can spend. A cancelled, returned or refunded order gives back what it used and loses what it earned. */
    public static function balance(User $user): int
    {
        $orders = fn () => $user->ownOrders()->whereNotIn('status', Order::VOID)->where('payment_status', '!=', 'refunded');

        return max(0, (int) $orders()->sum('points_earned') - (int) $orders()->sum('points_used'));
    }

    /**
     * The most points that can go towards products costing $amount.
     *
     * @return array{points: int, discount: float}
     */
    public static function redeemable(?User $user, float $amount): array
    {
        $value = (float) StoreSettings::get('points_value');
        $none = ['points' => 0, 'discount' => 0.0];
        if (! $user || $value <= 0 || StoreSettings::get('points_redeem_enabled') !== '1') {
            return $none;
        }

        $balance = self::balance($user);
        if ($balance < (int) StoreSettings::get('points_min_redeem')) {
            return $none;
        }
        $limit = max(0, $amount) * min(100, max(0, (float) StoreSettings::get('points_max_percent'))) / 100;
        $points = min($balance, (int) floor(round($limit / $value, 6)));

        return ['points' => $points, 'discount' => round($points * $value, 2)];
    }
}
