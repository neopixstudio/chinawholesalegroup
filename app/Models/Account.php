<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = ['code', 'name', 'type', 'description', 'is_system', 'is_active'];

    protected $casts = ['is_system' => 'boolean', 'is_active' => 'boolean'];

    public const TYPES = ['asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'];

    // Accounts the automatic postings use, by code.
    public const CASH = '1000';
    public const BANK = '1010';
    public const MOBILE_WALLETS = '1020';
    public const RECEIVABLE = '1100';
    public const INVENTORY = '1200';
    public const PAYABLE = '2000';
    public const OWNER_EQUITY = '3000';
    public const RETAINED_EARNINGS = '3100';
    public const SALES = '4000';
    public const COGS = '5000';
    public const WRITE_OFFS = '5100';
    public const VENDOR_PAYOUTS = '5200';
    public const AFFILIATE_COMMISSIONS = '5300';
    public const INPUT_VAT = '1300';
    public const ADVANCE_INCOME_TAX = '1310';
    public const REBATES_RECEIVABLE = '1320';
    public const VAT_PAYABLE = '2110';
    public const WITHHOLDING_PAYABLE = '2120';
    public const DIVIDENDS_PAYABLE = '2200';
    public const INVESTOR_LOANS = '2300';
    public const SHARE_CAPITAL = '3010';
    public const SHARE_PREMIUM = '3020';
    public const FX_GAIN = '4950';
    public const INCENTIVES = '4960';
    public const FX_LOSS = '6950';
    public const CLEARING_CHARGES = '6960';
    public const INCOME_TAX = '6970';

    public static function idFor(string $code): int
    {
        static $ids = [];

        return $ids[$code] ??= static::where('code', $code)->value('id')
            ?? throw new \RuntimeException("Account {$code} is missing from the chart of accounts.");
    }

    /** Assets and expenses grow with debits; the other types grow with credits. */
    public function isDebitNormal(): bool
    {
        return in_array($this->type, ['asset', 'expense']);
    }

    public function label(): string
    {
        return "{$this->code} · {$this->name}";
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }
}
