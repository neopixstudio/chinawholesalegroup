@extends('layouts.frontend')

@php
    $seoMeta = \App\Support\Seo::meta($seller);
    $storeDescription = $seoMeta?->meta_description
        ?: ($seller->description ? \App\Support\Seo::plain($seller->description, 160) : \App\Support\Seo::fill(\App\Support\Seo::get('seo_store_description_template', ''), ['name' => $seller->store_name]));
@endphp
@section('title', $seoMeta?->meta_title ?: $seller->store_name)
@section('meta_description', $storeDescription)
@if ($seoMeta?->meta_keywords)
    @section('meta_keywords', $seoMeta->meta_keywords)
@endif
@section('canonical', $seoMeta?->canonical_url ?: route('store.show', $seller) . ($products->currentPage() > 1 ? '?page=' . $products->currentPage() : ''))
@if ($seoMeta?->og_image_url || $seller->store_logo)
    @section('og_image', $seoMeta?->og_image_url ?: $seller->store_logo)
@endif
@if ($seoMeta?->noindex)
    @section('robots', 'noindex, follow')
@endif

@push('structured_data')
    <script type="application/ld+json">
        {!! json_encode(array_filter([
            '@'.'context' => 'https://schema.org',
            '@type' => 'Store',
            'name' => $seller->store_name,
            'url' => route('store.show', $seller),
            'description' => $storeDescription,
            'image' => $seller->store_logo ?: null,
        ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

@section('content')
    <div class="min-h-screen bg-gray-50 font-sans pb-20 md:pb-0">
        <div class="max-w-[1400px] mx-auto w-full p-4 md:p-6 lg:p-8 space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col md:flex-row md:items-center gap-6">
                <div class="w-20 h-20 rounded-xl bg-teal-600 text-white flex items-center justify-center overflow-hidden shrink-0">
                    @if ($seller->store_logo)
                        <img src="{{ $seller->store_logo }}" alt="{{ $seller->store_name }} logo" class="w-full h-full object-cover bg-white" />
                    @else
                        <x-shop.icon name="Store" :size="36" />
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <h1 class="text-2xl font-black text-gray-900 flex items-center gap-2">{{ $seller->store_name }} <x-shop.icon name="BadgeCheck" :size="22" class="text-teal-600" /></h1>
                    @if ($seller->description)
                        <p class="text-sm text-gray-600 mt-1">{{ $seller->description }}</p>
                    @endif
                    <div class="flex flex-wrap gap-4 mt-3 text-xs">
                        @php($storeRating = $seller->customerRating())
                        <span class="text-gray-500 inline-flex items-center gap-1"><x-shop.icon name="Star" :size="12" class="text-amber-400" fill="currentColor" />
                            @if ($storeRating['average'] !== null)
                                <span class="font-bold text-teal-700">{{ number_format($storeRating['average'], 1) }}</span> ({{ $storeRating['count'] }} customer {{ \Illuminate\Support\Str::plural('review', $storeRating['count']) }})
                            @else
                                No customer ratings yet
                            @endif
                        </span>
                        <span class="text-gray-500">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</span>
                    </div>
                </div>
                <button type="button" x-data @click="$dispatch('open-store-message')" class="px-5 py-2.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold shrink-0">Message store</button>
            </div>

            @if ($products->isEmpty())
                <div class="bg-white rounded-xl border border-gray-100"><x-shop.empty-state icon="Package" message="This store has no products yet." /></div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    @foreach ($products as $product)
                        <x-shop.product-card :product="$product" />
                    @endforeach
                </div>
                {{ $products->links('frontend.partials.pagination') }}

                @if ($seoMeta?->seo_content && $products->currentPage() === 1)
                    <section class="bg-white border border-gray-100 rounded-lg p-5 md:p-6 prose prose-sm max-w-none text-gray-600">
                        {!! \App\Support\HtmlSanitizer::clean($seoMeta->seo_content) !!}
                    </section>
                @endif
            @endif
        </div>
    </div>

    <div x-data="{ open: @js($errors->any()) }" @open-store-message.window="open = true" @keydown.escape.window="open = false" x-show="open" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/40">
        <form method="POST" action="{{ route('store.message', $seller) }}" class="bg-white rounded-xl shadow-xl w-full max-w-md p-6 space-y-3" @click.outside="open = false">
            @csrf
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-gray-800">Message {{ $seller->store_name }}</h2>
                <button type="button" @click="open = false" class="text-gray-400 hover:text-gray-600" aria-label="Close">✕</button>
            </div>
            <input type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" placeholder="Your name" required class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg" />
            <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" placeholder="Email" required class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg" />
            <input type="tel" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" placeholder="Phone (optional)" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg" />
            <textarea name="message" rows="4" required placeholder="Your message" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">{{ old('message') }}</textarea>
            @foreach ($errors->all() as $error)<p class="text-xs text-red-500">{{ $error }}</p>@endforeach
            <button type="submit" class="w-full rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold py-2.5">Send message</button>
        </form>
    </div>
@endsection
