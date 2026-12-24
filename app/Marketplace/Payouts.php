<?php

namespace App\Marketplace;

use App\Models\Affiliate;
use App\Models\AffiliatePayout;
use App\Models\Seller;
use App\Models\SellerWithdrawal;
use App\Support\MarketplaceSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Withdrawal requests by sellers and affiliates, checked against what they have available. */
class Payouts
{
    public static function requestSeller(Seller $seller, float $amount): SellerWithdrawal
    {
        return self::request($seller, $amount, fn (Seller $payee) => Commissions::sellerBalance($payee), fn (Seller $payee, array $attrs) => $payee->withdrawals()->create($attrs));
    }

    public static function requestAffiliate(Affiliate $affiliate, float $amount): AffiliatePayout
    {
        return self::request($affiliate, $amount, fn (Affiliate $payee) => Commissions::affiliateBalance($payee), fn (Affiliate $payee, array $attrs) => $payee->payouts()->create($attrs));
    }

    private static function request(Model $payee, float $amount, callable $balance, callable $create): Model
    {
        $amount = round($amount, 2);

        return DB::transaction(function () use ($payee, $amount, $balance, $create) {
            // Locking the payee makes simultaneous requests wait their turn, so they can't both spend the same balance.
            $payee = $payee->newQuery()->lockForUpdate()->findOrFail($payee->getKey());

            $min = MarketplaceSettings::minPayout();
            if ($amount < $min) {
                throw ValidationException::withMessages(['amount' => 'The minimum withdrawal is ৳' . self::money($min) . '.']);
            }
            $available = $balance($payee)['available'];
            if ($amount > $available) {
                throw ValidationException::withMessages(['amount' => 'You can withdraw up to ৳' . self::money($available) . '.']);
            }

            return $create($payee, [
                'amount' => $amount,
                'fee' => 0,
                'payment_channel' => $payee->payout_method,
                'bank_info' => $payee->payout_details,
                'status' => 'pending',
            ]);
        });
    }

    private static function money(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ','), '0'), '.');
    }
}
