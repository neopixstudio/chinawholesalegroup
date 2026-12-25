{{--
    Authentication screens: a centered card (logo, then the form) inside the storefront shell.
    Matches the admin login (resources/js/pages/admin/auth/Login.vue).
    Sections: title, auth_title (optional), auth_description (optional), auth_width (optional), auth.
--}}
@extends('layouts.frontend')

@section('robots', 'noindex, nofollow')

@php
    $authSiteName = $siteSettings['site_name'] ?? config('app.name');
    $authLogo = ! empty($siteSettings['site_logo']) ? asset('storage/' . $siteSettings['site_logo']) : null;
@endphp

@section('content')
    <div class="flex flex-1 items-center justify-center p-4">
        <div class="w-full @yield('auth_width', 'max-w-md') rounded-2xl border border-gray-100 bg-white p-8 shadow-sm md:p-12">
            <a href="{{ route('home') }}" class="mb-6 flex items-center justify-center" aria-label="{{ $authSiteName }} home">
                @if ($authLogo)
                    <img src="{{ $authLogo }}" alt="{{ $authSiteName }}" class="h-12 w-auto max-w-[220px] object-contain" />
                @else
                    <span class="flex items-center gap-2.5 text-teal-800">
                        <x-shop.icon name="ShoppingCart" :size="24" stroke-width="2.5" />
                        <span class="text-2xl font-black tracking-tight">{{ $authSiteName }}</span>
                    </span>
                @endif
            </a>

            @hasSection('auth_title')
                <div class="mb-6 space-y-1">
                    <h1 class="text-2xl font-black text-gray-900">@yield('auth_title')</h1>
                    @hasSection('auth_description')
                        <p class="text-sm font-medium text-gray-700">@yield('auth_description')</p>
                    @endif
                </div>
            @endif

            @yield('auth')
        </div>
    </div>
@endsection
