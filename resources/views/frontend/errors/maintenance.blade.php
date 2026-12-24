@extends('layouts.frontend')

@section('title', $title)
@section('bare', '1')

@section('content')
    <main class="min-h-screen flex items-center justify-center p-6">
        <div class="max-w-lg w-full bg-white rounded-2xl border border-gray-100 shadow-sm p-8 md:p-10 text-center">
            @if (! empty($siteSettings['site_logo']))
                <img src="{{ asset('storage/' . $siteSettings['site_logo']) }}" alt="{{ $siteSettings['site_name'] ?? config('app.name') }}" class="h-12 w-auto mx-auto mb-8 object-contain" />
            @endif

            <div class="w-14 h-14 rounded-full bg-teal-50 text-teal-600 flex items-center justify-center mx-auto mb-5">
                <x-shop.icon name="Wrench" :size="26" />
            </div>

            <h1 class="text-2xl md:text-3xl font-black text-gray-900 mb-3">{{ $title }}</h1>
            <p class="text-gray-600 text-sm leading-relaxed whitespace-pre-line">{{ $message }}</p>

            @if ($endsAt)
                <p class="mt-6 inline-flex items-center gap-2 rounded-full bg-teal-50 px-4 py-2 text-xs font-semibold text-teal-800">
                    <x-shop.icon name="Clock" :size="14" />
                    Expected back {{ $endsAt->format('j M Y, g:i A') }}
                </p>
            @endif

            @if (filled($siteSettings['contact_phone'] ?? null) || filled($siteSettings['contact_email'] ?? null))
                <div class="mt-8 pt-6 border-t border-gray-100 text-sm text-gray-500 space-y-1">
                    <p>Need help with an order?</p>
                    @if (filled($siteSettings['contact_phone'] ?? null))
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $siteSettings['contact_phone']) }}" class="block font-semibold text-teal-700 hover:underline">{{ $siteSettings['contact_phone'] }}</a>
                    @endif
                    @if (filled($siteSettings['contact_email'] ?? null))
                        <a href="mailto:{{ $siteSettings['contact_email'] }}" class="block font-semibold text-teal-700 hover:underline">{{ $siteSettings['contact_email'] }}</a>
                    @endif
                </div>
            @endif
        </div>
    </main>
@endsection
