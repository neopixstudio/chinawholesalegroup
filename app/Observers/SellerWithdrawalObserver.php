<?php

namespace App\Observers;

use App\Accounting\Postings;
use App\Models\SellerWithdrawal;

/** Completed withdrawals are paid out of the payout method's account. */
class SellerWithdrawalObserver
{
    public function saved(SellerWithdrawal $withdrawal): void
    {
        // On create the original attributes are empty, so nothing was paid before.
        $wasPaid = $withdrawal->getOriginal('status') === 'completed' ? (float) $withdrawal->getOriginal('amount') : 0.0;
        $isPaid = $withdrawal->status === 'completed' ? (float) $withdrawal->amount : 0.0;

        if (abs($isPaid - $wasPaid) >= 0.01) {
            Postings::vendorPayout($withdrawal, $isPaid - $wasPaid);
        }
    }
}
