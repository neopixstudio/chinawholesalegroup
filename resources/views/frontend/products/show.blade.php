@extends('layouts.frontend')

@php
    // Gallery: primary image first, then the remaining images.
    $gallery = collect([$product->primary_image_url])
        ->concat($product->images->pluck('image_url'))
        ->filter()
        ->unique()
        ->values();
    if ($gallery->isEmpty()) {
        $gallery = collect([asset('images/placeholder.svg')]);
    }

    // Alt text entered for each photo, or made from the product name.
    $galleryAlts = $gallery->map(fn ($url, $index) => $product->imageAlt($product->images->firstWhere('image_url', $url), $index + 1));

    $plainDescription = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($product->short_description ?: $product->description))));

    // SEO: per-product override (SEO manager) > admin templates > product text.
    $seoMeta = \App\Support\Seo::meta($product);
    $seoVars = [
        'title' => $product->title,
        'category' => $product->category?->name,
        'brand' => $product->brand?->name,
        'price' => \App\Support\Money::format($pricing['price'] ?? $product->base_price, true),
    ];
    $seoTitle = $seoMeta?->meta_title ?: \App\Support\Seo::fill(\App\Support\Seo::get('seo_product_title_template', '{title}'), $seoVars);
    $descriptionTemplate = \App\Support\Seo::get('seo_product_description_template');
    $metaDescription = $seoMeta?->meta_description
        ?: ($descriptionTemplate
            ? \Illuminate\Support\Str::limit(\App\Support\Seo::fill($descriptionTemplate, $seoVars), 160, '…')
            : ($plainDescription !== ''
                ? \Illuminate\Support\Str::limit($plainDescription, 155)
                : "Buy {$product->title} at ".\App\Support\Money::format($product->base_price, true).". Imported from China with air & sea shipping to Bangladesh."));
    $seoCanonical = $seoMeta?->canonical_url ?: route('product.show', $product);
    $seoRobots = $seoMeta?->noindex || $seoMeta?->nofollow
        ? implode(', ', [$seoMeta->noindex ? 'noindex' : 'index', $seoMeta->nofollow ? 'nofollow' : 'follow'])
        : 'index, follow';

    $delivery = \App\Support\Delivery::options($product);
    $deliverySpecs = isset($delivery['local'])
        ? [['label' => 'Shipping Method', 'value' => 'Local delivery (in stock locally)'], ['label' => 'Delivery Time', 'value' => $delivery['local']['time']]]
        : [['label' => 'Shipping Method', 'value' => 'Air Cargo & Sea Freight Available'], ['label' => 'Shipping Time', 'value' => 'Air: '.$delivery['air']['time'].', Sea: '.$delivery['sea']['time']]];
    $specs = collect()
        ->when($product->category?->name, fn ($c) => $c->push(['label' => 'Category', 'value' => $product->category->name]))
        ->when($product->subCategory?->name, fn ($c) => $c->push(['label' => 'Sub-Category', 'value' => $product->subCategory->name]))
        ->concat(collect(is_array($product->attributes) ? $product->attributes : [])
            ->filter(fn ($attr) => ! empty($attr['name']) && ! empty($attr['values']))
            ->map(fn ($attr) => ['label' => $attr['name'], 'value' => is_array($attr['values']) ? implode(', ', $attr['values']) : (string) $attr['values']]))
        ->when($product->brand, fn ($c) => $c->push(['label' => 'Brand', 'value' => $product->brand->name]))
        ->when($product->weight, fn ($c) => $c->push(['label' => 'Approximate Weight', 'value' => rtrim(rtrim(number_format((float) $product->weight, 3), '0'), '.').' kg']))
        ->concat([
            ...$deliverySpecs,
            ['label' => 'Clearing & Duty', 'value' => $store['customs_note'] ?? ''],
            ['label' => 'Price', 'value' => \App\Support\Money::format(round($pricing['price']))],
        ])
        ->filter(fn ($spec) => $spec['value'] !== '');

    $displaySellers = $product->sellers->isNotEmpty() ? $product->sellers : collect([$product->seller])->filter();
    $seller = $displaySellers->first();
    $isWishlisted = in_array($product->id, $wishlistedProductIds);
    $firstVariant = $product->variants->first();
    // Variant prices already include flash-sale and wholesale pricing; the regular price shows struck through.
    $variantsData = $product->variants->map(fn ($v) => [
        'id' => $v->id,
        'name' => $v->name,
        'price' => $variantPrices[$v->id],
        'original_price' => $variantPrices[$v->id] < (float) $v->price ? (float) $v->price : $v->original_price,
        'stock' => $v->stock,
    ])->values();

    $inStock = ($firstVariant?->stock ?? $product->stock) === null || ($firstVariant?->stock ?? $product->stock) > 0;
@endphp

@php
    \App\Support\Tracking::event('view_item', \App\Support\Tracking::ecommerce([
        \App\Support\Tracking::item($product, $firstVariant, 1, (float) $pricing['price']),
    ]));
@endphp

@section('title', $seoTitle)
@section('meta_description', $metaDescription)
@section('meta_keywords', $seoMeta?->meta_keywords ?: collect([$seoMeta?->focus_keyword, $product->title, $product->category?->name, $product->brand?->name])->filter()->unique()->implode(', '))
@section('canonical', $seoCanonical)
@section('robots', $seoRobots)
@section('og_type', 'product')
@section('og_image', $seoMeta?->og_image_url ?: $gallery->first())
@section('og_image_alt', $seoMeta?->og_image_url ? $product->title : $galleryAlts->first())

@push('head')
    <meta property="product:price:amount" content="{{ $pricing['price'] }}">
    <meta property="product:price:currency" content="{{ \App\Support\Seo::currency() }}">
    <meta property="product:availability" content="{{ $inStock ? 'in stock' : 'out of stock' }}">
    <meta property="product:condition" content="new">
    @if ($product->brand)
        <meta property="product:brand" content="{{ $product->brand->name }}">
    @endif
    @if ($gallery->first() && ! str_ends_with($gallery->first(), '.svg'))
        <link rel="preload" as="image" href="{{ $gallery->first() }}" fetchpriority="high">
    @endif
@endpush

@push('structured_data')
    <script type="application/ld+json">
        {!! json_encode([
            '@'.'context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => 'Product',
                    '@id' => route('product.show', $product).'#product',
                    'name' => $product->title,
                    'description' => $plainDescription ? \Illuminate\Support\Str::limit($plainDescription, 5000) : $metaDescription,
                    'url' => route('product.show', $product),
                    'image' => $gallery->all(),
                    'sku' => (string) ($firstVariant?->sku ?: $product->id),
                    'mpn' => (string) $product->id,
                    'category' => collect([$product->category?->name, $product->subCategory?->name])->filter()->implode(' > ') ?: null,
                    'brand' => ($brandName = $product->brand?->name ?? $seller?->store_name) ? ['@type' => 'Brand', 'name' => $brandName] : null,
                    'weight' => $product->weight ? ['@type' => 'QuantitativeValue', 'value' => (float) $product->weight, 'unitCode' => 'KGM'] : null,
                    'aggregateRating' => $customerReviews->isNotEmpty() ? ['@type' => 'AggregateRating', 'ratingValue' => round($customerReviews->avg('rating'), 1), 'reviewCount' => $customerReviews->count(), 'bestRating' => 5, 'worstRating' => 1] : null,
                    'review' => $customerReviews->isNotEmpty() ? $customerReviews->take(5)->map(fn ($r) => array_filter([
                        '@type' => 'Review',
                        'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r->rating, 'bestRating' => 5],
                        'author' => ['@type' => 'Person', 'name' => $r->customer_name ?: 'Customer'],
                        'reviewBody' => $r->comment ?: null,
                        'datePublished' => $r->created_at?->toDateString(),
                    ]))->values()->all() : null,
                    'offers' => array_filter([
                        '@type' => $product->variants->count() > 1 ? 'AggregateOffer' : 'Offer',
                        'url' => route('product.show', $product),
                        'priceCurrency' => \App\Support\Seo::currency(),
                        'price' => $product->variants->count() > 1 ? null : number_format((float) $pricing['price'], 2, '.', ''),
                        'lowPrice' => $product->variants->count() > 1 ? number_format((float) collect($variantPrices)->min(), 2, '.', '') : null,
                        'highPrice' => $product->variants->count() > 1 ? number_format((float) collect($variantPrices)->max(), 2, '.', '') : null,
                        'offerCount' => $product->variants->count() > 1 ? $product->variants->count() : null,
                        'priceValidUntil' => now()->addYear()->toDateString(),
                        'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                        'itemCondition' => 'https://schema.org/NewCondition',
                        'seller' => ['@type' => 'Organization', 'name' => $seller?->store_name ?: ($siteSettings['site_name'] ?? config('app.name'))],
                        'shippingDetails' => [
                            '@type' => 'OfferShippingDetails',
                            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => strtoupper(\App\Support\Seo::get('seo_shipping_country', 'BD'))],
                        ],
                        'hasMerchantReturnPolicy' => filled(\App\Support\Seo::get('seo_return_days')) ? array_filter([
                            '@type' => 'MerchantReturnPolicy',
                            'applicableCountry' => strtoupper(\App\Support\Seo::get('seo_shipping_country', 'BD')),
                            'returnPolicyCategory' => (int) \App\Support\Seo::get('seo_return_days') > 0 ? 'https://schema.org/MerchantReturnFiniteReturnWindow' : 'https://schema.org/MerchantReturnNotPermitted',
                            'merchantReturnDays' => (int) \App\Support\Seo::get('seo_return_days') ?: null,
                            'returnMethod' => 'https://schema.org/ReturnByMail',
                        ]) : null,
                    ]),
                ]),
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => array_values(array_filter([
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                        $product->category ? ['@type' => 'ListItem', 'position' => 2, 'name' => $product->category->name, 'item' => route('category', $product->category)] : null,
                        ['@type' => 'ListItem', 'position' => $product->category ? 3 : 2, 'name' => $product->title, 'item' => route('product.show', $product)],
                    ])),
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

@section('content')
    @if ($isPreview)
        <div class="bg-amber-100 border-b border-amber-300 px-4 py-2.5 text-center text-sm font-semibold text-amber-900" role="status">
            Staff preview: customers cannot see this product. {{ $product->is_active ? 'It is not sold on the wholesale site.' : 'It is '.($product->is_draft ? 'a draft' : 'inactive').'.' }}
        </div>
    @endif
    <div
        x-data="productPage(@js(['shippingMethod' => \App\Support\Delivery::method($product, 'air'), 'variants' => $variantsData, 'basePrice' => $pricing['price'], 'baseStock' => $product->stock, 'advancePercent' => \App\Support\StoreSettings::advancePercent(), 'options' => $product->options->map->only(['id', 'type', 'values'])->values()]))"
        class="min-h-screen bg-gray-50 font-sans flex flex-col"
    >
        <div class="flex flex-1">
            <div class="flex-1 max-w-[1400px] mx-auto p-4 md:p-6 lg:p-8 w-full">
                {{-- Breadcrumb --}}
                <nav class="mb-3 text-xs text-gray-500" aria-label="Breadcrumb">
                    <ol class="flex flex-wrap items-center gap-1">
                        <li><a href="{{ route('home') }}" class="hover:text-teal-700">Home</a></li>
                        @if ($product->category)
                            <li aria-hidden="true">/</li>
                            <li><a href="{{ route('category', $product->category) }}" class="hover:text-teal-700">{{ $product->category->name }}</a></li>
                        @endif
                        <li aria-hidden="true">/</li>
                        <li class="text-gray-700 font-medium truncate max-w-[16rem]" aria-current="page">{{ $product->title }}</li>
                    </ol>
                </nav>

                <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">
                    {{-- Main Content --}}
                    <article class="xl:col-span-3 flex flex-col">
                        @include('frontend.products.partials.header')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-2">
                            <div>
                                @include('frontend.products.partials.gallery')
                            </div>

                            <div class="flex flex-col gap-4 min-w-0">
                                {{-- Price --}}
                                @php($regularPrice = (float) $pricing['regular'] > (float) $pricing['price'] ? (float) $pricing['regular'] : null)
                                <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-4 py-3">
                                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                        <span class="text-2xl md:text-3xl font-bold text-teal-700" x-text="$money(unitPrice)">{{ \App\Support\Money::format((float) ($firstVariant ? $variantPrices[$firstVariant->id] : $pricing['price'])) }}</span>
                                        <span
                                            class="text-sm text-gray-400 line-through"
                                            x-show="selectedVariant ? !!selectedVariant.original_price : @js((bool) $regularPrice)"
                                            x-text="$money(selectedVariant ? selectedVariant.original_price : @js($regularPrice))"
                                            @unless ($firstVariant ? $variantsData->first()['original_price'] : $regularPrice) x-cloak @endunless
                                        >{{ \App\Support\Money::format((float) ($firstVariant ? $variantsData->first()['original_price'] : $regularPrice)) }}</span>
                                        <span class="text-xs text-gray-500">per unit</span>
                                    </div>
                                    <p class="mt-1 text-2xs text-gray-500">Pay {{ rtrim(rtrim(number_format(\App\Support\StoreSettings::advancePercent(), 2), '0'), '.') }}% now, the rest plus shipping on delivery.</p>
                                </div>

                                @if ($product->short_description)
                                    <p class="text-sm text-gray-600 leading-relaxed whitespace-pre-line">{{ $product->short_description }}</p>
                                @endif
                                @include('frontend.products.partials.offers')
                                @include('frontend.products.partials.options')
                                @include('frontend.products.partials.variants')
                            </div>
                        </div>

                        <div class="mt-8">
                            @include('frontend.products.partials.seller')
                            @include('frontend.products.partials.tabs')
                        </div>
                    </article>

                    {{-- Right Sidebar --}}
                    <aside class="xl:col-span-1 relative">
                        @include('frontend.products.partials.pricing')

                        @if (count($relatedProducts) > 0)
                            <section class="mt-8">
                                <h2 class="font-bold text-gray-800 text-center mb-4 text-sm md:text-base">Related Products</h2>
                                <div class="flex flex-col gap-4">
                                    @foreach ($relatedProducts as $item)
                                        <x-shop.detailed-product-card :product="$item" class="!shadow-none border border-gray-150 rounded-xl" />
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    </aside>
                </div>
            </div>
        </div>
    </div>
@endsection
