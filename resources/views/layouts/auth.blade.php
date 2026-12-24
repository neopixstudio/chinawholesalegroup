{{--
    Centered layout for authentication screens: logo, then the form.
    Sections: title, auth_title (optional), auth_description (optional), auth_width (optional), auth.
--}}
@extends('layouts.frontend')

@section('bare', '1')
@section('robots', 'noindex, nofollow')

@php
    $authSiteName = $siteSettings['site_name'] ?? config('app.name');
    $authLogo = ! empty($siteSettings['site_logo']) ? asset('storage/' . $siteSettings['site_logo']) : null;
@endphp

@section('content')
    <main class="flex min-h-svh flex-col items-center bg-gray-50 px-4 py-10 sm:justify-center">
        <a href="{{ route('home') }}" class="mb-8" aria-label="{{ $authSiteName }} home">
            @if ($authLogo)
                <img src="{{ $authLogo }}" alt="{{ $authSiteName }}" class="h-10 w-auto max-w-[200px] object-contain" />
            @else
                <span class="flex items-center gap-2 text-teal-800">
                    <x-shop.icon name="ShoppingCart" :size="22" stroke-width="2.5" />
                    <span class="text-lg font-bold tracking-tight">{{ $authSiteName }}</span>
                </span>
            @endif
        </a>

        <div class="w-full @yield('auth_width', 'max-w-sm') rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            @hasSection('auth_title')
                <div class="mb-6 space-y-1.5">
                    <h1 class="text-xl font-semibold tracking-tight text-gray-900">@yield('auth_title')</h1>
                    @hasSection('auth_description')
                        <p class="text-sm text-gray-500">@yield('auth_description')</p>
                    @endif
                </div>
            @endif

            @yield('auth')
        </div>
    </main>
@endsection
