<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Admin\Concerns\SavesProducts;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\HsCode;
use App\Models\ProductCollection;
use App\Models\ProductLabel;
use App\Models\ProductOption;
use App\Models\ProductTag;
use App\Models\SpecTable;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use App\Inventory\Stock;
use App\Inventory\Costing;
use App\Inventory\StockItem;
use App\Inventory\StockLevel;
use App\Inventory\StockValuation;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use App\Models\Media;
use App\Rules\MediaImage;
use App\Support\MediaInput;

class ProductController extends Controller
{
    use RunsBulkActions;

    use SavesProducts;

    /** Form keys that fill pivot tables rather than product columns. */
    private const RELATIONS = ['tag_ids', 'label_ids', 'collection_ids', 'option_ids'];

    private const STOCK_FILTERS = ['in_stock' => 'In stock', ...StockLevel::FILTERS];

    public function index(Request $request)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            $filters = $request->validate([
                'search' => 'nullable|string|max:255',
                'category_id' => 'nullable|integer',
                'sub_category_id' => 'nullable|integer',
                'brand_id' => 'nullable|integer',
                'tag_id' => 'nullable|integer',
                'status' => ['nullable', Rule::in(array_keys(Product::STATUSES))],
                'stock' => ['nullable', Rule::in(array_keys(self::STOCK_FILTERS))],
                'price_min' => 'nullable|numeric|min:0',
                'price_max' => 'nullable|numeric|min:0',
            ]);

            $products = $this->filtered($filters)
                ->withSum('variants as variants_stock', 'stock')
                ->with(['category', 'subCategory', 'sellers', 'images' => fn ($q) => $q->orderByDesc('is_primary'), 'latestImageImport'])
                ->when($request->boolean('trash'), fn ($q) => $q->onlyTrashed()->withExists('orderItems as has_orders')->latest('deleted_at'), fn ($q) => $q->latest())
                ->paginate(15)
                ->withQueryString();
            return response()->json(['products' => $products]);
        }

        $sellers = Seller::select('id', 'name', 'store_name')->latest()->get();

        return Inertia::render('admin/products/Index', [
            'sellers' => $sellers,
            'trashDays' => Product::TRASH_DAYS,
            'filterOptions' => [
                'categories' => Category::with('subCategories:id,category_id,name')->orderBy('name')->get(['id', 'name']),
                'brands' => Brand::orderBy('name')->get(['id', 'name']),
                'tags' => ProductTag::orderBy('name')->get(['id', 'name']),
                'statuses' => Product::STATUSES,
                'stock' => self::STOCK_FILTERS,
            ],
        ]);
    }

    /** @param array<string, mixed> $filters validated list filters; blank ones are ignored */
    private function filtered(array $filters): Builder
    {
        $has = fn (string $key) => filled($filters[$key] ?? null);
        $query = Product::query();

        foreach (['category_id', 'sub_category_id', 'brand_id'] as $column) {
            $query->when($has($column), fn ($q) => $q->where($column, $filters[$column]));
        }

        return $query
            ->when($has('search'), function ($q) use ($filters) {
                $like = '%' . trim($filters['search']) . '%';
                $q->where(fn ($q) => $q->where('title', 'like', $like)
                    ->orWhere('external_id', 'like', $like)
                    ->orWhereHas('variants', fn ($q) => $q->where('sku', 'like', $like)));
            })
            ->when($has('tag_id'), fn ($q) => $q->whereHas('tags', fn ($q) => $q->whereKey($filters['tag_id'])))
            ->when($has('status'), fn ($q) => $q->whereStatus($filters['status']))
            ->when($has('stock'), fn ($q) => StockLevel::whereProductTotal($q, $filters['stock']))
            ->when($has('price_min'), fn ($q) => $q->where('base_price', '>=', $filters['price_min']))
            ->when($has('price_max'), fn ($q) => $q->where('base_price', '<=', $filters['price_max']));
    }

    public function create(Request $request)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            return response()->json($this->formOptions());
        }
        
        return Inertia::render('admin/products/CreateEdit');
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules($request));
        $this->requireChannel($validated);

        // Stock enters through the default warehouse so it shows in the movement ledger.
        $product = DB::transaction(function () use ($validated) {
            $product = Product::create($this->productData($validated) + [
                'stock' => 0,
                'is_retail' => true,
                'is_wholesale' => true,
                'wholesale_min_qty' => 1,
            ]);
            $this->syncCatalog($product, $validated);
            $this->saveSeo($product, $validated['seo'] ?? null);
            $this->syncVariants($product, $validated['variants'] ?? []);
            if ($product->variants()->doesntExist()) {
                $this->setStock(new StockItem($product->id), (int) $validated['stock'], $product);
            }

            return $product;
        });

        if ($request->has('seller_ids')) {
            $product->sellers()->sync($request->seller_ids);
        }

        $this->saveImages($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully.');
    }

    public function edit(Request $request, Product $product)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            $product->load(['images', 'variants', 'sellers', 'tags:id', 'labels:id', 'collections:id', 'options:id', 'seo']);
            return response()->json($this->formOptions() + ['product' => $product]);
        }

        return Inertia::render('admin/products/CreateEdit', [
            'productId' => $product->slug
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate($this->rules($request));
        $this->requireChannel($validated);

        DB::transaction(function () use ($product, $validated, $request) {
            $product->update($this->productData($validated));
            $this->syncCatalog($product, $validated);
            $this->saveSeo($product, $validated['seo'] ?? null);
            $this->syncVariants($product, $request->has('variants') ? $validated['variants'] ?? [] : []);
            if ($product->variants()->doesntExist()) {
                $this->setStock(new StockItem($product->id), (int) $validated['stock'], $product);
            }
            Costing::catchUpProduct($product);
        });

        if ($request->has('seller_ids')) {
            $product->sellers()->sync($request->seller_ids);
        } else {
            $product->sellers()->sync([]);
        }

        // Photos the admin removed on the form (the files stay in the media library)
        $product->images()->whereIn('id', $validated['removed_image_ids'] ?? [])->delete();

        $this->saveImages($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    /** Copies the product into a new draft and opens it, ready to change. */
    public function duplicate(Product $product)
    {
        return redirect()->route('admin.products.edit', $product->duplicate())->with('success', 'Product duplicated as a draft.');
    }

    public function destroy(Product $product)
    {
        // Moves it to Trash; products:purge-trash removes it for good later.
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product moved to Trash.');
    }

    public function restore(int $id)
    {
        Product::onlyTrashed()->findOrFail($id)->restore();

        return redirect()->route('admin.products.index')->with('success', 'Product restored.');
    }

    /**
     * Permanently deletes what is in Trash, except ordered products. Works in batches, as
     * each product's image files go too: the page calls it again while "remaining" is above 0.
     */
    public function clearTrash()
    {
        $products = Product::purgeable()->orderBy('id')->limit(50)->get();
        $products->each(fn (Product $product) => $product->forceDelete());

        return response()->json([
            'deleted' => $products->count(),
            'remaining' => Product::purgeable()->count(),
            'kept' => Product::onlyTrashed()->whereHas('orderItems')->count(),
        ]);
    }

    private function formOptions(): array
    {
        return [
            'categories' => Category::with('subCategories')->get(),
            'sellers' => Seller::select('id', 'name', 'store_name')->latest()->get(),
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'hsCodes' => HsCode::orderBy('code')->get(['id', 'code', 'description']),
            'tags' => ProductTag::orderBy('name')->get(['id', 'name']),
            'labels' => ProductLabel::orderBy('name')->get(['id', 'name']),
            'collections' => ProductCollection::orderBy('name')->get(['id', 'name']),
            'options' => ProductOption::orderBy('name')->get(['id', 'name', 'type', 'is_required']),
            'specTables' => SpecTable::with('specGroups.specAttributes')->orderBy('name')->get()
                ->map(fn ($table) => [
                    'id' => $table->id,
                    'name' => $table->name,
                    'groups' => $table->specGroups->map(fn ($group) => [
                        'name' => $group->name,
                        'attributes' => $group->specAttributes->map->only(['id', 'name', 'type', 'options', 'default_value'])->values(),
                    ])->values(),
                ]),
        ];
    }

    private function rules(Request $request): array
    {
        // FormData sends booleans as "true"/"false", which the boolean rule rejects.
        foreach (['is_active', 'is_retail', 'is_wholesale'] as $flag) {
            if ($request->has($flag)) {
                $request->merge([$flag => $request->boolean($flag)]);
            }
        }

        return [
            'category_id' => 'required|exists:categories,id',
            'sub_category_id' => ['nullable', Rule::exists('sub_categories', 'id')->where('category_id', $request->input('category_id'))],
            'title' => 'required|string|max:255',
            'short_description' => 'nullable|string|max:1000',
            'review_note' => 'nullable|string|max:1000',
            'description' => 'nullable|string',
            'base_price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0|max:10000',
            'stock' => 'required|integer|min:0',
            'status' => ['nullable', Rule::in(array_keys(Product::STATUSES))],
            'is_active' => 'boolean',
            'is_retail' => 'boolean',
            'is_wholesale' => 'boolean',
            'wholesale_min_qty' => 'nullable|integer|min:1|max:1000000',
            'retail_url' => 'nullable|url:http,https|max:2048',
            'wholesale_url' => 'nullable|url:http,https|max:2048',
            'local_delivery_time' => 'nullable|string|max:100',
            'air_delivery_time' => 'nullable|string|max:100',
            'sea_delivery_time' => 'nullable|string|max:100',
            'attributes' => 'nullable|array',
            'attributes.*.name' => 'required|string|max:100',
            'attributes.*.values' => 'required|array',
            'attributes.*.values.*' => 'string|max:100',
            'variants' => 'array',
            'variants.*.id' => 'nullable|integer',
            'variants.*.name' => 'required|string|max:255',
            'variants.*.sku' => 'nullable|string|max:100',
            'variants.*.price' => 'required|numeric|min:0',
            'variants.*.original_price' => 'nullable|numeric|min:0',
            'variants.*.stock' => 'required|integer|min:0',
            'variants.*.cost_price' => 'nullable|numeric|min:0',
            'seller_ids' => 'nullable|array',
            'seller_ids.*' => 'exists:sellers,id',
            'primary_image' => ['nullable', new MediaImage(10240)],
            'gallery_images' => 'nullable|array|max:50',
            'gallery_images.*' => [new MediaImage(10240)],
            'primary_image_alt' => 'nullable|string|max:255',
            'gallery_image_alts' => 'nullable|array',
            'gallery_image_alts.*' => 'nullable|string|max:255',
            'image_alts' => 'nullable|array', // current photos: id => text
            'image_alts.*' => 'nullable|string|max:255',
            'removed_image_ids' => 'nullable|array',
            'removed_image_ids.*' => 'integer',
            ...$this->catalogRules(),
            ...$this->seoRules(),
        ];
    }

    /** A product must stay visible on at least one website. */
    private function requireChannel(array $validated): void
    {
        if (! ($validated['is_retail'] ?? true) && ! ($validated['is_wholesale'] ?? true)) {
            throw ValidationException::withMessages([
                'is_retail' => 'Choose at least one website: retail or wholesale.',
            ]);
        }
    }

    /** Product columns from the validated form. Attributes left out of the form are cleared. */
    private function productData(array $validated): array
    {
        $data = Arr::except($validated, ['stock', 'status', 'variants', 'seo', 'seller_ids', 'primary_image', 'primary_image_alt', 'gallery_images', 'gallery_image_alts', 'image_alts', 'removed_image_ids', ...self::RELATIONS]);

        $data = array_merge($data, ['cost_price' => $validated['cost_price'] ?? 0]);

        if (filled($validated['status'] ?? null)) {
            $data['is_active'] = $validated['status'] === 'active';
            $data['is_draft'] = $validated['status'] === 'draft';
        }

        if (array_key_exists('wholesale_min_qty', $data)) {
            $data['wholesale_min_qty'] = max(1, (int) $data['wholesale_min_qty']);
        }

        // A buy link is kept only while the product is on the website it points to.
        foreach (['retail_url' => 'is_retail', 'wholesale_url' => 'is_wholesale'] as $link => $channel) {
            if (array_key_exists($link, $data) && ! ($validated[$channel] ?? true)) {
                $data[$link] = null;
            }
        }

        return ['attributes' => null] + $data;
    }

    /**
     * Attach the thumbnail and gallery photos sent with the form: uploads, or paths
     * picked from the media library, each with its alt text. A new thumbnail replaces
     * the current one.
     */
    private function saveImages(Request $request, Product $product): void
    {
        $alts = Arr::wrap($request->input('image_alts', []));
        foreach ($product->images()->whereKey(array_keys($alts))->get() as $image) {
            $image->update(['alt_text' => $alts[$image->id]]);
        }

        $primary = MediaInput::resolve($request, 'primary_image', 'products');
        if (is_string($primary)) {
            $product->images()->where('is_primary', true)->where('image_path', '!=', $primary)->delete();
            $product->images()->updateOrCreate(['image_path' => $primary], ['is_primary' => true] + array_filter(['alt_text' => $request->input('primary_image_alt')]));
        }

        $gallery = array_merge(
            array_map(fn ($file) => Media::storeUpload($file, 'products')->path, Arr::wrap($request->file('gallery_images', []))),
            array_filter(Arr::wrap($request->input('gallery_images', [])), fn ($path) => is_string($path) && $path !== ''),
        );
        // Alt texts share their index with the library paths.
        $galleryAlts = [];
        foreach (Arr::wrap($request->input('gallery_images', [])) as $index => $path) {
            $galleryAlts[(string) $path] ??= $request->input("gallery_image_alts.{$index}");
        }
        $existing = $product->images()->pluck('image_path')->all();
        foreach (array_unique(array_diff($gallery, $existing)) as $path) {
            $product->images()->create(['image_path' => $path, 'is_primary' => false, 'alt_text' => $galleryAlts[$path] ?? null]);
        }

        // Keep one photo as the thumbnail if the primary was removed
        if ($product->images()->where('is_primary', true)->doesntExist()) {
            $product->images()->oldest('id')->first()?->update(['is_primary' => true]);
        }
    }

    private function catalogRules(): array
    {
        return [
            'brand_id' => 'nullable|exists:brands,id',
            'hs_code_id' => 'nullable|exists:hs_codes,id',
            'spec_table_id' => 'nullable|exists:spec_tables,id',
            'spec_values' => 'nullable|array',
            'spec_values.*' => 'nullable',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:product_tags,id',
            'label_ids' => 'nullable|array',
            'label_ids.*' => 'exists:product_labels,id',
            'collection_ids' => 'nullable|array',
            'collection_ids.*' => 'exists:product_collections,id',
            'option_ids' => 'nullable|array',
            'option_ids.*' => 'exists:product_options,id',
        ];
    }

    /**
     * Updates variants in place, so their stock records and order history stay
     * attached. Variants missing from the form are removed.
     */

    /** Brings total stock to $target with an adjustment in the default warehouse. */

    /** Bulk action on the products ticked in the list or in Trash. */
    public function bulk(Request $request)
    {
        return $this->runBulk($request, fn ($ids) => Product::withTrashed()->findMany($ids), [
            'activate' => ['activated', fn (Product $product) => match (true) {
                $product->trashed() => 'Restore it from Trash first.',
                // A seller's product goes live through its review.
                in_array($product->review_status, ['pending', 'rejected'], true) => 'Seller products must be approved first.',
                default => $product->update(['is_active' => true]),
            }],
            'deactivate' => ['deactivated', fn (Product $product) => $product->update(['is_active' => false, 'is_draft' => false])],
            'draft' => ['moved to drafts', fn (Product $product) => $product->update(['is_draft' => true])],
            'trash' => ['moved to Trash', fn (Product $product) => $product->trashed() ?: $product->delete()],
            'restore' => ['restored', fn (Product $product) => $product->restore()],
        ], 'product');
    }
}
