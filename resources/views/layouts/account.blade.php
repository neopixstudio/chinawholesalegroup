{{--
    Customer account pages: header, profile ribbon and floating chat button.
    Sections: title, account_tab, back_url (optional), header_actions (optional), account_content.
--}}
@extends('layouts.frontend')

@section('robots', 'noindex, nofollow')

@section('content')
    <div class="min-h-screen bg-gray-50 font-sans flex flex-col relative pb-20 md:pb-0">
        <div class="flex flex-1">
            <div class="flex-1 max-w-[1400px] mx-auto p-4 md:p-6 lg:p-8 w-full overflow-hidden">
                <x-shop.page-header :title="$__env->yieldContent('title')" :back-url="$__env->yieldContent('back_url', '/dashboard')">
                    <x-slot:actions>@yield('header_actions')</x-slot:actions>
                </x-shop.page-header>

                <x-shop.profile-ribbon :active="$__env->yieldContent('account_tab')" />

                @yield('account_content')
            </div>
        </div>

        <x-shop.chat-button />
    </div>
@endsection
