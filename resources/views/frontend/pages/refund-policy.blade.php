@extends('layouts.frontend')

@php
    $page = $page ?? \App\Models\Page::published()->whereIn('slug', ['refund-policy', 'shipping-return-policy'])->first();
    $siteName = $siteSettings['site_name'] ?? config('app.name');
@endphp

@section('title', $page?->meta_title ?: ($page?->title ?: 'Refund & Return Policy'))
@section('meta_description', $page?->meta_description ?: 'Everything you need to know about order returns, damaged goods, and refunds at ' . $siteName . '.')

@section('content')
    <div class="max-w-4xl mx-auto w-full p-4 md:p-6 lg:p-8">
        <x-shop.legal-header
            icon="RefreshCcw"
            :eyebrow="$siteName"
            :title="$page?->title ?: 'Refund & Return Policy'"
            :subtitle="$page?->subtitle ?: 'Everything you need to know about returns, claims, and refunds.'"
            :updated="$page ? $page->updated_at->format('F j, Y') : 'August 22, 2026'"
        />

        @if ($page && ! empty(trim($page->content)))
            <article class="page-content bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-10">
                {!! \App\Support\HtmlSanitizer::clean($page->content) !!}
            </article>
        @else
            <div class="space-y-8">
                <x-shop.legal-section icon="AlertTriangle" color="purple" title="1. Eligibility for Returns" heading="h3">
                    <p>Due to the complexity of international return shipping, we only accept returns or provide refunds under the following strict conditions:</p>
                    <ul class="mt-2 space-y-1 list-disc pl-5">
                        <li>The item received is significantly different from its description.</li>
                        <li>The item is defective, damaged during transit, or missing parts.</li>
                        <li>The wrong item was shipped to you.</li>
                    </ul>
                    <p class="mt-2 font-bold text-gray-800">You must report the issue within 3 days of delivery with clear photo/video evidence.</p>
                </x-shop.legal-section>

                <x-shop.legal-section icon="HandCoins" color="orange" title="2. Refund Process" heading="h3">
                    <p>
                        Once your claim is approved, we will initiate a refund to your original payment method. Depending on your bank or payment provider, refunds typically take 7-10 business days to reflect in your account. In some cases, we may offer store credit for faster resolution.
                    </p>
                </x-shop.legal-section>

                <x-shop.legal-section icon="ShieldCheck" color="teal" title="3. Out-of-Stock or Supplier Cancellation" heading="h3">
                    <p>
                        If an item ordered becomes discontinued or unavailable at the supplier prior to departure from China, a full 100% refund of any advance amount is automatically initiated to your payment method.
                    </p>
                </x-shop.legal-section>
            </div>
        @endif
    </div>
@endsection

