@extends('layouts.auth')

@section('title', 'Register')
@section('auth_title', 'Create an account')

@section('auth')
    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6" x-data="{ processing: false }" @submit="processing = true">
        @csrf
        <div class="grid gap-5">
            <x-shop.auth-input name="name" label="Name" required autofocus autocomplete="name" placeholder="Full name" />
            <x-shop.auth-input name="email" label="Email address" type="email" required autocomplete="email" placeholder="email@example.com" />
            <x-shop.auth-input name="password" label="Password" type="password" required autocomplete="new-password" placeholder="Password" :passwordrules="$passwordRules" />
            <x-shop.auth-input name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" placeholder="Confirm password" :passwordrules="$passwordRules" />

            <label class="flex items-start gap-2 text-sm text-gray-600 cursor-pointer">
                <input type="checkbox" name="terms" value="1" required @checked(old('terms')) class="mt-0.5 h-4 w-4 shrink-0 rounded border-gray-300 accent-teal-700">
                <span class="leading-snug">I agree to the <a href="{{ route('terms') }}" target="_blank" class="font-medium text-teal-700 hover:text-teal-800 hover:underline">Terms &amp; Conditions</a> and <a href="{{ route('privacy') }}" target="_blank" class="font-medium text-teal-700 hover:text-teal-800 hover:underline">Privacy Policy</a>.</span>
            </label>
            @error('terms') <p class="text-xs font-medium text-red-600 -mt-3">{{ $message }}</p> @enderror

            <x-shop.auth-button ::disabled="processing" data-test="register-user-button">
                Create account
            </x-shop.auth-button>
        </div>

        <div class="text-center text-sm text-gray-500">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-teal-700 hover:text-teal-800">Sign in</a>
        </div>
    </form>
@endsection
