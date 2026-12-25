<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Admin\Concerns\SavesProducts;
use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Inventory\StockItem;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * A seller's own listings. Every new or edited product waits for an admin's review
 * before it shows in the shop; changing only the stock keeps it live.
 */
class ProductController extends Controller
{
    use RunsBulkActions, SavesProducts;

    public const REVIEW = ['pending' => 'Waiting for review', 'approved' => 'Live', 'rejected' => 'Rejected'];

    public function index(Request $request)
    {
        $products = $this->seller()->ownProducts()
            ->with(['images' => fn ($q) => $q->orderByDesc('is_primary')])
            ->when($request->filled('status'), fn ($q) => $q->where('review_status', $request->string('status')))
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%' . $request->string('search') . '%'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Product $product) => [
                'id' => $product->id,
                'title' => $product->title,
                'slug' => $product->slug,
                'image' => $product->images->first()?->image_url,
                'base_price' => (float) $product->base_price,
                'stock' => (int) $product->stock,
                'sold' => (int) $product->sold,
                'is_active' => (bool) $product->is_active,
                'review_status' => $product->review_status,
                'review_note' => $product->review_note,
            ]);

        return Inertia::render('seller/products/Index', [
            'products' => $products,
            'filters' => $request->only(['status', 'search']),
            'statuses' => self::REVIEW,
        ]);
    }

    public function create()
    {
        return Inertia::render('seller/products/Form', ['product' => null] + $this->formOptions());
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request, creating: true);
        $seller = $this->seller();

        DB::transaction(function () use ($validated, $request, $seller) {
            $product = Product::create($this->details($validated) + [
                'seller_id' => $seller->id,
                'stock' => 0,
                'cost_price' => 0,
                'is_draft' => false,
                'is_retail' => true,
                'is_wholesale' => true,
            ] + $this->forReview());
            $product->sellers()->syncWithoutDetaching([$seller->id]);
            $this->setStock(new StockItem($product->id), (int) $validated['stock'], $product);
            $this->saveImages($request, $product);
        });

        return redirect()->route('seller.products.index')->with('success', 'Product submitted. It goes live once an admin approves it.');
    }

    public function edit(int $product)
    {
        $product = $this->find($product)->load(['images' => fn ($q) => $q->orderByDesc('is_primary')]);

        return Inertia::render('seller/products/Form', [
            'product' => [
                'id' => $product->id,
                'title' => $product->title,
                'category_id' => $product->category_id,
                'sub_category_id' => $product->sub_category_id,
                'base_price' => (float) $product->base_price,
                'original_price' => $product->original_price !== null ? (float) $product->original_price : null,
                'stock' => (int) $product->stock,
                'weight' => $product->weight !== null ? (float) $product->weight : null,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'review_status' => $product->review_status,
                'review_note' => $product->review_note,
                'images' => $product->images->map(fn ($image) => ['id' => $image->id, 'url' => $image->image_url, 'is_primary' => (bool) $image->is_primary])->values(),
                'has_variants' => $product->variants()->exists(),
            ],
        ] + $this->formOptions());
    }

    public function update(Request $request, int $product)
    {
        $product = $this->find($product);
        $validated = $this->validated($request, creating: false);

        DB::transaction(function () use ($product, $validated, $request) {
            $product->update($this->details($validated) + $this->forReview());
            if ($product->variants()->doesntExist()) {
                $this->setStock(new StockItem($product->id), (int) $validated['stock'], $product);
            }
            $product->images()->whereIn('id', $validated['removed_image_ids'] ?? [])->delete();
            $this->saveImages($request, $product);

            if ($product->images()->doesntExist()) {
                throw ValidationException::withMessages(['images' => 'Keep at least one photo.']);
            }
        });

        return redirect()->route('seller.products.index')->with('success', 'Changes submitted. The product is hidden until an admin approves them.');
    }

    /** Stock alone can change without a new review. */
    public function stock(Request $request, int $product)
    {
        $product = $this->find($product);
        $validated = $request->validate(['stock' => ['required', 'integer', 'min:0', 'max:1000000']]);
        abort_if($product->variants()->exists(), 422, 'This product has variants; ask the marketplace team to change their stock.');

        $this->setStock(new StockItem($product->id), (int) $validated['stock'], $product);

        return back()->with('success', 'Stock updated.');
    }

    public function destroy(int $product)
    {
        $this->find($product)->delete();

        return redirect()->route('seller.products.index')->with('success', 'Product removed.');
    }

    /** Bulk action on the ticked products; only the seller's own can be found. */
    public function bulk(Request $request)
    {
        return $this->runBulk($request, fn ($ids) => $this->seller()->ownProducts()->findMany($ids), [
            'delete' => ['removed', fn (Product $product) => $product->delete()],
        ], 'product');
    }

    private function seller(): \App\Models\Seller
    {
        return Auth::guard('seller')->user();
    }

    /** Only the seller's own products can be opened; anything else is a 404. */
    private function find(int $id): Product
    {
        return $this->seller()->ownProducts()->findOrFail($id);
    }

    private function forReview(): array
    {
        return ['review_status' => 'pending', 'review_note' => null, 'is_active' => false];
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'sub_category_id' => ['nullable', 'exists:sub_categories,id'],
            'base_price' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'original_price' => ['nullable', 'numeric', 'gte:base_price', 'max:100000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:50000'],
            'images' => [$creating ? 'required' : 'nullable', 'array', 'max:10'],
            'images.*' => ['image', 'max:10240'],
            'removed_image_ids' => ['nullable', 'array'],
            'removed_image_ids.*' => ['integer'],
        ], ['images.required' => 'Add at least one photo.']);
    }

    private function details(array $validated): array
    {
        return collect($validated)->only([
            'title', 'category_id', 'sub_category_id', 'base_price', 'original_price', 'weight', 'short_description', 'description',
        ])->all();
    }

    private function saveImages(Request $request, Product $product): void
    {
        foreach ((array) $request->file('images', []) as $file) {
            $product->images()->create(['image_path' => Media::storeUpload($file, 'products')->path, 'is_primary' => false]);
        }
        if ($product->images()->where('is_primary', true)->doesntExist()) {
            $product->images()->oldest('id')->first()?->update(['is_primary' => true]);
        }
    }

    private function formOptions(): array
    {
        return [
            'categories' => Category::with('subCategories:id,category_id,name')->orderBy('name')->get(['id', 'name']),
        ];
    }
}
