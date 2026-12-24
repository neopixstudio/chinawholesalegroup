@extends('layouts.frontend')

@section('title', 'Notifications')
@section('robots', 'noindex, follow')

@php
    $unreadCount = $notifications->where('isRead', false)->count();
    $knownIcons = ['Package', 'Tag', 'AlertCircle', 'Info'];
@endphp

@section('content')
    <div class="max-w-[1000px] mx-auto w-full p-4 md:p-6 lg:p-8 flex flex-col gap-6">
        <x-shop.page-header title="Notifications" back-url="/">
            @if ($unreadCount > 0)
                <x-slot:actions>
                    <form method="POST" action="{{ route('notifications.readAll') }}" data-preserve-scroll>
                        @csrf
                        <button type="submit" class="flex items-center gap-2 text-sm font-bold text-teal-600 hover:text-teal-700 bg-teal-50 hover:bg-teal-100 px-4 py-2 rounded-lg transition-colors border border-teal-100">
                            <x-shop.icon name="CheckCheck" :size="16" />
                            Mark all as read
                        </button>
                    </form>
                </x-slot:actions>
            @endif
        </x-shop.page-header>

        @if (\App\Support\SystemSettings::firebaseWebConfig())
            <div x-data="pushOptIn" x-show="supported && state === 'default'" x-cloak class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-teal-100 bg-teal-50 p-4">
                <div class="flex items-center gap-3">
                    <x-shop.icon name="BellRing" :size="22" class="text-teal-700 shrink-0" />
                    <p class="text-sm text-teal-900">Get order updates and offers on this device, even when the store isn't open.</p>
                </div>
                <button type="button" @click="enable()" :disabled="busy" class="shrink-0 rounded-lg bg-teal-600 px-4 py-2 text-sm font-bold text-white hover:bg-teal-700 disabled:opacity-60">
                    Turn on notifications
                </button>
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            @forelse ($notifications as $notification)
                <form method="POST" action="{{ route('notifications.read', $notification['uuid']) }}" data-preserve-scroll>
                    @csrf
                    <button
                        type="submit"
                        @class([
                            'relative w-full text-left flex gap-4 p-5 md:p-6 border-b border-gray-50 hover:bg-gray-50/80 transition-colors cursor-pointer group',
                            'bg-blue-50/30' => ! $notification['isRead'],
                        ])
                    >
                        @unless ($notification['isRead'])
                            <span class="absolute left-0 top-0 bottom-0 w-1 bg-teal-500"></span>
                        @endunless

                        <span class="flex-shrink-0">
                            <span @class(['w-12 h-12 rounded-full flex items-center justify-center shadow-sm border border-white', $notification['bg'], $notification['color']])>
                                <x-shop.icon :name="in_array($notification['icon'], $knownIcons) ? $notification['icon'] : 'Bell'" :size="24" stroke-width="2.5" />
                            </span>
                        </span>

                        <span class="flex-1 min-w-0">
                            <span class="flex flex-col md:flex-row md:items-start justify-between gap-1 mb-1">
                                <span class="text-sm md:text-base font-bold text-gray-900 group-hover:text-teal-700 transition-colors">
                                    {{ $notification['title'] }}
                                </span>
                                <span class="text-xs font-semibold text-gray-400 whitespace-nowrap">
                                    {{ $notification['time'] }}
                                </span>
                            </span>
                            <span class="block text-sm text-gray-600 font-medium leading-relaxed">
                                {{ $notification['message'] }}
                            </span>
                        </span>
                    </button>
                </form>
            @empty
                <div class="flex flex-col items-center justify-center py-20 px-4 text-center">
                    <div class="w-24 h-24 bg-gray-50 rounded-full flex items-center justify-center mb-4 border-2 border-dashed border-gray-200">
                        <x-shop.icon name="Bell" :size="40" class="text-gray-300" />
                    </div>
                    <h2 class="text-lg font-bold text-gray-800 mb-2">No notifications yet</h2>
                    <p class="text-sm text-gray-500 max-w-sm">When you get orders, promos, or account updates, they will appear here.</p>
                    <a href="{{ route('home') }}" class="mt-6 px-6 py-2.5 bg-gray-900 hover:bg-gray-800 text-white font-bold rounded-lg transition-colors">
                        Continue Shopping
                    </a>
                </div>
            @endforelse
        </div>
    </div>
@endsection
