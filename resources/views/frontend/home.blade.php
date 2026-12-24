@extends('layouts.frontend')

@php
    $siteName = $siteSettings['site_name'] ?? config('app.name');
@endphp

@section('document_title', \App\Support\Seo::documentTitle(null))
@section('canonical', route('home'))

@php
    use App\Support\Seo;
    $orgType = Seo::get('seo_org_type', 'OnlineStore');
    $address = array_filter([
        '@type' => 'PostalAddress',
        'streetAddress' => Seo::get('seo_org_street') ?: ($siteSettings['contact_address'] ?? null),
        'addressLocality' => Seo::get('seo_org_city'),
        'addressRegion' => Seo::get('seo_org_region'),
        'postalCode' => Seo::get('seo_org_postal_code'),
        'addressCountry' => strtoupper(Seo::get('seo_org_country', 'BD')),
    ]);
@endphp

@push('structured_data')
    <script type="application/ld+json">
        {!! json_encode([
            '@'.'context' => 'https://schema.org',
            '@graph' => [
                array_filter([
                    '@type' => $orgType,
                    '@id' => route('home').'#organization',
                    'name' => Seo::get('seo_org_name') ?: $siteName,
                    'url' => route('home'),
                    'logo' => ['@type' => 'ImageObject', 'url' => Seo::logoUrl()],
                    'image' => Seo::logoUrl(),
                    'description' => Seo::get('seo_home_description') ?: ($siteSettings['site_tagline'] ?? null),
                    'email' => $siteSettings['contact_email'] ?? null,
                    'telephone' => $siteSettings['contact_phone'] ?? null,
                    'address' => count($address) > 2 ? $address : null,
                    'contactPoint' => ! empty($siteSettings['contact_phone']) ? [
                        '@type' => 'ContactPoint',
                        'telephone' => $siteSettings['contact_phone'],
                        'contactType' => 'customer service',
                        'areaServed' => strtoupper(Seo::get('seo_shipping_country', 'BD')),
                    ] : null,
                    'sameAs' => array_values(array_filter([
                        $siteSettings['facebook_url'] ?? null,
                        $siteSettings['youtube_url'] ?? null,
                        $siteSettings['instagram_url'] ?? null,
                        $siteSettings['tiktok_url'] ?? null,
                    ])) ?: null,
                ]),
                [
                    '@type' => 'WebSite',
                    '@id' => route('home').'#website',
                    'name' => $siteName,
                    'url' => route('home'),
                    'publisher' => ['@id' => route('home').'#organization'],
                    'inLanguage' => str_replace('_', '-', Seo::get('seo_og_locale', 'en_US')),
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('products').'?search={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

@section('content')
    <div class="min-h-screen bg-gray-50 font-sans">
        <div class="flex">
            <div class="flex-1 max-w-[1400px] mx-auto p-4 md:p-6 lg:p-8">
                @include('frontend.home.hero', ['sliders' => $sliders])
                @include('frontend.home.videos', ['videos' => $videos])

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
                    {{-- Category Chips --}}
                    <nav class="flex flex-wrap gap-3 mb-8" aria-label="Shop by category">
                        <a href="{{ route('products') }}" class="flex items-center gap-2 bg-white border border-gray-200 px-4 py-2 rounded-full shadow-sm hover:border-teal-400 hover:shadow-md transition text-sm font-medium">
                            <x-shop.icon name="Layers" :size="16" class="text-teal-600" />
                            <span class="text-gray-700">All</span>
                        </a>
                        @foreach ($categories as $chip)
                            <a href="{{ route('category', $chip) }}" class="flex items-center gap-2 bg-white border border-gray-200 px-4 py-2 rounded-full shadow-sm hover:border-teal-400 hover:shadow-md transition text-sm font-medium">
                                <x-shop.icon :name="$chip->icon ?: 'Layers'" :size="16" class="text-teal-600" />
                                <span class="text-gray-700">{{ $chip->name }}</span>
                            </a>
                        @endforeach
                    </nav>

                    {{-- Special Deals --}}
                    @if ($specialDealCategories->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
                            @foreach ($specialDealCategories as $section)
                                <section class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 hover:shadow-md transition">
                                    <div class="flex items-center justify-between mb-4">
                                        <h2 class="font-bold text-gray-800 text-lg">{{ $section->name }}</h2>
                                        <a href="{{ route('category', $section) }}" class="text-xs text-teal-600 hover:text-teal-800 bg-teal-50 px-2 py-1 rounded-full transition">
                                            View All<span class="sr-only"> {{ $section->name }}</span>
                                        </a>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2">
                                        @forelse ($section->products->take(4) as $product)
                                            <a href="{{ route('product.show', $product) }}" class="aspect-square bg-gray-50 rounded-lg overflow-hidden flex items-center justify-center p-2 hover:bg-gray-100 transition" title="{{ $product->title }}">
                                                <img
                                                    src="{{ $product->primary_image_url ?: asset('images/placeholder.svg') }}"
                                                    alt="{{ $product->primary_image_alt }}"
                                                    loading="lazy"
                                                    class="w-full h-full object-contain mix-blend-multiply"
                                                />
                                            </a>
                                        @empty
                                            @for ($i = 0; $i < 4; $i++)
                                                <div class="aspect-square bg-gray-100 rounded-lg animate-pulse"></div>
                                            @endfor
                                        @endforelse
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    @endif

                    {{-- Flash sales --}}
                    @foreach ($flashSales as $sale)
                        <section class="mb-10 rounded-xl bg-gradient-to-r from-pink-600 to-pink-500 p-4 md:p-6"
                            x-data="{ end: {{ $sale->ends_at->getTimestamp() * 1000 }}, left: '', tick() { const s = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); this.left = `${Math.floor(s / 86400)}d ${String(Math.floor(s % 86400 / 3600)).padStart(2, '0')}:${String(Math.floor(s % 3600 / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}` } }"
                            x-init="tick(); setInterval(() => tick(), 1000)">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4 text-white">
                                <h2 class="text-xl font-bold flex items-center gap-2"><x-shop.icon name="Zap" :size="22" fill="currentColor" /> {{ $sale->name }}</h2>
                                <span class="text-sm font-semibold bg-pink-700/50 rounded-full px-3 py-1 tabular-nums">Ends in <span x-text="left"></span></span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                                @foreach ($sale->products as $product)
                                    <a href="{{ route('product.show', $product) }}" class="bg-white rounded-xl overflow-hidden hover:shadow-lg transition flex flex-col">
                                        <img src="{{ $product->primary_image_url ?: asset('images/placeholder.svg') }}" alt="{{ $product->primary_image_alt }}" loading="lazy" class="aspect-square w-full object-cover bg-gray-50" />
                                        <div class="p-3">
                                            <div class="flex items-end gap-2">
                                                <span class="text-red-500 font-bold text-lg">{{ \App\Support\Money::format(round($product->pivot->price)) }}</span>
                                                <span class="text-gray-400 text-xs line-through pb-1">{{ \App\Support\Money::format(round($product->base_price)) }}</span>
                                            </div>
                                            <h3 class="text-gray-700 text-sm line-clamp-2">{{ $product->title }}</h3>
                                            @if ($product->pivot->quantity > 0)
                                                <div class="mt-2 h-1.5 rounded-full bg-pink-100 overflow-hidden"><div class="h-full bg-pink-500" style="width: {{ min(100, $product->pivot->sold / $product->pivot->quantity * 100) }}%"></div></div>
                                                <p class="text-2xs text-gray-500 mt-1">{{ $product->pivot->sold }} / {{ $product->pivot->quantity }} sold</p>
                                            @endif
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endforeach

                    {{-- Featured collections --}}
                    @foreach ($collections as $collection)
                        <section class="mb-10">
                            <div class="flex items-center justify-between gap-2 mb-4">
                                <h2 class="text-xl font-bold text-gray-800">{{ $collection->name }}</h2>
                                <a href="{{ route('products', ['collection' => $collection->slug]) }}" class="text-xs text-teal-600 hover:text-teal-800 bg-teal-50 px-2 py-1 rounded-full">See all</a>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                                @foreach ($collection->products as $product)
                                    <x-shop.product-card :product="$product" />
                                @endforeach
                            </div>
                        </section>
                    @endforeach

                    {{-- Latest Products --}}
                    <section class="mb-10">
                        <div class="flex items-center gap-2 mb-4">
                            <x-shop.icon name="ShoppingBag" :size="24" class="text-teal-500" />
                            <h2 class="text-xl font-bold text-gray-800">Latest Products</h2>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                            @foreach ($products as $product)
                                <x-shop.product-card :product="$product" />
                            @endforeach
                        </div>
                    </section>
                </div>
            </div>
        </div>

        @include('frontend.partials.footer')
    </div>
@endsection
