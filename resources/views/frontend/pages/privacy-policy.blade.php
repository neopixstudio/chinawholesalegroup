@extends('layouts.frontend')

@php
    $page = $page ?? \App\Models\Page::published()->whereIn('slug', ['privacy-policy', 'privacy'])->first();
    $siteName = $siteSettings['site_name'] ?? config('app.name');
@endphp

@section('title', $page?->meta_title ?: ($page?->title ?: 'Privacy Policy'))
@section('meta_description', $page?->meta_description ?: 'Learn how ' . $siteName . ' collects, uses and protects your personal information when you shop with us.')

@section('content')
    <div class="max-w-4xl mx-auto w-full p-4 md:p-6 lg:p-8">
        <x-shop.legal-header
            icon="Shield"
            :eyebrow="$siteName"
            :title="$page?->title ?: 'Privacy Policy'"
            :subtitle="$page?->subtitle ?: 'Your privacy and data security are our top priorities.'"
            :updated="$page ? $page->updated_at->format('F j, Y') : 'August 15, 2026'"
        />

        <article class="page-content bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-10">
            {!! \App\Support\HtmlSanitizer::clean($page->content) !!}
        </article>
    </div>
@endsection
