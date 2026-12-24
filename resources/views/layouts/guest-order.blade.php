{{-- An order placed without an account: the account page without the profile. --}}
@extends('layouts.frontend')

@section('robots', 'noindex, nofollow')

@section('content')
    <div class="min-h-screen bg-gray-50 font-sans pb-20 md:pb-0">
        <div class="max-w-[1400px] mx-auto p-4 md:p-6 lg:p-8 w-full">
            <x-shop.page-header :title="$__env->yieldContent('title')" back-url="/" />

            @yield('account_content')
        </div>
    </div>
@endsection
