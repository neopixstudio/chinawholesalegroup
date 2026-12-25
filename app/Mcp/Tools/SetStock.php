<?php

namespace App\Mcp\Tools;

use App\Inventory\Stock;
use App\Inventory\StockItem;
use App\Inventory\StockValuation;
use App\Mcp\ChangeLogger;
use App\Mcp\McpException;
use App\Mcp\ModelRegistry;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('set_stock')]
#[Description('Set how many of a product (or of one variant) are in stock. The difference is booked in the default warehouse, the stock movements and the accounts, like changing the stock on the product form. For a product with variants, give variant_id. Damaged or lost goods and stock bought from a supplier are recorded in the admin instead.')]
#[IsIdempotent]
class SetStock extends ShopTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'product_id' => $schema->integer()->required(),
            'variant_id' => $schema->integer()->description('Id of the product_variant. Required when the product has variants.'),
            'stock' => $schema->integer()->description('The new total, 0 or more.')->required(),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $productId = $this->wholeNumber($request, 'product_id');
        $variantId = $request->get('variant_id') === null ? null : $this->wholeNumber($request, 'variant_id');
        $target = $this->wholeNumber($request, 'stock');

        return DB::transaction(function () use ($productId, $variantId, $target) {
            // Locked, so an order placed at this moment is not overwritten.
            $product = Product::query()->lockForUpdate()->find($productId) ?? throw new McpException("Record not found: product #{$productId}.");
            if ($variantId === null && $product->variants()->exists()) {
                throw new McpException('This product has variants: give the variant_id whose stock to set.');
            }
            if ($variantId !== null && ProductVariant::where('product_id', $productId)->lockForUpdate()->find($variantId) === null) {
                throw new McpException("Product #{$productId} has no variant #{$variantId}.");
            }

            $item = new StockItem($productId, $variantId);
            $before = $item->totalStock();
            $isFirst = StockMovement::where('product_id', $productId)->where('product_variant_id', $variantId)->doesntExist();
            $type = $before === 0 && $isFirst ? 'opening' : 'adjustment';

            Stock::move(Warehouse::default(), $item, $target - $before, $type, $product, 'Set through Claude');
            StockValuation::post($item, $target - $before, $type, $product);

            $result = ['before' => ['stock' => $before], 'after' => ['stock' => $item->totalStock()]];
            app(ChangeLogger::class)->log('set_stock', $variantId ? 'product_variant' : 'product', $variantId ?? $productId, 'update', $result['before'], $result['after']);

            return ['item' => StockItem::label($item->key())] + $result;
        });
    }

    private function wholeNumber(Request $request, string $argument): int
    {
        $number = filter_var($request->get($argument), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10_000_000]]);

        return $number === false ? throw new McpException("{$argument} must be a whole number, 0 or more.") : $number;
    }
}
