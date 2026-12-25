<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\SeoMeta;
use App\Models\SeoNotFoundLog;
use App\Models\SeoRedirect;
use App\Models\Seller;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Rules\MediaImage;
use App\Support\MediaInput;
use Inertia\Inertia;

/**
 * SEO manager: per-record meta title/description/keywords, social image,
 * canonical, noindex and extra page text for products, categories, pages and stores.
 */
class SeoManagerController extends Controller
{
    use RunsBulkActions;

    private const TYPES = [
        'products'   => [Product::class, 'title'],
        'categories' => [Category::class, 'name'],
        'pages'      => [Page::class, 'title'],
        'stores'     => [Seller::class, 'store_name'],
    ];

    public function index(Request $request)
    {
        if ($request->ajax() && ! $request->header('X-Inertia')) {
            return $this->list($request);
        }

        return Inertia::render('admin/seo/Manager', [
            'summary' => $this->summary(),
            'defaults' => [
                'site'         => Seo::siteName(),
                'titleTemplate'=> Seo::get('seo_title_template'),
                'separator'    => Seo::get('seo_title_separator', '|'),
            ],
        ]);
    }

    public function update(Request $request, string $type, int $id): JsonResponse
    {
        $model = $this->find($type, $id);

        $data = $request->validate([
            'meta_title'       => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords'    => ['nullable', 'string', 'max:500'],
            'focus_keyword'    => ['nullable', 'string', 'max:255'],
            'canonical_url'    => ['nullable', 'url', 'max:500'],
            'noindex'          => ['boolean'],
            'nofollow'         => ['boolean'],
            'seo_content'      => ['nullable', 'string', 'max:50000'],
            'og_image'         => ['nullable', new MediaImage(4096)],
            'remove_og_image'  => ['boolean'],
        ]);

        $meta = $model->seo()->firstOrNew();
        $meta->fill(collect($data)->except(['og_image', 'remove_og_image'])->all());
        $meta->seo_content = filled($data['seo_content'] ?? null) ? \App\Support\HtmlSanitizer::clean($data['seo_content']) : null;

        $ogImage = $request->boolean('remove_og_image') ? null : MediaInput::resolve($request, 'og_image', 'seo');
        if ($ogImage !== false) {
            $meta->og_image = $ogImage;
        }

        $model->seo()->save($meta);
        $model->touch(); // refresh sitemap lastmod + IndexNow ping

        return response()->json(['message' => 'SEO saved.', 'row' => $this->row($type, $model->fresh('seo'))]);
    }

    /** Hides the ticked pages from search engines, or lets them back in. */
    public function bulk(Request $request, string $type): JsonResponse
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $set = fn (bool $noindex) => function (Model $model) use ($noindex) {
            $model->seo()->updateOrCreate([], ['noindex' => $noindex]);
            $model->touch(); // refresh sitemap lastmod + IndexNow ping
        };

        return $this->runBulk($request, fn ($ids) => self::TYPES[$type][0]::findMany($ids), [
            'noindex' => ['hidden from search engines', $set(true)],
            'index' => ['shown to search engines', $set(false)],
        ], 'page');
    }

    // ------------------------------------------------------------------

    private function list(Request $request): JsonResponse
    {
        $type = $request->query('type', 'products');
        abort_unless(isset(self::TYPES[$type]), 404);
        [$class, $nameField] = self::TYPES[$type];

        $query = $class::query()->with('seo');

        if ($search = trim((string) $request->query('search'))) {
            $query->where($nameField, 'like', "%{$search}%");
        }

        match ($request->query('filter')) {
            'missing_title'       => $query->whereDoesntHave('seo', fn ($q) => $q->whereNotNull('meta_title')->where('meta_title', '!=', '')),
            'missing_description' => $query->whereDoesntHave('seo', fn ($q) => $q->whereNotNull('meta_description')->where('meta_description', '!=', '')),
            'noindex'             => $query->whereHas('seo', fn ($q) => $q->where('noindex', true)),
            default               => null,
        };

        if ($type === 'products') {
            $query->with(['images' => fn ($q) => $q->orderByDesc('is_primary'), 'category']);
        }

        $page = $query->latest('id')->paginate(20)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn ($m) => $this->row($type, $m))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    private function row(string $type, Model $m): array
    {
        $nameField = self::TYPES[$type][1];
        $seo = $m->seo;

        $fallbackDescription = match ($type) {
            'products'   => Seo::get('seo_product_description_template')
                ? Seo::fill(Seo::get('seo_product_description_template'), ['title' => $m->title, 'category' => $m->category?->name, 'brand' => null, 'price' => \App\Support\Money::format($m->base_price, true)])
                : (Seo::plain($m->description) ?: "Buy {$m->title} at " . \App\Support\Money::format($m->base_price, true) . '.'),
            'categories' => Seo::fill(Seo::get('seo_category_description_template', ''), ['name' => $m->name]),
            'pages'      => $m->meta_description ?: Seo::plain($m->content),
            'stores'     => $m->description ? Seo::plain($m->description) : Seo::fill(Seo::get('seo_store_description_template', ''), ['name' => $m->store_name]),
        };

        $fallbackTitle = match ($type) {
            'products'   => Seo::fill(Seo::get('seo_product_title_template', '{title}'), ['title' => $m->title, 'category' => $m->category?->name, 'brand' => null, 'price' => '']),
            'categories' => Seo::fill(Seo::get('seo_category_title_template', '{name}'), ['name' => $m->name]),
            'pages'      => $m->meta_title ?: $m->title,
            default      => $m->{$nameField},
        };

        return [
            'id'          => $m->id,
            'name'        => $m->{$nameField} ?: ('#' . $m->id),
            'url'         => rescue(fn () => $m->seoUrl(), null, false),
            'image'       => $type === 'products' ? $m->images->first()?->image_url : null,
            'is_public'   => match ($type) {
                'products' => (bool) $m->is_active,
                'pages'    => (bool) $m->is_published,
                'stores'   => $m->store_status === 'published' && $m->verified_at,
                default    => true,
            },
            'fallback'    => ['title' => $fallbackTitle, 'description' => $fallbackDescription],
            'seo'         => [
                'meta_title'       => $seo?->meta_title,
                'meta_description' => $seo?->meta_description,
                'meta_keywords'    => $seo?->meta_keywords,
                'focus_keyword'    => $seo?->focus_keyword,
                'canonical_url'    => $seo?->canonical_url,
                'noindex'          => (bool) $seo?->noindex,
                'nofollow'         => (bool) $seo?->nofollow,
                'seo_content'      => $seo?->seo_content,
                'og_image'         => $seo?->og_image,
                'og_image_url'     => $seo?->og_image_url,
            ],
            'content_text' => $type === 'products' ? Seo::plain($m->description, 3000) : ($type === 'pages' ? Seo::plain($m->content, 3000) : ''),
        ];
    }

    private function summary(): array
    {
        $count = fn (string $class, ?callable $scope = null) => tap($class::query(), fn (Builder $q) => $scope && $scope($q))->count();
        $missingDescription = fn (Builder $q) => $q->whereDoesntHave('seo', fn ($s) => $s->whereNotNull('meta_description')->where('meta_description', '!=', ''));

        return [
            'products'          => $count(Product::class, fn ($q) => $q->where('is_active', true)),
            'products_no_desc'  => $count(Product::class, fn ($q) => $missingDescription($q->where('is_active', true))),
            'products_no_image' => Product::where('is_active', true)->doesntHave('images')->count(),
            'categories'        => Category::count(),
            'categories_no_desc'=> $count(Category::class, $missingDescription),
            'noindex'           => SeoMeta::where('noindex', true)->count(),
            'redirects'         => SeoRedirect::where('is_active', true)->count(),
            'not_found'         => SeoNotFoundLog::count(),
            'not_found_hits'    => (int) SeoNotFoundLog::sum('hits'),
            'checks'            => $this->checks(),
        ];
    }

    /** Site-wide setup checklist. */
    private function checks(): array
    {
        return [
            ['label' => 'Google Search Console verified', 'ok' => filled(Seo::get('seo_google_verification')), 'hint' => 'SEO settings → Search console verification'],
            ['label' => 'Bing Webmaster Tools verified', 'ok' => filled(Seo::get('seo_bing_verification')), 'hint' => 'SEO settings → Search console verification'],
            ['label' => 'Analytics connected (GA4 or Tag Manager)', 'ok' => filled(Seo::get('seo_ga4_id')) || filled(Seo::get('seo_gtm_id')), 'hint' => 'SEO settings → Analytics & tracking'],
            ['label' => 'Home page meta description set', 'ok' => filled(Seo::get('seo_home_description')), 'hint' => 'SEO settings → Titles & meta'],
            ['label' => 'Default social share image set', 'ok' => filled(Seo::get('seo_default_og_image')), 'hint' => 'SEO settings → Titles & meta'],
            ['label' => 'Business address for schema', 'ok' => filled(Seo::get('seo_org_city')), 'hint' => 'SEO settings → Structured data'],
            ['label' => 'Site is visible to search engines', 'ok' => ! Seo::enabled('seo_discourage_indexing'), 'hint' => 'SEO settings → Indexing (turn off "Hide the whole site")'],
            ['label' => 'IndexNow instant indexing on', 'ok' => \App\Support\IndexNow::active(), 'hint' => 'SEO settings → Feeds & instant indexing'],
            ['label' => 'HTTPS', 'ok' => str_starts_with(config('app.url'), 'https://'), 'hint' => 'Set APP_URL=https://… in .env'],
            ['label' => 'Debug mode off', 'ok' => ! config('app.debug'), 'hint' => 'Set APP_DEBUG=false in .env'],
        ];
    }

    private function find(string $type, int $id): Model
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type][0]::findOrFail($id);
    }
}
