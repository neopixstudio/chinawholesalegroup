@extends('layouts.frontend')

@php
    $page = $page ?? \App\Models\Page::published()->whereIn('slug', ['shipping-policy', 'shipping-return-policy'])->first();
    $siteName = $siteSettings['site_name'] ?? config('app.name');
@endphp

@section('title', $page?->meta_title ?: ($page?->title ?: 'Shipping Policy'))
@section('meta_description', $page?->meta_description ?: 'Delivery timeframes, customs handling, and shipping methods for orders shipped to Bangladesh.')

@section('content')
    <div class="max-w-4xl mx-auto w-full p-4 md:p-6 lg:p-8">
        <x-shop.legal-header
            icon="Truck"
            :eyebrow="$siteName"
            :title="$page?->title ?: 'Shipping Policy'"
            :subtitle="$page?->subtitle ?: 'Everything you need to know about deliveries, customs, and logistics.'"
            :updated="$page ? $page->updated_at->format('F j, Y') : 'August 22, 2026'"
        />

        <article class="page-content bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-10">
            {!! \App\Support\HtmlSanitizer::clean($page->content) !!}
        </article>
    </div>
@endsection
