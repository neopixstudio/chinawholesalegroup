{{-- The chat assistant's button makes room for this one (partials/floating-chat). --}}
@php(view()->share('hasChatButton', true))
@php($unread = auth()->user()?->chatMessages()->where('sender', 'admin')->whereNull('read_at')->count() ?? 0)

<a href="{{ route('chat') }}" class="fixed bottom-6 right-6 w-14 h-14 rounded-full bg-teal-700 hover:bg-teal-800 text-white shadow-xl flex items-center justify-center transition z-50 group" aria-label="Chat with us{{ $unread ? " ({$unread} unread)" : '' }}">
    <x-shop.icon name="MessageSquareMore" :size="28" />
    @if ($unread)
        <span class="absolute -top-1 -right-1 bg-red-500 text-white text-2xs font-bold rounded-full h-5 min-w-5 px-1 flex items-center justify-center ring-2 ring-white">{{ $unread }}</span>
    @endif
</a>
