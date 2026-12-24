<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @include('frontend.partials.seo')

        @if (! empty($siteSettings['site_favicon']))
            <link rel="icon" href="{{ asset('storage/' . $siteSettings['site_favicon']) }}">
            <link rel="apple-touch-icon" href="{{ asset('storage/' . $siteSettings['site_favicon']) }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="any">
            <link rel="icon" href="/favicon.svg" type="image/svg+xml">
            <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @endif

        @fonts

        <script>window.storeCurrency = @js(\App\Support\Money::display());</script>
        @if ($firebaseConfig = \App\Support\SystemSettings::firebaseWebConfig())
            <script>window.firebasePush = @js(['config' => $firebaseConfig, 'vapidKey' => \App\Support\SystemSettings::get('firebase_vapid_key'), 'subscribeUrl' => route('push.subscribe')]);</script>
        @endif
        @vite(['resources/css/app.css', 'resources/js/frontend.ts'])
        @stack('head')
    </head>
    <body class="storefront font-sans antialiased bg-gray-50">
        @include('frontend.partials.seo-body')
        @hasSection('bare')
            @yield('content')
        @else
            <div x-data="{ sidebarOpen: false }" class="min-h-screen bg-gray-50 font-sans flex flex-col relative pb-20 md:pb-0">
                @include('frontend.partials.header')

                <div class="flex flex-1">
                    @include('frontend.partials.sidebar')

                    <main id="main-content" class="flex-1 w-full min-w-0 overflow-x-clip flex flex-col">
                        @yield('content')
                    </main>
                </div>

                @include('frontend.partials.mobile-nav')
            </div>
        @endif

        @include('frontend.partials.floating-chat')
        @include('frontend.partials.toast')
        @stack('modals')
    </body>
</html>
