@extends('layouts.frontend')

@php($seoMeta = \App\Support\Seo::meta($page))
@section('title', $seoMeta?->meta_title ?: ($page->meta_title ?: $page->title))
@section('meta_description', $seoMeta?->meta_description ?: ($page->meta_description ?: \App\Support\Seo::plain($page->content, 155)))
@if ($seoMeta?->meta_keywords)
    @section('meta_keywords', $seoMeta->meta_keywords)
@endif
@section('canonical', $seoMeta?->canonical_url ?: $page->seoUrl())
@if ($seoMeta?->og_image_url)
    @section('og_image', $seoMeta->og_image_url)
@endif
@if ($seoMeta?->noindex)
    @section('robots', 'noindex, follow')
@endif

@push('structured_data')
    <script type="application/ld+json">
        {!! json_encode([
            '@'.'context' => 'https://schema.org',
            '@type' => $page->slug === 'about' ? 'AboutPage' : 'WebPage',
            'name' => $page->title,
            'url' => $page->seoUrl(),
            'dateModified' => $page->updated_at?->toAtomString(),
            'breadcrumb' => [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $page->title, 'item' => $page->seoUrl()],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endpush

@section('content')
    <div class="max-w-4xl mx-auto w-full p-4 md:p-6 lg:p-8">
        <x-shop.legal-header
            icon="FileText"
            :eyebrow="$siteSettings['site_name'] ?? config('app.name')"
            :title="$page->title"
            :subtitle="$page->subtitle ?? ''"
            :updated="$page->updated_at->format('F j, Y')"
        />

        <article class="page-content bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-10">
            {{-- Sanitized on save by App\Support\HtmlSanitizer --}}
            {!! \App\Support\HtmlSanitizer::clean($page->content) !!}
        </article>
    </div>
@endsection
