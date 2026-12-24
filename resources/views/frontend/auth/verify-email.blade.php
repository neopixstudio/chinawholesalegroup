@extends('layouts.auth')

@section('title', 'Verify your email')
@section('auth_title', 'Verify your email')
@section('auth_description', 'Click the link we emailed you to continue.')

@section('auth')
    @if ($status === 'verification-link-sent')
        <div class="mb-6 rounded-lg bg-teal-50 px-3.5 py-2.5 text-sm text-teal-800">A new link is on its way.</div>
    @endif

    <div class="space-y-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-shop.auth-button>Resend verification email</x-shop.auth-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="mx-auto block text-sm font-medium text-gray-500 hover:text-gray-900">Log out</button>
        </form>
    </div>
@endsection
