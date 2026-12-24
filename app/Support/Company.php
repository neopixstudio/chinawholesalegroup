<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** The legal business profile and tax settings, kept in the settings table. */
class Company
{
    public const DEFAULTS = [
        'company_legal_name' => '',
        'company_trade_name' => '',
        'company_type' => 'Private Limited Company',
        'company_registration_no' => '',
        'company_incorporation_file' => '',
        'company_form_xii' => '',
        'company_form_xii_file' => '',
        'company_moa_aoa' => '',
        'company_moa_aoa_file' => '',
        'company_trade_license' => '',
        'company_trade_license_file' => '',
        'company_tin' => '',
        'company_tin_file' => '',
        'company_bin' => '',
        'company_bin_file' => '',
        'company_duns' => '',
        'company_duns_file' => '',
        'company_iso' => '',
        'company_iso_file' => '',
        'company_irc' => '',
        'company_irc_file' => '',
        'company_erc' => '',
        'company_erc_file' => '',
        'company_directors_nid' => '',
        'company_directors_nid_file' => '',
        'company_directors_tin' => '',
        'company_directors_tin_file' => '',
        'company_directors_images' => '',
        'company_directors_photos_file' => '',
        'company_bank_resolution' => '',
        'company_bank_resolution_file' => '',
        'company_bank_name' => '',
        'company_bank_account_name' => '',
        'company_bank_account_no' => '',
        'company_bank_branch' => '',
        'company_bank_routing_no' => '',
        'company_bank_swift' => '',
        'company_bank_purposes' => '',
        'company_bank_cheque_file' => '',
        'company_address' => '',
        'company_country' => 'Bangladesh',
        'company_fiscal_year_start' => '07-01',
        'company_authorized_capital' => '0',
        'company_share_face_value' => '100',
        'tax_corporate_rate' => '27.5',
        'tax_dividend_withholding' => '10',
        'tax_vat_rate' => '15',
    ];

    public static function all(): array
    {
        return array_merge(self::DEFAULTS, array_filter(
            Setting::whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key')->all(),
            fn ($v) => $v !== null,
        ));
    }

    public static function get(string $key): string
    {
        return (string) self::all()[$key];
    }

    /** First day of the fiscal year the date falls in. */
    public static function fiscalYearStart(CarbonInterface $date): CarbonImmutable
    {
        [$month, $day] = array_map('intval', explode('-', self::get('company_fiscal_year_start')) + [0, 0]);
        // 2023 is not a leap year, so this also rejects 02-29, which most years lack.
        if (! checkdate($month, $day, 2023)) {
            [$month, $day] = array_map('intval', explode('-', self::DEFAULTS['company_fiscal_year_start']));
        }

        $start = CarbonImmutable::create($date->year, $month, $day);

        return $start->toDateString() > $date->toDateString() ? $start->subYear() : $start;
    }

    public static function faceValue(): float
    {
        return max(0.0, (float) self::get('company_share_face_value'));
    }
}
