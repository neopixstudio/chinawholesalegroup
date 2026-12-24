@extends('layouts.frontend')

@php
    $page = $page ?? \App\Models\Page::published()->whereIn('slug', ['terms-conditions', 'terms'])->first();
    $siteName = $siteSettings['site_name'] ?? config('app.name');
@endphp

@section('title', $page?->meta_title ?: ($page?->title ?: 'Terms & Conditions'))
@section('meta_description', $page?->meta_description ?: 'The terms and conditions for using ' . $siteName . ', covering pricing, returns, refunds and liability for cross-border orders.')

@section('content')
    <div class="max-w-4xl mx-auto w-full p-4 md:p-6 lg:p-8">
        <x-shop.legal-header
            icon="FileSignature"
            :eyebrow="$siteName"
            :title="$page?->title ?: 'Terms & Conditions'"
            :subtitle="$page?->subtitle ?: 'Please read these terms carefully before using our platform.'"
            :updated="$page ? $page->updated_at->format('F j, Y') : 'August 10, 2026'"
        />

        <article class="page-content bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-10">
            {!! \App\Support\HtmlSanitizer::clean($page->content) !!}
        </article>
    </div>
@endsection
