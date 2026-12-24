<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\SavesProducts;
use App\Http\Controllers\Controller;
use App\Inventory\StockItem;
use App\Jobs\ImportProductImages;
use App\Models\ProductImageImport;
use App\Support\GoogleDrive;
use App\Models\Brand;
use App\Models\Category;
use App\Models\HsCode;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductLabel;
use App\Models\ProductOption;
use App\Models\ProductTag;
use App\Models\Seller;
use App\Models\SubCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bulk product import from a CSV template. Images can be given as Google Drive links;
 * they are downloaded in the background by the ImportProductImages job.
 *
 * One row = one product. To add variants, repeat the product's title on extra rows
 * and fill the variant_* columns; product-level columns are read from the first row.
 * The whole file is validated first — if any row has an error, nothing is imported.
 */
class ProductImportController extends Controller
{
    use SavesProducts;

    private const MAX_ROWS = 5000;

    /** Placeholder prefix for names that don't exist yet; replaced with real ids once the file validates. */
    private const NEW = '@new:';

    /** type => [lowercase key => original name] of records to create during the import. */
    private array $pending = [];

    /** Column => help text (shown in the reference file). */
    private const COLUMNS = [
        'title'                  => 'REQUIRED. Product name. Repeat the same title on extra rows to add variants.',
        'category'               => 'REQUIRED. Category name (see Categories below). Created automatically if it does not exist.',
        'sub_category'           => 'Optional. Sub-category name under the category. Created automatically if it does not exist.',
        'brand'                  => 'Optional. Brand name. Created automatically if it does not exist.',
        'hs_code'                => 'Optional. HS code, e.g. 8517.12.00. Created automatically (default rates, no customs duty — review later) if it does not exist.',
        'short_description'      => 'Optional. One or two plain-text sentences shown next to the price (max 1000 characters).',
        'description'            => 'Optional. Long description shown in the Description tab (HTML allowed: p, h2, h3, b, i, ul, ol, li, a…).',
        'base_price'             => 'REQUIRED. Selling price (number).',
        'original_price'         => 'Optional. Price before discount (shown struck through).',
        'cost_price'             => 'Optional. Purchase cost per unit.',
        'weight'                 => 'Optional. Weight in kg.',
        'stock'                  => 'Opening stock (whole number). Ignored when the product has variants. Default 0.',
        'is_active'              => 'Optional. yes / no. Default yes.',
        'tags'                   => 'Optional. Tag names separated by |  e.g. New|Hot. Missing ones are created.',
        'labels'                 => 'Optional. Label names separated by |. Missing ones are created.',
        'collections'            => 'Optional. Collection names separated by |. Missing ones are created.',
        'options'                => 'Optional. Product option names separated by |. Missing ones are created.',
        'sellers'                => 'Optional. Seller store names (or emails) separated by |. Must already exist.',
        'product_image_link'     => 'Optional. Google Drive link to ONE image (main product photo). Sharing must be "Anyone with the link".',
        'gallery_link'           => 'Optional. Google Drive FOLDER link with gallery images (max 30), or several image links separated by |. Sharing must be "Anyone with the link".',
        'seo_title'              => 'Optional. Custom title for Google (≈60 characters). Leave empty to use the automatic one.',
        'seo_description'        => 'Optional. Custom meta description for Google (≈150–160 characters).',
        'variant_name'           => 'Variant only. e.g. Red / XL. Leave empty for products without variants.',
        'variant_sku'            => 'Variant only. Optional SKU.',
        'variant_price'          => 'Variant only. Required when variant_name is filled.',
        'variant_original_price' => 'Variant only. Optional.',
        'variant_cost_price'     => 'Variant only. Optional.',
        'variant_stock'          => 'Variant only. Opening stock for this variant. Default 0.',
    ];

    public function template(): StreamedResponse
    {
        return $this->csv('product-import-template.csv', function ($out) {
            fputcsv($out, array_keys(self::COLUMNS));
        });
    }

    /** Field guide + every valid name the template can reference. */
    public function reference(): StreamedResponse
    {
        return $this->csv('product-import-reference.csv', function ($out) {
            fputcsv($out, ['COLUMN', 'HOW TO FILL']);
            foreach (self::COLUMNS as $col => $help) {
                fputcsv($out, [$col, $help]);
            }

            fputcsv($out, []);
            fputcsv($out, ['EXAMPLE (simple product)']);
            fputcsv($out, array_keys(self::COLUMNS));
            fputcsv($out, ['Wireless Mouse', 'Electronics', 'Accessories', 'Logitech', '', 'Silent 2.4GHz wireless mouse with 18-month battery life.', '<p>Silent 2.4GHz mouse</p>', '850', '1000', '600', '0.1', '50', 'yes', 'New|Hot', '', '', '', '', 'https://drive.google.com/file/d/FILE_ID/view', 'https://drive.google.com/drive/folders/FOLDER_ID', 'Wireless Mouse Price in Bangladesh', 'Buy the silent 2.4GHz wireless mouse at the best price in Bangladesh.', '', '', '', '', '', '']);
            fputcsv($out, ['EXAMPLE (product with 2 variants = 2 rows, same title)']);
            fputcsv($out, ['Cotton T-Shirt', 'Fashion', '', '', '', 'Soft 100% cotton everyday tee.', '<p>Plain tee</p>', '400', '', '250', '0.2', '', 'yes', '', '', '', '', '', 'https://drive.google.com/file/d/FILE_ID/view', '', '', '', 'Red / M', 'TS-RED-M', '400', '', '250', '20']);
            fputcsv($out, ['Cotton T-Shirt', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'Blue / L', 'TS-BLU-L', '420', '', '260', '15']);

            fputcsv($out, []);
            fputcsv($out, ['CATEGORY', 'SUB-CATEGORIES (separated by |)']);
            foreach (Category::with('subCategories')->orderBy('name')->get() as $cat) {
                fputcsv($out, [$cat->name, $cat->subCategories->pluck('name')->implode(' | ')]);
            }

            foreach ([
                'BRANDS'      => Brand::orderBy('name')->pluck('name'),
                'TAGS'        => ProductTag::orderBy('name')->pluck('name'),
                'LABELS'      => ProductLabel::orderBy('name')->pluck('name'),
                'COLLECTIONS' => ProductCollection::orderBy('name')->pluck('name'),
                'OPTIONS'     => ProductOption::orderBy('name')->pluck('name'),
                'SELLERS'     => Seller::orderBy('store_name')->get()->map(fn ($s) => $s->store_name ?: $s->email),
                'HS CODES'    => HsCode::orderBy('code')->pluck('code'),
            ] as $heading => $names) {
                fputcsv($out, []);
                fputcsv($out, [$heading]);
                foreach ($names as $name) {
                    fputcsv($out, [$name]);
                }
            }
        });
    }

    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        [$rows, $headerError] = $this->readCsv($request->file('file')->getRealPath());
        if ($headerError) {
            return response()->json(['message' => $headerError, 'errors' => []], 422);
        }
        if (empty($rows)) {
            return response()->json(['message' => 'The file has no product rows.', 'errors' => []], 422);
        }
        if (count($rows) > self::MAX_ROWS) {
            return response()->json(['message' => 'Too many rows (max ' . self::MAX_ROWS . ' per file). Split the file and import in parts.', 'errors' => []], 422);
        }

        $lookups = $this->lookups();
        $errors = [];
        $products = [];   // keyed by lower(title)

        foreach ($rows as $line => $row) {
            $key = Str::lower(trim($row['title']));
            if ($key === '') {
                $errors[] = ['row' => $line, 'message' => 'Title is required.'];
                continue;
            }

            $isFirst = ! isset($products[$key]);
            if ($isFirst) {
                [$data, $rowErrors] = $this->parseProduct($row, $lookups);
                foreach ($rowErrors as $e) {
                    $errors[] = ['row' => $line, 'message' => $e];
                }
                $products[$key] = ['row' => $line, 'data' => $data, 'variants' => []];
            }

            if (filled($row['variant_name'])) {
                [$variant, $variantErrors] = $this->parseVariant($row);
                foreach ($variantErrors as $e) {
                    $errors[] = ['row' => $line, 'message' => $e];
                }
                $products[$key]['variants'][] = $variant;
            } elseif (! $isFirst) {
                $errors[] = ['row' => $line, 'message' => "Duplicate title \"{$row['title']}\". Extra rows with the same title must have a variant_name."];
            }
        }

        // Titles already in the catalogue.
        $existing = Product::whereIn(DB::raw('LOWER(title)'), array_keys($products))->pluck('title');
        foreach ($existing as $title) {
            $p = $products[Str::lower($title)];
            $errors[] = ['row' => $p['row'], 'message' => "A product titled \"{$title}\" already exists."];
        }

        if ($errors) {
            usort($errors, fn ($a, $b) => $a['row'] <=> $b['row']);

            return response()->json([
                'message' => count($errors) . ' problem(s) found. Nothing was imported — fix the rows below and upload again.',
                'errors'  => array_slice($errors, 0, 300),
            ], 422);
        }

        $created = [];
        $imageImports = DB::transaction(function () use ($products, &$created) {
            [$ids, $created] = $this->createPending();
            $imageImports = [];
            foreach ($products as $p) {
                $product = $this->createProduct($this->resolvePending($p['data'], $ids), $p['variants']);

                if ($p['data']['primary_url'] || $p['data']['gallery_url']) {
                    $imageImports[] = ProductImageImport::create([
                        'product_id'  => $product->id,
                        'primary_url' => $p['data']['primary_url'],
                        'gallery_url' => $p['data']['gallery_url'],
                    ])->id;
                }
            }

            return $imageImports;
        });

        foreach ($imageImports as $id) {
            ImportProductImages::dispatch($id);
        }

        $variantCount = array_sum(array_map(fn ($p) => count($p['variants']), $products));
        $withoutImages = count($products) - count($imageImports);

        $message = count($products) . ' product(s) imported' . ($variantCount ? " with {$variantCount} variant(s)" : '') . '.';
        if ($created) {
            $message .= ' Created ' . implode(', ', array_map(fn ($n, $t) => "{$n} " . Str::plural($t, $n), $created, array_keys($created))) . '.';
            if (isset($created['HS code'])) {
                $message .= ' New HS codes use default rates (no customs duty) — review them under HS Codes.';
            }
        }
        if ($imageImports) {
            $message .= ' Images for ' . count($imageImports) . ' product(s) are downloading from Google Drive in the background — progress shows in the product list.';
        }
        if ($withoutImages) {
            $message .= " {$withoutImages} product(s) have no image links; add their images from the edit page.";
        }

        return response()->json([
            'message'        => $message,
            'imported'       => count($products),
            'image_imports'  => count($imageImports),
        ]);
    }

    /** Re-run a failed / partial Google Drive image download. */
    public function retryImages(Product $product): JsonResponse
    {
        $import = $product->latestImageImport;

        if (! $import || ! in_array($import->status, [ProductImageImport::FAILED, ProductImageImport::PARTIAL], true)) {
            return response()->json(['message' => 'Nothing to retry for this product.'], 422);
        }

        $import->update(['status' => ProductImageImport::PENDING, 'error' => null]);
        ImportProductImages::dispatch($import->id);

        return response()->json(['message' => 'Image download restarted.', 'import' => $import->fresh()]);
    }

    // ---------------------------------------------------------------------

    private function createProduct(array $data, array $variants): Product
    {
        $relations = Str::of('tag_ids label_ids collection_ids option_ids seller_ids')->explode(' ')->all();

        $product = Product::create(collect($data)->except([...$relations, 'stock', 'primary_url', 'gallery_url', 'seo'])->all() + ['stock' => 0]);

        $this->syncCatalog($product, $data);
        $this->saveSeo($product, $data['seo']);
        $this->syncVariants($product, $variants);

        if (! $variants) {
            $this->setStock(new StockItem($product->id), (int) $data['stock'], $product);
        }

        if ($data['seller_ids']) {
            $product->sellers()->sync($data['seller_ids']);
        }

        return $product;
    }

    private function parseProduct(array $row, array $lk): array
    {
        $errors = [];
        $categoryKey = Str::lower(trim($row['category']));
        $category = $lk['categories'][$categoryKey] ?? null;
        $categoryId = $category?->id;

        if (blank($row['category'])) {
            $errors[] = 'Category is required.';
        } elseif (! $category) {
            $categoryId = $this->defer('Category', $row['category'], $errors);
        }

        $subCategoryId = null;
        if (filled($row['sub_category']) && $categoryId) {
            $subKey = Str::lower(trim($row['sub_category']));
            $subCategoryId = $category ? ($lk['subCategories'][$category->id][$subKey] ?? null) : null;
            if (! $subCategoryId) {
                $subCategoryId = $this->defer('Sub-category', $row['sub_category'], $errors, $categoryKey . '|' . $subKey);
            }
        }

        if (filled($row['hs_code']) && mb_strlen($row['hs_code']) > 20) {
            $errors[] = "HS code \"{$row['hs_code']}\" is longer than 20 characters.";
        }

        $data = [
            'title'           => trim($row['title']),
            'category_id'     => $categoryId,
            'sub_category_id' => $subCategoryId,
            'brand_id'        => $this->one($row['brand'], $lk['brands'], 'Brand', $errors, create: true),
            'hs_code_id'      => $this->one($row['hs_code'], $lk['hsCodes'], 'HS code', $errors, create: true),
            'short_description' => filled($row['short_description']) ? $row['short_description'] : null,
            'description'     => filled($row['description']) ? $row['description'] : null,
            'base_price'      => $this->number($row['base_price'], 'base_price', $errors, required: true),
            'original_price'  => $this->number($row['original_price'], 'original_price', $errors),
            'cost_price'      => $this->number($row['cost_price'], 'cost_price', $errors) ?? 0,
            'weight'          => $this->number($row['weight'], 'weight', $errors),
            'stock'           => $this->integer($row['stock'], 'stock', $errors) ?? 0,
            'is_active'       => $this->boolean($row['is_active'], $errors),
            'tag_ids'         => $this->many($row['tags'], $lk['tags'], 'Tag', $errors, create: true),
            'label_ids'       => $this->many($row['labels'], $lk['labels'], 'Label', $errors, create: true),
            'collection_ids'  => $this->many($row['collections'], $lk['collections'], 'Collection', $errors, create: true),
            'option_ids'      => $this->many($row['options'], $lk['options'], 'Option', $errors, create: true),
            'seller_ids'      => $this->many($row['sellers'], $lk['sellers'], 'Seller', $errors),
        ];

        $data['primary_url'] = null;
        if (filled($row['product_image_link'])) {
            $link = GoogleDrive::parse($row['product_image_link']);
            if (! $link || $link['type'] !== 'file') {
                $errors[] = 'product_image_link must be a Google Drive link to a single image file (drive.google.com/file/d/...).';
            } else {
                $data['primary_url'] = $row['product_image_link'];
            }
        }

        $data['gallery_url'] = null;
        if (filled($row['gallery_link'])) {
            $links = array_filter(array_map('trim', explode('|', $row['gallery_link'])));
            $bad = array_filter($links, fn ($l) => ! GoogleDrive::parse($l));
            if ($bad) {
                $errors[] = 'gallery_link must be a Google Drive folder link (drive.google.com/drive/folders/...) or Drive image links separated by |.';
            } else {
                $data['gallery_url'] = implode(' | ', $links);
            }
        }

        $data['seo'] = ['meta_title' => $row['seo_title'] ?: null, 'meta_description' => $row['seo_description'] ?: null];
        if (mb_strlen((string) $row['seo_title']) > 255) {
            $errors[] = 'seo_title is longer than 255 characters.';
        }
        if (mb_strlen((string) $row['seo_description']) > 500) {
            $errors[] = 'seo_description is longer than 500 characters.';
        }

        if (mb_strlen((string) $data['short_description']) > 1000) {
            $errors[] = 'short_description is longer than 1000 characters.';
        }

        if (mb_strlen($data['title']) > 255) {
            $errors[] = 'Title is longer than 255 characters.';
        }

        return [$data, $errors];
    }

    private function parseVariant(array $row): array
    {
        $errors = [];
        $variant = [
            'name'           => trim($row['variant_name']),
            'sku'            => filled($row['variant_sku']) ? trim($row['variant_sku']) : null,
            'price'          => $this->number($row['variant_price'], 'variant_price', $errors, required: true),
            'original_price' => $this->number($row['variant_original_price'], 'variant_original_price', $errors),
            'cost_price'     => $this->number($row['variant_cost_price'], 'variant_cost_price', $errors),
            'stock'          => $this->integer($row['variant_stock'], 'variant_stock', $errors) ?? 0,
        ];

        return [$variant, $errors];
    }

    /** name(lowercase) => id maps for everything the template references by name. */
    private function lookups(): array
    {
        $map = fn (Collection $items, string $field) => $items
            ->mapWithKeys(fn ($m) => [Str::lower(trim((string) $m->{$field})) => $m->id])
            ->all();

        $sellers = [];
        foreach (Seller::get(['id', 'store_name', 'name', 'email']) as $s) {
            foreach ([$s->store_name, $s->email, $s->name] as $v) {
                if (filled($v)) {
                    $sellers[Str::lower(trim($v))] ??= $s->id;
                }
            }
        }

        $subCategories = [];
        foreach (SubCategory::get(['id', 'category_id', 'name']) as $sc) {
            $subCategories[$sc->category_id][Str::lower(trim($sc->name))] = $sc->id;
        }

        return [
            'categories'    => Category::get(['id', 'name'])->keyBy(fn ($c) => Str::lower(trim($c->name)))->all(),
            'subCategories' => $subCategories,
            'brands'        => $map(Brand::get(['id', 'name']), 'name'),
            'hsCodes'       => $map(HsCode::get(['id', 'code']), 'code'),
            'tags'          => $map(ProductTag::get(['id', 'name']), 'name'),
            'labels'        => $map(ProductLabel::get(['id', 'name']), 'name'),
            'collections'   => $map(ProductCollection::get(['id', 'name']), 'name'),
            'options'       => $map(ProductOption::get(['id', 'name']), 'name'),
            'sellers'       => $sellers,
        ];
    }

    /** @return array{0: array<int, array<string,string>>, 1: ?string} rows keyed by spreadsheet line number */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);

        if (! $header) {
            return [[], 'The file is empty.'];
        }

        // Strip UTF-8 BOM (Excel) and normalise header names.
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => Str::snake(Str::lower(trim((string) $h))), $header);

        $missing = array_diff(['title', 'category', 'base_price'], $header);
        if ($missing) {
            return [[], 'This doesn\'t look like the product template. Missing column(s): ' . implode(', ', $missing) . '. Download the template and try again.'];
        }

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // blank line
            }
            $row = array_fill_keys(array_keys(self::COLUMNS), '');
            foreach ($header as $i => $col) {
                if (array_key_exists($col, $row)) {
                    $row[$col] = $this->clean($values[$i] ?? '');
                }
            }
            $rows[$line] = $row;
        }
        fclose($handle);

        return [$rows, null];
    }

    private function clean(string $value): string
    {
        // Excel may save in Windows-1252; convert to UTF-8 when needed.
        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
        }

        return trim($value);
    }

    /** @return int|string|null an id, a NEW placeholder (when $create), or null */
    private function one(string $value, array $map, string $label, array &$errors, bool $create = false): int|string|null
    {
        if (blank($value)) {
            return null;
        }
        $id = $map[Str::lower($value)] ?? null;
        if (! $id) {
            $create ? $id = $this->defer($label, $value, $errors) : $errors[] = "{$label} \"{$value}\" not found.";
        }

        return $id;
    }

    private function many(string $value, array $map, string $label, array &$errors, bool $create = false): array
    {
        $ids = [];
        foreach (array_filter(array_map('trim', explode('|', $value)), 'strlen') as $name) {
            if ($id = $this->one($name, $map, $label, $errors, $create)) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /** Remember a missing name so it is created at import time; returns its placeholder. */
    private function defer(string $type, string $name, array &$errors, ?string $key = null): ?string
    {
        $name = trim($name);
        if (mb_strlen($name) > 255) {
            $errors[] = "{$type} \"{$name}\" is longer than 255 characters.";

            return null;
        }
        $key ??= Str::lower($name);
        $this->pending[$type][$key] ??= $name;

        return self::NEW . $type . ':' . $key;
    }

    /**
     * Create every deferred record (categories before their sub-categories).
     *
     * @return array{0: array<string,int>, 1: array<string,int>} placeholder => id, and type => count created
     */
    private function createPending(): array
    {
        $ids = [];
        $counts = [];
        $slug = function (string $model, string $name): string {
            $base = Str::slug($name) ?: Str::lower(Str::random(8));
            $slug = $base;
            for ($i = 2; $model::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }

            return $slug;
        };

        $makers = [
            'Category'     => fn ($name) => Category::create(['name' => $name]),
            'Sub-category' => function ($name, $key) use (&$ids) {
                $categoryKey = Str::before($key, '|');
                $categoryId = $ids[self::NEW . 'Category:' . $categoryKey]
                    ?? Category::whereRaw('LOWER(TRIM(name)) = ?', [$categoryKey])->value('id');

                return SubCategory::create(['category_id' => $categoryId, 'name' => $name]);
            },
            'Brand'        => fn ($name) => Brand::create(['name' => $name, 'slug' => $slug(Brand::class, $name)]),
            'HS code'      => fn ($name) => HsCode::create(['code' => $name, 'description' => 'Added by product import']),
            'Tag'          => fn ($name) => ProductTag::create(['name' => $name, 'slug' => $slug(ProductTag::class, $name)]),
            'Label'        => fn ($name) => ProductLabel::create(['name' => $name]),
            'Collection'   => fn ($name) => ProductCollection::create(['name' => $name, 'slug' => $slug(ProductCollection::class, $name)]),
            'Option'       => fn ($name) => ProductOption::create(['name' => $name]),
        ];

        foreach ($makers as $type => $make) {
            foreach ($this->pending[$type] ?? [] as $key => $name) {
                $ids[self::NEW . $type . ':' . $key] = $make($name, $key)->id;
                $counts[$type] = ($counts[$type] ?? 0) + 1;
            }
        }

        return [$ids, $counts];
    }

    /** Swap NEW placeholders in parsed product data for the ids just created. */
    private function resolvePending(array $data, array $ids): array
    {
        $swap = fn ($v) => is_string($v) && str_starts_with($v, self::NEW) ? $ids[$v] : $v;

        foreach (['category_id', 'sub_category_id', 'brand_id', 'hs_code_id'] as $field) {
            $data[$field] = $swap($data[$field]);
        }
        foreach (['tag_ids', 'label_ids', 'collection_ids', 'option_ids'] as $field) {
            $data[$field] = array_map($swap, $data[$field]);
        }

        return $data;
    }

    private function number(string $value, string $field, array &$errors, bool $required = false): ?float
    {
        $value = str_replace([',', ' '], '', $value);
        if ($value === '') {
            if ($required) {
                $errors[] = "{$field} is required.";
            }

            return null;
        }
        if (! is_numeric($value) || $value < 0) {
            $errors[] = "{$field} must be a number of 0 or more (got \"{$value}\").";

            return null;
        }

        return (float) $value;
    }

    private function integer(string $value, string $field, array &$errors): ?int
    {
        $value = str_replace([',', ' '], '', $value);
        if ($value === '') {
            return null;
        }
        if (! ctype_digit($value)) {
            $errors[] = "{$field} must be a whole number of 0 or more (got \"{$value}\").";

            return null;
        }

        return (int) $value;
    }

    private function boolean(string $value, array &$errors): bool
    {
        $v = Str::lower($value);
        if ($v === '' || in_array($v, ['yes', 'y', '1', 'true', 'active'], true)) {
            return true;
        }
        if (in_array($v, ['no', 'n', '0', 'false', 'inactive'], true)) {
            return false;
        }
        $errors[] = "is_active must be yes or no (got \"{$value}\").";

        return true;
    }

    private function csv(string $filename, callable $write): StreamedResponse
    {
        return response()->streamDownload(function () use ($write) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows non-English text correctly
            $write($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
