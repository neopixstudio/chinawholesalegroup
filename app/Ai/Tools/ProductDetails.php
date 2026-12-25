<?php

namespace App\Ai\Tools;

use App\Models\User;
use App\Support\Chatbot\PublicProducts;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

/** One product as its page shows it (read-only). */
class ProductDetails implements Tool
{
    public function __construct(private ?User $customer = null) {}

    public function description(): string
    {
        return 'Everything on one product\'s page: price, variants with their stock, options, specifications, minimum order, bulk prices, delivery and description.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'url' => $schema->string()->description('The product link, as FindProducts gives it')->required(),
        ];
    }

    public function handle(Request $request): string
    {
        $product = PublicProducts::find((string) ($request['url'] ?? ''));

        return $product ? PublicProducts::details($product, $this->customer) : 'No product with that link. Search with FindProducts.';
    }
}
