@extends('layouts.auth')

@section('title', 'Reset password')
@section('auth_title', 'Reset password')

@section('auth')
    <form method="POST" action="{{ route('password.update') }}" x-data="{ processing: false }" @submit="processing = true">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="grid gap-5">
            <x-shop.auth-input name="email" label="Email" type="email" :value="$email" autocomplete="email" readonly />
            <x-shop.auth-input name="password" label="New password" type="password" autocomplete="new-password" autofocus :passwordrules="$passwordRules" />
            <x-shop.auth-input name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" :passwordrules="$passwordRules" />

            <x-shop.auth-button ::disabled="processing" data-test="reset-password-button">
                Reset password
            </x-shop.auth-button>
        </div>
    </form>
@endsection
