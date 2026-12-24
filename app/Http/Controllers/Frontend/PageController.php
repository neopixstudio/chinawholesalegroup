<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function show(Request $request, Page $page)
    {
        abort_unless($page->is_published, 404);

        // One address per page: built-in pages live at /about, /privacy-policy, ...
        if ($page->isBuiltIn()) {
            return redirect()->to(self::withQuery($page->seoUrl(), $request), 301);
        }

        return view('frontend.pages.show', ['page' => $page]);
    }

    /** About and the policies: the editable page with that slug, else the original template. */
    public function builtIn(Request $request)
    {
        $route = $request->route();
        $slug = $route->defaults['slug'] ?? '';
        $aliases = (array) ($route->defaults['aliases'] ?? []);
        $slugs = array_values(array_unique(array_filter(array_merge([$slug], $aliases))));

        $page = Page::published()->whereIn('slug', $slugs)->first();

        // Cross-fallback for shipping and refund policies
        if (! $page && in_array($slug, ['shipping-policy', 'refund-policy'])) {
            $page = Page::published()->where('slug', 'shipping-return-policy')->first();
        }

        $fallback = $route->defaults['fallback'] ?? 'frontend.pages.show';

        if ($page) {
            return view('frontend.pages.show', ['page' => $page]);
        }

        return view()->exists($fallback)
            ? view($fallback)
            : abort(404);
    }

    /** Old/alias address -> 301 to the main one, keeping ?utm_… and other query parameters. */
    public function alias(Request $request)
    {
        return redirect()->to(self::withQuery(url($request->route()->defaults['to']), $request), 301);
    }

    private static function withQuery(string $url, Request $request): string
    {
        $query = (string) $request->server('QUERY_STRING');

        return $query ? $url . (str_contains($url, '?') ? '&' : '?') . $query : $url;
    }
}
