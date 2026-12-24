@extends('layouts.frontend')

@section('title', 'Wholesale Account')
@section('meta_description', 'Apply for a wholesale account to buy in bulk at wholesale prices.')

@php($inputClass = 'w-full px-4 py-2.5 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-600 focus:border-teal-600 transition')

@section('content')
    <div class="max-w-3xl mx-auto w-full p-4 md:p-6 lg:p-8">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-10">
            <h1 class="text-2xl font-black text-gray-900 mb-2">Apply for a wholesale account</h1>
            <p class="text-sm text-gray-600 mb-6">Buying in bulk for your business? Approved wholesale customers see tiered bulk prices on every product.</p>
            @if ($note)
                <div class="mb-6 rounded-lg bg-teal-50 border border-teal-100 p-4 text-sm text-gray-700 whitespace-pre-line">{{ $note }}</div>
            @endif

            @if ($user?->customer_group_id)
                <p class="rounded-lg bg-green-50 border border-green-200 p-4 text-sm font-medium text-green-700">Your account already has wholesale pricing.</p>
            @elseif ($existing && $existing->status === 'pending')
                <p class="rounded-lg bg-amber-50 border border-amber-200 p-4 text-sm font-medium text-amber-700">We received your application on {{ $existing->created_at->format('d M Y') }} and are reviewing it.</p>
            @else
                @if ($existing && $existing->status === 'rejected')
                    <p class="mb-4 text-sm text-gray-500">Your previous application wasn't approved. You're welcome to apply again with more details.</p>
                @endif
                <form method="POST" action="{{ route('wholesale.apply.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @csrf
                    @foreach ([
                        ['business_name', 'Business name', true, $existing?->business_name],
                        ['business_type', 'Business type', false, $existing?->business_type],
                        ['contact_name', 'Your name', true, $user?->name],
                        ['email', 'Email', true, $user?->email],
                        ['phone', 'Phone', true, $user?->phone],
                        ['tax_id', 'Trade licence / TIN', false, $existing?->tax_id],
                    ] as [$name, $label, $required, $default])
                        <div>
                            <label for="wh-{{ $name }}" class="block text-xs font-bold text-gray-800 mb-1.5">@if ($required)<span class="text-red-500">*</span> @endif{{ $label }}</label>
                            <input id="wh-{{ $name }}" type="{{ $name === 'email' ? 'email' : 'text' }}" name="{{ $name }}" value="{{ old($name, $default) }}" class="{{ $inputClass }}" @required($required) />
                            @error($name) <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <div class="md:col-span-2">
                        <label for="wh-address" class="block text-xs font-bold text-gray-800 mb-1.5">Business address</label>
                        <textarea id="wh-address" name="address" rows="2" class="{{ $inputClass }}">{{ old('address', $user?->address) }}</textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label for="wh-message" class="block text-xs font-bold text-gray-800 mb-1.5">What do you plan to buy?</label>
                        <textarea id="wh-message" name="message" rows="3" class="{{ $inputClass }}">{{ old('message') }}</textarea>
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="px-6 py-3 bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold rounded-lg">Submit application</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
