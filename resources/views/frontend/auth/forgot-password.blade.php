@extends('layouts.auth')

@section('title', 'Forgot password')
@section('auth_title', 'Forgot password')
@section('auth_description', "We'll email you a link to reset it.")

@section('auth')
    @if ($status)
        <div class="mb-6 rounded-lg bg-teal-50 px-3.5 py-2.5 text-sm text-teal-800">{{ $status }}</div>
    @endif

    <div class="space-y-6">
        <form method="POST" action="{{ route('password.email') }}" x-data="{ processing: false }" @submit="processing = true">
            @csrf
            <x-shop.auth-input name="email" label="Email address" type="email" autocomplete="off" autofocus placeholder="email@example.com" />

            <x-shop.auth-button class="mt-6" ::disabled="processing" data-test="email-password-reset-link-button">
                Send reset link
            </x-shop.auth-button>
        </form>

        <p class="text-center text-sm text-gray-500">
            Remembered it? <a href="{{ route('login') }}" class="font-semibold text-teal-700 hover:text-teal-800">Back to sign in</a>
        </p>
    </div>
@endsection
