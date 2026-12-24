@extends('layouts.auth')

@section('title', 'Two-factor authentication')

@php
    $recovery = $errors->has('recovery_code');
@endphp

@section('auth')
    <div class="space-y-6" x-data="{ recovery: @js($recovery) }">
        <div class="space-y-2">
            <h1 class="text-xl font-semibold tracking-tight text-gray-900" x-text="recovery ? 'Recovery code' : 'Authentication code'">{{ $recovery ? 'Recovery code' : 'Authentication code' }}</h1>
            <p class="text-sm text-gray-500" x-text="recovery
                ? 'Enter one of your recovery codes.'
                : 'Enter the code from your authenticator app.'">
                {{ $recovery
                    ? 'Enter one of your recovery codes.'
                    : 'Enter the code from your authenticator app.' }}
            </p>
        </div>

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-5">
            @csrf
            <template x-if="!recovery">
                <div class="space-y-1.5">
                    <label for="code" class="sr-only">Authentication code</label>
                    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus
                        class="h-14 w-full rounded-lg border border-gray-300 bg-white text-center text-xl font-semibold tracking-[0.5em] text-gray-900 shadow-xs transition focus:outline-none focus:border-teal-600 focus:ring-4 focus:ring-teal-600/10" />
                    @error('code') <p class="text-center text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
            </template>

            <template x-if="recovery">
                <div class="space-y-2">
                    <label for="recovery_code" class="sr-only">Recovery code</label>
                    <input id="recovery_code" name="recovery_code" type="text" placeholder="Enter recovery code" required autofocus
                        class="block h-11 w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-900 placeholder:text-gray-400 shadow-xs transition focus:outline-none focus:border-teal-600 focus:ring-4 focus:ring-teal-600/10" />
                    @error('recovery_code') <p class="text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
            </template>

            <x-shop.auth-button>Continue</x-shop.auth-button>

            <div class="text-center text-sm text-gray-500">
                <button type="button" class="font-semibold text-teal-700 hover:text-teal-800" @click="recovery = !recovery"
                    x-text="recovery ? 'Use authenticator code' : 'Use a recovery code'">Use a recovery code</button>
            </div>
        </form>
    </div>
@endsection
