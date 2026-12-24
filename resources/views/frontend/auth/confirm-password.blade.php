@extends('layouts.auth')

@section('title', 'Confirm password')
@section('auth_title', 'Confirm password')
@section('auth_description', 'Enter your password to continue.')

@section('auth')
    <form method="POST" action="{{ route('password.confirm.store') }}" x-data="{ processing: false }" @submit="processing = true">
        @csrf
        <div class="space-y-6">
            <x-shop.auth-input name="password" label="Password" type="password" required autocomplete="current-password" autofocus />

            <x-shop.auth-button ::disabled="processing" data-test="confirm-password-button">
                Confirm password
            </x-shop.auth-button>
        </div>
    </form>
@endsection
