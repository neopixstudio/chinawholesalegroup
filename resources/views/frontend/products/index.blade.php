@extends('layouts.frontend')

@php
    $title = $currentCategory ? $currentCategory->name : 'All Products';
    $activeSub = $currentCategory && ! empty($filters['sub'])
        ? $currentCategory->subCategories->first(fn ($s) => $s->slug === $filters['sub'] || (is_numeric($filters['sub']) && $s->id === (int) $filters['sub']))
        : null;
    $heading = $activeSub ? "{$activeSub->name} – {$title}" : $title;
    $isSearch = ! empty($filters['search']) || ! empty($filters['image_search']);

    // Canonical keeps only the parameters that change the content of the listing.
    $baseUrl = $currentCategory ? route('category', $currentCategory) : route('products');
    $canonicalQuery = array_filter([
        'sub' => $activeSub?->slug,
        'page' => $products->currentPage() > 1 ? $products->currentPage() : null,
    ]);
    $canonical = $baseUrl.($canonicalQuery ? '?'.http_build_query($canonicalQuery) : '');
@endphp

@php
    $seoMeta = $currentCategory ? \App\Support\Seo::meta($currentCategory) : null;
    $seoVars = ['name' => $heading, 'count' => $products->total()];
    $seoTitle = $seoMeta?->meta_title && ! $activeSub
        ? $seoMeta->meta_title
        : ($currentCategory ? \App\Support\Seo::fill(\App\Support\Seo::get('seo_category_title_template', '{name}'), $seoVars) : $heading);
    $seoDescription = $seoMeta?->meta_description && ! $activeSub
        ? $seoMeta->meta_description
        : ($currentCategory
            ? \App\Support\Seo::fill(\App\Support\Seo::get('seo_category_description_template', ''), $seoVars)
            : 'Browse thousands of products sourced directly from China with air & sea shipping to Bangladesh.');

    $isFiltered = collect($filters)->except(['sub', 'search', 'image_search'])->filter(fn ($v) => filled($v))->isNotEmpty();
    $noindex = ($isSearch && \App\Support\Seo::enabled('seo_noindex_search'))
        || ($isFiltered && \App\Support\Seo::enabled('seo_noindex_filtered'))
        || $seoMeta?->noindex;
@endphp

@php
    if (! empty($filters['search'])) {
        \App\Support\Tracking::event('search', ['search_term' => (string) $filters['search']]);
    }
    if ($products->isNotEmpty()) {
        \App\Support\Tracking::event('view_item_list', [
            'item_list_id' => $currentCategory ? 'category_' . $currentCategory->id : ($isSearch ? 'search_results' : 'all_products'),
            'item_list_name' => $isSearch ? 'Search results' : $heading,
            'items' => $products->values()->map(fn ($p, $i) => \App\Support\Tracking::item($p) + ['index' => $i])->take(30)->all(),
        ]);
    }
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDescription)
@if ($seoMeta?->meta_keywords)
    @section('meta_keywords', $seoMeta->meta_keywords)
@endif
@section('canonical', $seoMeta?->canonical_url ?: $canonical)
@if ($seoMeta?->og_image_url)
    @section('og_image', $seoMeta->og_image_url)
@elseif ($products->first()?->primary_image_url)
    @section('og_image', $products->first()->primary_image_url)
@endif
@if ($noindex)
    @section('robots', 'noindex, follow')
@endif

@push('structured_data')
    @if ($products->isNotEmpty())
    <script type="application/ld+json">
        {!! json_encode([
            '@'.'context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $heading,
            'url' => $canonical,
            'description' => $seoDescription,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $products->count(),
                'itemListElement' => $products->values()->map(fn ($p, $i) => [
                    '@type' => 'ListItem',
                    'position' => ($products->currentPage() - 1) * $products->perPage() + $i + 1,
                    'url' => route('product.show', $p),
                    'name' => $p->title,
                ])->all(),
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
    @endif
    <script type="application/ld+json">
        {!! json_encode([
            '@'.'context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_filter([
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => $baseUrl],
                $activeSub ? ['@type' => 'ListItem', 'position' => 3, 'name' => $activeSub->name, 'item' => route('category', ['category' => $currentCategory, 'sub' => $activeSub->slug])] : null,
            ])),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

@section('content')
    <div x-data="{ filterOpen: false }" class="min-h-screen bg-gray-50 font-sans flex flex-col">
        <div class="flex flex-1">
            <div class="flex-1 max-w-[1400px] mx-auto p-4 md:p-6 lg:p-8 relative w-full">

                {{-- Header --}}
                <div class="flex items-center justify-between mb-4 bg-white p-3 rounded-lg border border-gray-100 shadow-sm">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('home') }}" class="p-1.5 rounded bg-gray-100 hover:bg-gray-200 transition text-gray-600" aria-label="Back to home">
                            <x-shop.icon name="ArrowLeft" :size="18" />
                        </a>
                        <h1 class="text-lg font-bold text-gray-800">{{ $heading }}</h1>
                    </div>

                    <button type="button" @click="filterOpen = true" class="flex items-center gap-2 bg-teal-700 text-white px-4 py-1.5 rounded hover:bg-teal-800 transition text-sm font-medium shadow-sm">
                        <x-shop.icon name="SlidersHorizontal" :size="16" />
                        <span>Filter</span>
                    </button>
                </div>

                {{-- Subcategory Chips --}}
                @if ($currentCategory && $currentCategory->subCategories->isNotEmpty())
                    <nav class="flex flex-wrap gap-2 mb-6" aria-label="Subcategories">
                        @foreach ($currentCategory->subCategories as $sub)
                            <a
                                href="{{ route('category', ['category' => $currentCategory, 'sub' => $sub->slug]) }}"
                                @class([
                                    'px-4 py-1.5 rounded-full text-xs font-medium border transition',
                                    'bg-teal-700 text-white border-teal-700 shadow-sm' => $activeSub?->id === $sub->id,
                                    'bg-white text-gray-700 border-gray-200 hover:border-teal-500 hover:text-teal-700' => $activeSub?->id !== $sub->id,
                                ])
                            >
                                {{ $sub->name }}
                            </a>
                        @endforeach
                    </nav>
                @endif

                {{-- Suggestions: AI (embedding similarity to cart / wishlist / views) or rule-based fallback --}}
                @if (! empty($suggestions['items']))
                    <section class="bg-white rounded-xl border border-teal-100 p-4 mb-6 shadow-sm relative overflow-hidden">
                        <div class="flex items-center gap-2 mb-4">
                            @if ($suggestions['ai'])
                                <x-shop.icon name="Sparkles" :size="20" class="text-teal-600" />
                                <h2 class="font-bold text-gray-800 text-sm md:text-base">AI Suggestions For You</h2>
                                <span class="text-2xs text-gray-400 hidden md:inline">Picked from what you viewed, saved and added to cart</span>
                            @else
                                <x-shop.icon name="ThumbsUp" :size="20" class="text-teal-600" />
                                <h2 class="font-bold text-gray-800 text-sm md:text-base">Recommended For You</h2>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            @foreach ($suggestions['items'] as $item)
                                <div class="flex flex-col">
                                    <div @class(['w-fit max-w-full truncate px-2 py-0.5 rounded text-2xs font-bold mb-2 shadow-sm border', $item['tagColor']])
                                         @if (! empty($item['reason'])) title="{{ $item['tag'] }}: {{ $item['reason'] }}" @endif>
                                        {{ $item['tag'] }}@if (! empty($item['reason'])): <span class="font-medium">{{ \Illuminate\Support\Str::limit($item['reason'], 28) }}</span>@endif
                                    </div>

                                    <a href="{{ route('product.show', $item['slug']) }}" class="flex gap-3 items-center bg-gray-50 rounded-lg p-2 hover:bg-teal-50/30 transition border border-gray-100 h-full group">
                                        <img src="{{ $item['image'] ?: asset('images/placeholder.svg') }}" alt="{{ $item['title'] }}" loading="lazy" class="w-16 h-16 object-cover rounded-md flex-shrink-0 bg-white" />
                                        <div class="flex-1 flex flex-col justify-between h-full py-0.5 min-w-0">
                                            <div class="flex items-center justify-between mb-1 gap-1">
                                                <div class="flex items-end gap-1 min-w-0">
                                                    <span class="text-red-500 font-extrabold text-xs md:text-sm leading-none">{{ \App\Support\Money::format($item['price']) }}</span>
                                                    @if ($item['originalPrice'])
                                                        <span class="text-gray-400 text-2xs line-through leading-none">{{ \App\Support\Money::format($item['originalPrice']) }}</span>
                                                    @endif
                                                </div>
                                                @if ($item['rating'])
                                                    <div class="flex items-center gap-0.5 text-yellow-500 flex-shrink-0">
                                                        <x-shop.icon name="Star" :size="9" fill="currentColor" />
                                                        <span class="text-2xs text-gray-600 font-medium">{{ $item['rating'] }}</span>
                                                    </div>
                                                @endif
                                            </div>

                                            <p class="text-gray-600 text-2xs line-clamp-1 mb-1 font-medium group-hover:text-teal-700 transition">{{ $item['title'] }}</p>

                                            <div class="flex items-center gap-1">
                                                @if ($item['label'])
                                                    <span class="text-2xs px-1.5 py-0.5 rounded bg-teal-50 text-teal-700 font-bold border border-teal-100">{{ $item['label'] }}</span>
                                                @endif
                                                <span class="text-2xs px-1.5 py-0.5 rounded bg-gray-200 text-gray-600 font-semibold">{{ $item['sold'] }}</span>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Image Search Banner --}}
                @if (! empty($filters['image_search']) && $imageSearchFile)
                    <div class="mb-6 p-4 bg-teal-50 border border-teal-100 rounded-xl flex items-center justify-between shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-teal-100/50 text-teal-700 flex items-center justify-center flex-shrink-0">
                                <x-shop.icon name="Camera" :size="20" />
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-teal-900">Image Search Results</h2>
                                <p class="text-xs text-teal-600 mt-0.5">Showing products matching: <span class="font-bold underline">{{ $imageSearchFile }}</span></p>
                            </div>
                        </div>
                        <a href="{{ route('products') }}" class="p-2 text-teal-600 hover:text-teal-800 hover:bg-teal-100/30 rounded-lg transition" title="Clear image search" aria-label="Clear image search">
                            <x-shop.icon name="X" :size="18" />
                        </a>
                    </div>
                @endif

                {{-- Products --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                    @forelse ($products as $product)
                        <x-shop.detailed-product-card :product="$product" />
                    @empty
                        <p class="col-span-full py-16 text-center text-sm text-gray-400">No products found.</p>
                    @endforelse
                </div>

                {{ $products->links('frontend.partials.pagination') }}

                {{-- SEO text for the category (SEO manager), first page only --}}
                @if ($seoMeta?->seo_content && $products->currentPage() === 1 && ! $activeSub && ! $isSearch)
                    <section class="mt-8 bg-white border border-gray-100 rounded-lg p-5 md:p-6 prose prose-sm max-w-none text-gray-600">
                        {!! \App\Support\HtmlSanitizer::clean($seoMeta->seo_content) !!}
                    </section>
                @endif
            </div>
        </div>

        @include('frontend.products.filter-panel')

        @include('frontend.partials.footer')
    </div>
@endsection
