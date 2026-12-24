@extends('layouts.frontend')

@section('title', 'Contact Us')
@section('meta_description', 'Questions about an order, our products or a partnership? Contact our team by phone, email or our contact form.')
@section('inline_flash', '1')

@php
    $inputClass = 'w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 transition-all text-sm';
    $liveChat = ($siteSettings['enable_tawk_to'] ?? '1') !== '0'
        && (filled($siteSettings['tawk_property_id'] ?? null) || str_contains($siteSettings['tawk_direct_chat_link'] ?? '', 'tawk.to/chat/'));
@endphp

@section('content')
    <div class="max-w-6xl mx-auto w-full p-4 md:p-6 lg:p-8">
        {{-- Header --}}
        <div class="text-center max-w-2xl mx-auto mb-12 mt-8">
            <h1 class="text-3xl md:text-5xl font-black text-gray-900 mb-4 tracking-tight">Get in Touch</h1>
            <p class="text-lg text-gray-600 font-medium">Have a question about an order, our products, or want to partner with us? We'd love to hear from you.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- Contact Information --}}
            <address class="lg:col-span-1 space-y-4 not-italic">
                @if ($liveChat)
                    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-start gap-4">
                        <div class="w-12 h-12 rounded-full bg-teal-50 flex items-center justify-center flex-shrink-0 text-teal-600">
                            <x-shop.icon name="MessageCircle" :size="24" />
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-gray-900 mb-1">Live Chat</h2>
                            <p class="text-gray-600 text-sm leading-relaxed mb-2">Talk to our support team right now.</p>
                            <button type="button" data-open-chat class="text-teal-700 font-bold hover:underline">Start a chat</button>
                        </div>
                    </div>
                @endif

                @if (filled($siteSettings['contact_address'] ?? null))
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-start gap-4">
                    <div class="w-12 h-12 rounded-full bg-teal-50 flex items-center justify-center flex-shrink-0 text-teal-600">
                        <x-shop.icon name="MapPin" :size="24" />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 mb-1">Our Office</h2>
                        <p class="text-gray-600 text-sm leading-relaxed whitespace-pre-line">{{ $siteSettings['contact_address'] }}</p>
                    </div>
                </div>
                @endif

                @if (filled($siteSettings['contact_phone'] ?? null))

                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-start gap-4">
                    <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center flex-shrink-0 text-blue-600">
                        <x-shop.icon name="Phone" :size="24" />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 mb-1">Call Us</h2>
                        <p class="text-gray-600 text-sm leading-relaxed mb-2">We're available to take your call.</p>
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $siteSettings['contact_phone'] ?? '') }}" class="text-blue-600 font-bold hover:underline">{{ $siteSettings['contact_phone'] }}</a>
                    </div>
                </div>
                @endif

                @if (filled($siteSettings['contact_email'] ?? null))

                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-start gap-4">
                    <div class="w-12 h-12 rounded-full bg-purple-50 flex items-center justify-center flex-shrink-0 text-purple-600">
                        <x-shop.icon name="Mail" :size="24" />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 mb-1">Email Us</h2>
                        <p class="text-gray-600 text-sm leading-relaxed mb-2">Drop us a line anytime.</p>
                        <a href="mailto:{{ $siteSettings['contact_email'] ?? '' }}" class="text-purple-600 font-bold hover:underline">{{ $siteSettings['contact_email'] }}</a>
                    </div>
                </div>
                @endif

                @if (filled($store['contact_hours']))

                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-start gap-4">
                    <div class="w-12 h-12 rounded-full bg-orange-50 flex items-center justify-center flex-shrink-0 text-orange-600">
                        <x-shop.icon name="Clock" :size="24" />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 mb-1">Working Hours</h2>
                        <p class="text-gray-600 text-sm leading-relaxed whitespace-pre-line">{{ $store['contact_hours'] }}</p>
                    </div>
                </div>
                @endif
            </address>

            {{-- Contact Form --}}
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl p-6 md:p-10 border border-gray-100 shadow-sm h-full">
                    <div class="flex items-center gap-3 mb-8">
                        <x-shop.icon name="MessageSquare" :size="28" class="text-teal-600" />
                        <h2 class="text-2xl font-black text-gray-900">Send us a Message</h2>
                    </div>

                    @if (session('success'))
                        <div class="mb-8 p-4 bg-green-50 text-green-700 rounded-lg border border-green-200 flex items-center gap-3 font-medium" role="status">
                            <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0">
                                <x-shop.icon name="Check" :size="20" class="text-green-600" />
                            </div>
                            Thank you for reaching out! We've received your message and will get back to you shortly.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('contact.store') }}" class="space-y-6" x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="contact-name" class="block text-sm font-bold text-gray-700 mb-2">Your Name</label>
                                <input id="contact-name" type="text" name="name" value="{{ old('name') }}" required class="{{ $inputClass }}" placeholder="John Doe" />
                                @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="contact-email" class="block text-sm font-bold text-gray-700 mb-2">Email Address</label>
                                <input id="contact-email" type="email" name="email" value="{{ old('email') }}" required class="{{ $inputClass }}" placeholder="john@example.com" />
                                @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="contact-subject" class="block text-sm font-bold text-gray-700 mb-2">Subject</label>
                            <input id="contact-subject" type="text" name="subject" value="{{ old('subject') }}" required class="{{ $inputClass }}" placeholder="How can we help you?" />
                            @error('subject') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="contact-message" class="block text-sm font-bold text-gray-700 mb-2">Message</label>
                            <textarea id="contact-message" name="message" required rows="5" class="{{ $inputClass }} resize-y" placeholder="Provide as much detail as possible...">{{ old('message') }}</textarea>
                            @error('message') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <button
                            type="submit"
                            :disabled="submitting"
                            class="w-full md:w-auto px-8 py-3 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-lg shadow-md hover:shadow-lg transition-all disabled:opacity-70 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                        >
                            <span x-show="submitting" x-cloak>Sending...</span>
                            <span x-show="!submitting" class="flex items-center gap-2">
                                <span>Send Message</span>
                                <x-shop.icon name="Send" :size="18" />
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
