<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Inventory\Stock;
use App\Inventory\StockItem;
use App\Inventory\StockValuation;
use App\Models\Product;
use App\Models\SpecTable;
use App\Models\StockMovement;
use App\Models\Warehouse;

/**
 * Shared product persistence (catalog links, variants, stock ledger),
 * used by the product form and the bulk importer.
 */
trait SavesProducts
{
    protected function syncCatalog(Product $product, array $validated): void
    {
        $product->tags()->sync($validated['tag_ids'] ?? []);
        $product->labels()->sync($validated['label_ids'] ?? []);
        $product->collections()->sync($validated['collection_ids'] ?? []);
        $product->options()->sync($validated['option_ids'] ?? []);

        // Only values for the chosen table's attributes are kept.
        $attributeIds = $product->spec_table_id
            ? SpecTable::find($product->spec_table_id)->specGroups()->with('specAttributes')->get()->flatMap->specAttributes->pluck('id')->all()
            : [];
        $values = collect($validated['spec_values'] ?? [])
            ->only($attributeIds)
            ->map(fn ($value) => is_array($value) ? array_values(array_filter($value, 'filled')) : $value)
            ->filter(fn ($value) => filled($value));
        $product->updateQuietly(['spec_values' => $values->isEmpty() ? null : $values->all()]);
    }

    protected function syncVariants(Product $product, array $variants): void
    {
        $keep = [];
        foreach ($variants as $data) {
            $variant = isset($data['id']) ? $product->variants()->find($data['id']) : null;
            $variant ??= $product->variants()->create(['name' => $data['name'], 'price' => $data['price'], 'stock' => 0]);

            $variant->update([
                'name' => $data['name'],
                'sku' => $data['sku'] ?? null,
                'price' => $data['price'],
                'original_price' => $data['original_price'] ?? null,
                'cost_price' => ($data['cost_price'] ?? '') === '' ? null : $data['cost_price'],
            ]);
            $this->setStock(new StockItem($product->id, $variant->id), (int) $data['stock'], $product);
            $keep[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $keep)->delete();
    }

    protected function setStock(StockItem $item, int $target, Product $product): void
    {
        $difference = $target - $item->totalStock();
        $type = $product->wasRecentlyCreated || ! $item->totalStock() && StockMovement::where('product_id', $item->productId)
            ->where('product_variant_id', $item->variantId)->doesntExist() ? 'opening' : 'adjustment';

        Stock::move(Warehouse::default(), $item, $difference, $type, $product, 'Set on the product form');
        StockValuation::post($item, $difference, $type, $product);
    }

    protected function seoRules(): array
    {
        return [
            'seo'                  => 'nullable|array',
            'seo.meta_title'       => 'nullable|string|max:255',
            'seo.meta_description' => 'nullable|string|max:500',
            'seo.meta_keywords'    => 'nullable|string|max:500',
            'seo.focus_keyword'    => 'nullable|string|max:255',
            'seo.noindex'          => 'nullable|boolean',
        ];
    }

    /** Save the product form's SEO fields (other SEO fields are edited in the SEO manager). */
    protected function saveSeo(Product $product, ?array $seo): void
    {
        if ($seo === null) {
            return;
        }

        $data = [
            'meta_title'       => filled($seo['meta_title'] ?? null) ? $seo['meta_title'] : null,
            'meta_description' => filled($seo['meta_description'] ?? null) ? $seo['meta_description'] : null,
            'meta_keywords'    => filled($seo['meta_keywords'] ?? null) ? $seo['meta_keywords'] : null,
            'focus_keyword'    => filled($seo['focus_keyword'] ?? null) ? $seo['focus_keyword'] : null,
            'noindex'          => (bool) ($seo['noindex'] ?? false),
        ];

        $existing = $product->seo()->first();
        if (! $existing && ! array_filter($data)) {
            return; // nothing to store
        }

        $product->seo()->updateOrCreate([], $data);
    }
}
