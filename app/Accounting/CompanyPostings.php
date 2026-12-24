<?php

namespace App\Accounting;

use App\Models\Account;
use App\Models\CustomsDeclaration;
use App\Models\Dividend;
use App\Models\Investment;
use App\Models\ShareTransaction;
use App\Models\TaxPayment;
use App\Models\TaxRebate;
use App\Support\Company;

/**
 * Journal entries for equity, investment and government tax records. Each
 * method replaces whatever the record posted before, so edits stay in sync.
 */
class CompanyPostings
{
    public static function shareTransaction(ShareTransaction $tx): void
    {
        Ledger::clear($tx);
        if ($tx->type === 'transfer' || ! $tx->account_id) {
            return; // Transfers between shareholders move no company money.
        }

        $cash = round($tx->shares * (float) $tx->price_per_share, 2);
        $capital = round($tx->shares * Company::faceValue(), 2);
        $premium = round($cash - $capital, 2);
        $name = $tx->shareholder->name;

        $lines = $tx->type === 'issue'
            ? [[$tx->account_id, $cash, 0], [Account::SHARE_CAPITAL, 0, $capital], [Account::SHARE_PREMIUM, $premium < 0 ? -$premium : 0, max($premium, 0)]]
            : [[Account::SHARE_CAPITAL, $capital, 0], [Account::SHARE_PREMIUM, max($premium, 0), $premium < 0 ? -$premium : 0], [$tx->account_id, 0, $cash]];

        Ledger::post('equity', ($tx->type === 'issue' ? "Shares issued to {$name}" : "Shares bought back from {$name}") . " ({$tx->shares})", $lines, $tx, $tx->date);
    }

    public static function investment(Investment $investment): void
    {
        Ledger::clear($investment);
        $amount = $investment->baseAmount();
        $name = $investment->investorName();

        [$debit, $credit, $label] = match ($investment->type) {
            'capital' => [$investment->account_id, Account::OWNER_EQUITY, "Capital from {$name}"],
            'loan_in' => [$investment->account_id, Account::INVESTOR_LOANS, "Loan from {$name}"],
            'loan_repayment' => [Account::INVESTOR_LOANS, $investment->account_id, "Loan repaid to {$name}"],
            'withdrawal' => [Account::OWNER_EQUITY, $investment->account_id, "Capital withdrawn by {$name}"],
        };

        Ledger::post('equity', $label, [[$debit, $amount, 0], [$credit, 0, $amount]], $investment, $investment->date);
    }

    /** Declaring moves profit to what's owed to shareholders; paying settles it. */
    public static function dividend(Dividend $dividend): void
    {
        Ledger::clear($dividend);
        $allocations = collect($dividend->allocations);
        $gross = round($allocations->sum('gross'), 2);
        $tax = round($allocations->sum('tax'), 2);
        $net = round($gross - $tax, 2);

        Ledger::post('equity', "Dividend declared: {$dividend->title}", [
            [Account::RETAINED_EARNINGS, $gross, 0],
            [Account::DIVIDENDS_PAYABLE, 0, $net],
            [Account::WITHHOLDING_PAYABLE, 0, $tax],
        ], $dividend, $dividend->declared_at);

        if ($dividend->status === 'paid' && $dividend->paid_from_account_id) {
            Ledger::post('equity', "Dividend paid: {$dividend->title}", [
                [Account::DIVIDENDS_PAYABLE, $net, 0],
                [$dividend->paid_from_account_id, 0, $net],
            ], $dividend, $dividend->paid_at ?? now());
        }
    }

    /** Duties that can't be recovered join the stock's cost; VAT, AT and AIT become tax credits. */
    public static function customs(CustomsDeclaration $declaration): void
    {
        Ledger::clear($declaration);

        Ledger::post('customs', "Customs duties, Bill of Entry {$declaration->be_number}", [
            [Account::INVENTORY, $declaration->costDuties(), 0],
            [Account::INPUT_VAT, (float) $declaration->vat + (float) $declaration->advance_tax, 0],
            [Account::ADVANCE_INCOME_TAX, (float) $declaration->advance_income_tax, 0],
            [Account::CLEARING_CHARGES, (float) $declaration->agent_fee, 0],
            [$declaration->paid_from_account_id, 0, $declaration->totalPaid()],
        ], $declaration, $declaration->date);
    }

    public static function taxPayment(TaxPayment $payment): void
    {
        Ledger::clear($payment);
        $amount = (float) $payment->amount;
        $credit = (float) $payment->credit_used;

        $lines = match ($payment->type) {
            // Output VAT is settled by cash plus input VAT credit.
            'vat' => [[Account::VAT_PAYABLE, $amount + $credit, 0], [Account::INPUT_VAT, 0, $credit], [$payment->paid_from_account_id, 0, $amount]],
            'withholding' => [[Account::WITHHOLDING_PAYABLE, $amount, 0], [$payment->paid_from_account_id, 0, $amount]],
            // AIT already paid at import counts towards income tax.
            'income_tax' => [[Account::INCOME_TAX, $amount + $credit, 0], [Account::ADVANCE_INCOME_TAX, 0, $credit], [$payment->paid_from_account_id, 0, $amount]],
        };

        Ledger::post('tax', ucfirst(str_replace('_', ' ', $payment->type)) . ' paid' . ($payment->period ? " for {$payment->period}" : ''), $lines, $payment, $payment->date);
    }

    public static function rebate(TaxRebate $rebate): void
    {
        Ledger::clear($rebate);
        if (! in_array($rebate->status, ['approved', 'received'])) {
            return;
        }

        $amount = (float) $rebate->amount;
        // VAT refunds return input credit; other rebates are income.
        $credit = $rebate->type === 'vat_refund' ? Account::INPUT_VAT : Account::INCENTIVES;
        $debit = $rebate->status === 'received' && $rebate->received_into_account_id ? $rebate->received_into_account_id : Account::REBATES_RECEIVABLE;

        Ledger::post('tax', ucfirst(str_replace('_', ' ', $rebate->type)) . ' ' . $rebate->status . ($rebate->reference ? " ({$rebate->reference})" : ''), [
            [$debit, $amount, 0], [$credit, 0, $amount],
        ], $rebate, $rebate->received_at ?? $rebate->claimed_at);
    }
}
