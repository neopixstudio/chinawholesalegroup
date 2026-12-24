<?php

namespace App\Observers;

use App\Accounting\Postings;
use App\Models\AffiliatePayout;

/** Completed affiliate payouts are paid out of the payout method's account. */
class AffiliatePayoutObserver
{
    public function saved(AffiliatePayout $payout): void
    {
        $wasPaid = $payout->getOriginal('status') === 'completed' ? (float) $payout->getOriginal('amount') : 0.0;
        $isPaid = $payout->status === 'completed' ? (float) $payout->amount : 0.0;

        if (abs($isPaid - $wasPaid) >= 0.01) {
            Postings::affiliatePayout($payout, $isPaid - $wasPaid);
        }
    }
}
