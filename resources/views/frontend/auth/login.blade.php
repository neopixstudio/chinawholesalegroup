@extends('layouts.auth')

@section('title', 'Login')

@php
    /** @var array{password: bool, emailCode: bool, phone: bool, google: bool, facebook: bool} $methods */
    $methods ??= \App\Support\LoginMethods::forView();
    $hasEmail = $methods['password'] || $methods['emailCode'];
    $hasCode = $methods['emailCode'] || $methods['phone'];
    $social = array_filter(['google' => $methods['google'], 'facebook' => $methods['facebook']]);
    $anyMethod = $hasEmail || $methods['phone'] || $social;

    // Phone first when it is on; put the visitor back where they were after a failed attempt.
    $oldChannel = old('channel');
    $startTab = $methods['phone'] && ($oldChannel === 'phone' || (! $oldChannel && ! $errors->has('email')) || ! $hasEmail) ? 'phone' : 'email';
    $startEmailMode = $methods['password'] && ($oldChannel !== 'email' || ! $methods['emailCode']) ? 'password' : 'code';
    $startStep = $oldChannel && $errors->has('otp') ? 2 : 1;

    $input = 'w-full px-4 py-3 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 placeholder:text-gray-400 transition focus:outline-none focus:border-teal-600 focus:ring-1 focus:ring-teal-600';
    $button = 'w-full py-3 inline-flex items-center justify-center rounded-lg bg-teal-700 font-medium text-white shadow-sm transition hover:bg-teal-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-teal-600/25 disabled:opacity-50';
    $label = 'block mb-2 text-xs font-bold text-gray-800';
    $link = 'text-sm font-medium text-teal-700 hover:text-teal-800';
    $error = 'mt-1 text-xs font-medium text-red-600';
@endphp

@section('auth')
    <div
        x-data="customerLogin(@js([
            'tab' => $startTab,
            'emailMode' => $startEmailMode,
            'step' => $startStep,
            'email' => old('email', ''),
            'phone' => old('phone', ''),
            'errors' => collect($errors->getMessages())->map(fn ($messages) => $messages[0]),
        ]))"
    >
        <div class="mb-1 flex items-center justify-between">
            <h1 class="text-2xl font-black text-gray-900">
                <span x-show="step === 1" @if ($startStep !== 1) x-cloak @endif>Login</span>
                <span x-show="step === 2" @if ($startStep !== 2) x-cloak @endif>Enter your code</span>
            </h1>
            <button type="button" x-show="step === 2" @if ($startStep !== 2) x-cloak @endif @click="goBack()" class="flex items-center gap-1 text-sm text-gray-500 hover:text-gray-900">
                <x-shop.icon name="ArrowLeft" :size="16" /> Back
            </button>
        </div>
        <p x-show="step === 1" @if ($startStep !== 1) x-cloak @endif class="mb-6 text-sm font-medium text-gray-700">Sign in to your account</p>

        @if ($status)
            <div class="mb-5 rounded-lg bg-teal-50 px-3.5 py-2.5 text-sm text-teal-800">{{ $status }}</div>
        @endif
        @error('social')
            <div class="mb-5 rounded-lg bg-red-50 px-3.5 py-2.5 text-sm text-red-700">{{ $message }}</div>
        @enderror

        @unless ($anyMethod)
            <p class="rounded-lg bg-amber-50 px-3.5 py-3 text-sm text-amber-800">Sign-in is temporarily unavailable. Please try again later.</p>
        @endunless

        <div x-show="step === 1" @if ($startStep !== 1) x-cloak @endif>
            {{-- Social --}}
            @if ($social)
                <div class="grid gap-3 {{ count($social) > 1 ? 'grid-cols-2' : '' }}">
                    @if ($methods['google'])
                        <a href="{{ route('auth.social', 'google') }}" class="inline-flex h-11 items-center justify-center gap-2.5 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
                            <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
                            {{ count($social) > 1 ? 'Google' : 'Continue with Google' }}
                        </a>
                    @endif
                    @if ($methods['facebook'])
                        <a href="{{ route('auth.social', 'facebook') }}" class="inline-flex h-11 items-center justify-center gap-2.5 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 transition hover:bg-gray-50">
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#1877F2" d="M24 12a12 12 0 1 0-13.9 11.9v-8.4H7.1V12h3V9.4c0-3 1.8-4.7 4.5-4.7 1.3 0 2.7.2 2.7.2v3h-1.5c-1.5 0-2 .9-2 1.9V12h3.4l-.5 3.5h-2.9v8.4A12 12 0 0 0 24 12z"/></svg>
                            {{ count($social) > 1 ? 'Facebook' : 'Continue with Facebook' }}
                        </a>
                    @endif
                </div>
                @if ($hasEmail || $methods['phone'])
                    <div class="my-5 flex items-center gap-3 text-xs text-gray-400">
                        <span class="h-px flex-1 bg-gray-200"></span> or <span class="h-px flex-1 bg-gray-200"></span>
                    </div>
                @endif
            @endif

            {{-- Phone / Email tabs --}}
            @if ($hasEmail && $methods['phone'])
                <div class="mb-5 grid grid-cols-2 gap-1 rounded-lg bg-gray-100 p-1 text-sm font-medium" role="tablist">
                    <button type="button" role="tab" @click="switchTab('phone')" :aria-selected="tab === 'phone'" :class="tab === 'phone' ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-500 hover:text-gray-700'" class="rounded-md py-1.5 transition">Phone</button>
                    <button type="button" role="tab" @click="switchTab('email')" :aria-selected="tab === 'email'" :class="tab === 'email' ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-500 hover:text-gray-700'" class="rounded-md py-1.5 transition">Email</button>
                </div>
            @endif

            {{-- Phone: send SMS code --}}
            @if ($methods['phone'])
                <form x-show="tab === 'phone'" @if ($startTab !== 'phone') x-cloak @endif @submit.prevent="sendOtp('phone')" class="space-y-4">
                    <div>
                        <label for="login-phone" class="{{ $label }}"><span class="text-red-500">*</span> Mobile number</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm text-gray-500">+88</span>
                            <input id="login-phone" type="tel" x-model="phone" inputmode="tel" autocomplete="tel-national" class="{{ $input }} pl-12" placeholder="01XXXXXXXXX" required />
                        </div>
                        <p x-show="errors.phone" x-text="errors.phone" class="{{ $error }}" x-cloak></p>
                    </div>
                    <button :disabled="processing" type="submit" class="{{ $button }}"><span x-text="processing ? 'Sending…' : 'Send code'">Send code</span></button>
                </form>
            @endif

            {{-- Email + password (Fortify) --}}
            @if ($methods['password'])
                <form x-show="tab === 'email' && emailMode === 'password'" @if (! ($startTab === 'email' && $startEmailMode === 'password')) x-cloak @endif method="POST" action="{{ route('login.store') }}" @submit="processing = true" class="space-y-4">
                    @csrf
                    <input type="hidden" name="remember" value="1">
                    <div>
                        <label for="login-email" class="{{ $label }}"><span class="text-red-500">*</span> Email</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500"><x-shop.icon name="User" :size="16" /></span>
                            <input id="login-email" name="email" type="email" x-model="email" autocomplete="email" class="{{ $input }} pl-10" placeholder="you@example.com" required />
                        </div>
                        <p x-show="errors.email" x-text="errors.email" class="{{ $error }}" @unless ($errors->has('email')) x-cloak @endunless>{{ $errors->first('email') }}</p>
                    </div>
                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label for="login-password" class="text-xs font-bold text-gray-800"><span class="text-red-500">*</span> Password</label>
                            <a href="{{ route('password.request') }}" class="text-xs font-medium text-teal-700 hover:text-teal-800">Forgot password?</a>
                        </div>
                        <div class="relative" x-data="{ show: false }">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500"><x-shop.icon name="Lock" :size="16" /></span>
                            <input id="login-password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password" class="{{ $input }} pl-10 pr-14" required />
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-3.5 text-xs font-medium text-gray-500 hover:text-gray-800" x-text="show ? 'Hide' : 'Show'">Show</button>
                        </div>
                        @error('password') <p class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <button :disabled="processing" type="submit" class="{{ $button }}">Sign in</button>
                    @if ($methods['emailCode'])
                        <p class="text-center"><button type="button" @click="emailMode = 'code'; errors = {}" class="{{ $link }}">Email me a login code instead</button></p>
                    @endif
                </form>
            @endif

            {{-- Email: send login code --}}
            @if ($methods['emailCode'])
                <form x-show="tab === 'email' && emailMode === 'code'" @if (! ($startTab === 'email' && $startEmailMode === 'code')) x-cloak @endif @submit.prevent="sendOtp('email')" class="space-y-4">
                    <div>
                        <label for="login-email-code" class="{{ $label }}"><span class="text-red-500">*</span> Email</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500"><x-shop.icon name="User" :size="16" /></span>
                            <input id="login-email-code" type="email" x-model="email" autocomplete="email" class="{{ $input }} pl-10" placeholder="you@example.com" required />
                        </div>
                        <p x-show="errors.email" x-text="errors.email" class="{{ $error }}" x-cloak></p>
                    </div>
                    <button :disabled="processing" type="submit" class="{{ $button }}"><span x-text="processing ? 'Sending…' : 'Send code'">Send code</span></button>
                    @if ($methods['password'])
                        <p class="text-center"><button type="button" @click="emailMode = 'password'; errors = {}" class="{{ $link }}">Use my password instead</button></p>
                    @endif
                </form>
            @endif

            @if ($anyMethod)
                <p class="mt-6 text-center text-xs leading-relaxed text-gray-500">
                    New here? An account is created when you sign in. By continuing you agree to our
                    <a href="{{ route('terms') }}" target="_blank" class="underline hover:text-gray-700">Terms</a> and
                    <a href="{{ route('privacy') }}" target="_blank" class="underline hover:text-gray-700">Privacy Policy</a>.
                </p>
            @endif
            @if ($methods['password'] && Route::has('register'))
                <p class="mt-4 text-center text-sm text-gray-500">No account? <a href="{{ route('register') }}" class="{{ $link }}">Sign up with a password</a></p>
            @endif
        </div>

        {{-- Step 2: enter the code (email or SMS). A normal form post so the login redirect works. --}}
        @if ($hasCode)
            <form x-show="step === 2" @if ($startStep !== 2) x-cloak @endif method="POST" action="{{ route('login.verify-otp') }}" @submit="verifyOtp($event)">
                @csrf
                <input type="hidden" name="channel" :value="tab === 'phone' ? 'phone' : 'email'" value="{{ old('channel') }}">
                <input type="hidden" name="email" :value="email" value="{{ old('email') }}">
                <input type="hidden" name="phone" :value="phone" value="{{ old('phone') }}">

                <p class="mb-5 text-sm text-gray-500" x-text="tab === 'phone' ? `We sent a 6-digit code by SMS to ${phone}.` : `We sent a 6-digit code to ${email}.`"></p>

                <label for="login-otp" class="sr-only">6-digit code</label>
                <input id="login-otp" name="otp" type="text" x-model="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required
                    class="h-14 w-full rounded-lg border border-gray-300 bg-white text-center text-xl font-semibold tracking-[0.5em] text-gray-900 transition focus:outline-none focus:border-teal-600 focus:ring-4 focus:ring-teal-600/10" />
                <p x-show="errors.otp || errors.email || errors.phone" x-text="errors.otp || errors.email || errors.phone" class="{{ $error }}" @unless ($errors->hasAny(['otp', 'email', 'phone'])) x-cloak @endunless>{{ $errors->first('otp') ?: ($errors->first('email') ?: $errors->first('phone')) }}</p>

                <button :disabled="processing" type="submit" class="{{ $button }} mt-5"><span x-text="processing ? 'Verifying…' : 'Verify & sign in'">Verify &amp; sign in</span></button>

                <p class="mt-4 text-center text-sm text-gray-500">
                    Didn't get it?
                    <button type="button" @click="countdown === 0 && sendOtp(tab === 'phone' ? 'phone' : 'email')" :class="countdown === 0 ? 'text-teal-700 hover:text-teal-800' : 'text-gray-400 cursor-not-allowed'" class="font-medium">
                        <span x-text="countdown > 0 ? `Resend in ${countdown}s` : 'Resend code'">Resend code</span>
                    </button>
                </p>
            </form>
        @endif
    </div>
@endsection
