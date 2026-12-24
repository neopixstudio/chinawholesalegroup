@php
    $isActive = fn (string $pattern) => request()->is($pattern);
    $accountRoute = auth()->check() ? 'dashboard' : 'login';
    $items = [
        ['href' => route('home'), 'icon' => 'Home', 'label' => 'Home', 'active' => $isActive('/'), 'activeClass' => 'text-teal-600', 'hover' => 'hover:text-teal-600'],
        ['href' => route('notifications'), 'icon' => 'Bell', 'label' => 'Updates', 'active' => $isActive('notifications*'), 'activeClass' => 'text-teal-600', 'hover' => 'hover:text-teal-600', 'dot' => $unreadNotifications > 0],
        ['href' => route('wishlist'), 'icon' => 'Heart', 'label' => 'Wishlist', 'active' => $isActive('wishlist*'), 'activeClass' => 'text-pink-500', 'hover' => 'hover:text-pink-500'],
        ['href' => route('cart'), 'icon' => 'ShoppingCart', 'label' => 'Cart', 'active' => $isActive('cart*'), 'activeClass' => 'text-teal-600', 'hover' => 'hover:text-teal-600', 'badge' => $cartCount],
        ['href' => route($accountRoute), 'icon' => 'User', 'label' => auth()->check() ? 'Account' : 'Login', 'active' => $isActive($accountRoute.'*'), 'activeClass' => 'text-teal-600', 'hover' => 'hover:text-teal-600'],
    ];
@endphp

<nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white/90 backdrop-blur-lg border-t border-gray-200/50 flex items-center justify-around z-50 px-2 py-2 pb-[env(safe-area-inset-bottom,0.5rem)] shadow-[0_-4px_20px_-10px_rgba(0,0,0,0.1)]" aria-label="Mobile">
    @foreach ($items as $item)
        <a href="{{ $item['href'] }}" @class(['relative flex flex-col items-center p-2 transition-colors', $item['hover'], $item['active'] ? $item['activeClass'] : 'text-gray-500'])>
            <x-shop.icon :name="$item['icon']" :size="24" :stroke-width="$item['active'] ? 2.5 : 2" />
            <span class="text-2xs font-semibold mt-1">{{ $item['label'] }}</span>

            @if (! empty($item['dot']))
                <span class="absolute top-1 right-2 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
            @endif

            @if (! empty($item['badge']))
                <span class="absolute top-0 right-1 bg-gradient-to-r from-teal-500 to-teal-600 text-2xs text-white rounded-full h-4 w-4 flex items-center justify-center font-bold ring-2 ring-white">
                    {{ $item['badge'] }}
                </span>
            @endif
        </a>
    @endforeach
</nav>
