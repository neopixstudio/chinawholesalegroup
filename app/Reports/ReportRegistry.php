<?php

namespace App\Reports;

use App\Reports\Types;

class ReportRegistry
{
    /** In sidebar order. */
    public const REPORTS = [
        Types\SalesReport::class,
        Types\RevenueReport::class,
        Types\OrdersReport::class,
        Types\ProductsReport::class,
        Types\CategoriesReport::class,
        Types\CustomersReport::class,
        Types\InventoryReport::class,
        Types\ReturnsReport::class,
        Types\PaymentsReport::class,
        Types\VendorsReport::class,
        Types\AbandonedCartsReport::class,
        Types\TrialBalanceReport::class,
        Types\ProfitLossReport::class,
        Types\BalanceSheetReport::class,
        Types\GeneralLedgerReport::class,
        Types\VatReturnReport::class,
        Types\TaxSummaryReport::class,
        Types\CapTableReport::class,
    ];

    public static function find(string $slug): Report
    {
        foreach (self::REPORTS as $class) {
            if ($class::$slug === $slug) {
                return new $class;
            }
        }

        abort(404);
    }
}
