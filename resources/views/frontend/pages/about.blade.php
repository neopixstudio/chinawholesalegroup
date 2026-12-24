@extends('layouts.frontend')

@php
    $page = $page ?? \App\Models\Page::published()->whereIn('slug', ['about', 'about-us'])->first();
    $siteName = $siteSettings['site_name'] ?? config('app.name');
@endphp

@section('title', $page?->meta_title ?: ($page?->title ?: 'About Us'))
@section('meta_description', $page?->meta_description ?: ($siteName . " is your premier cross-border e-commerce platform: millions of products directly from manufacturers with logistics and customs handled for you."))

@section('content')
    <div class="max-w-5xl mx-auto w-full p-4 md:p-6 lg:p-8 flex flex-col gap-12">
        {{-- Hero --}}
        <section class="relative rounded-2xl overflow-hidden bg-gray-900 text-white shadow-xl isolate px-6 py-16 md:px-12 md:py-24 text-center">
            <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,_var(--tw-gradient-stops))] from-teal-600/40 via-gray-900 to-blue-900/40"></div>

            <h1 class="text-3xl md:text-5xl font-black mb-4 tracking-tight">
                {{ $page?->title ?: "Bringing the World's Factory to You" }}
            </h1>
            <p class="text-lg md:text-xl text-gray-300 font-medium max-w-3xl mx-auto leading-relaxed">
                {{ $page?->subtitle ?: ($siteName . " is your premier cross-border e-commerce platform. We eliminate the complexities of international shipping, customs, and sourcing, allowing you to access millions of high-quality products directly from manufacturers in China.") }}
            </p>
        </section>

        <article class="page-content bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-12">
            {!! \App\Support\HtmlSanitizer::clean($page->content) !!}
        </article>

        {{-- Contact CTA --}}
        <div class="bg-gradient-to-r from-teal-50 to-blue-50 rounded-2xl p-8 md:p-12 border border-teal-100 flex flex-col md:flex-row items-center justify-between gap-8">
            <div>
                <h2 class="text-xl font-bold text-gray-900 mb-2">Have more questions?</h2>
                <p class="text-gray-600 font-medium">Our customer support team is available 24/7 to assist you.</p>
            </div>
            <a href="{{ route('contact') }}" class="px-8 py-3 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-lg shadow-md hover:shadow-lg transition-all flex-shrink-0">
                Contact Support
            </a>
        </div>
    </div>
@endsection
