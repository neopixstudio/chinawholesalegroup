<?php

namespace App\Admin;

use App\Admin\Resources;

class ResourceRegistry
{
    /** @var array<int, class-string<Resource>> */
    public const RESOURCES = [
        Resources\PageResource::class,
        Resources\SeoRedirectResource::class,
        Resources\SeoNotFoundResource::class,
        Resources\TrackingEventResource::class,
        Resources\BrandResource::class,
        Resources\ProductTagResource::class,
        Resources\ProductAttributeResource::class,
        Resources\ProductOptionResource::class,
        Resources\ProductCollectionResource::class,
        Resources\ProductLabelResource::class,
        Resources\SpecGroupResource::class,
        Resources\SpecAttributeResource::class,
        Resources\SpecTableResource::class,
        Resources\ReviewResource::class,
        Resources\FlashSaleResource::class,
        Resources\DiscountResource::class,
        Resources\TaxResource::class,
        Resources\PaymentResource::class,
        Resources\PaymentLogResource::class,
        Resources\PaymentMethodResource::class,
        Resources\StoreResource::class,
        Resources\SellerProductReviewResource::class,
        Resources\WithdrawalResource::class,
        Resources\AffiliatePayoutResource::class,
        Resources\AffiliateResource::class,
        Resources\AffiliateCommissionResource::class,
        Resources\UnverifiedVendorResource::class,
        Resources\StoreMessageResource::class,
        Resources\CustomerGroupResource::class,
        Resources\PricingRuleResource::class,
        Resources\WholesalePriceResource::class,
        Resources\WholesaleApplicationResource::class,
        Resources\AccountResource::class,
        Resources\JournalEntryResource::class,
        Resources\ExpenseResource::class,
        Resources\StockMovementResource::class,
        Resources\StockAdjustmentResource::class,
        Resources\PurchaseOrderResource::class,
        Resources\SupplierResource::class,
        Resources\SupplierPaymentResource::class,
        Resources\WarehouseResource::class,
        Resources\StockTransferResource::class,
        Resources\CurrencyResource::class,
        Resources\ExchangeRateResource::class,
        Resources\ShareholderResource::class,
        Resources\ShareTransactionResource::class,
        Resources\InvestmentResource::class,
        Resources\DividendResource::class,
        Resources\HsCodeResource::class,
        Resources\CustomsDeclarationResource::class,
        Resources\TaxPaymentResource::class,
        Resources\TaxRebateResource::class,
        Resources\CountryResource::class,
        Resources\StateResource::class,
        Resources\CityResource::class,
        Resources\ShippingRateResource::class,
        Resources\ShippingCarrierResource::class,
        Resources\ShippingCategoryResource::class,
        Resources\ShippingContentTypeResource::class,
        Resources\ShippingQuoteResource::class,
    ];

    public static function find(string $uri): Resource
    {
        foreach (self::RESOURCES as $class) {
            if ($class::$uri === $uri) {
                return new $class;
            }
        }

        abort(404);
    }
}
