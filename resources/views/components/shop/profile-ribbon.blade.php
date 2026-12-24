@props(['active' => 'dashboard'])

@php
    $menuItems = [
        ['id' => 'dashboard', 'name' => 'Dashboard', 'icon' => 'LayoutGrid'],
        ['id' => 'orders', 'name' => 'Orders', 'icon' => 'ShoppingBag'],
        ['id' => 'payments', 'name' => 'Payments', 'icon' => 'Wallet'],
        ['id' => 'qc', 'name' => 'QC', 'icon' => 'CircleCheckBig'],
        ['id' => 'complain', 'name' => 'Complain', 'icon' => 'MessageSquareWarning'],
        ['id' => 'support', 'name' => 'Support', 'icon' => 'Headset'],
        ['id' => 'points', 'name' => 'Points', 'icon' => 'Star'],
        ['id' => 'delivery', 'name' => 'Delivery', 'icon' => 'Truck'],
        ['id' => 'refunds', 'name' => 'Refunds', 'icon' => 'Banknote'],
        ['id' => 'settings', 'name' => 'Settings', 'icon' => 'Settings'],
    ];
    $itemClass = 'flex flex-col items-center justify-center gap-2 p-3 rounded-xl transition cursor-pointer min-w-[80px]';
    $user = auth()->user();
@endphp

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-col xl:flex-row items-center gap-6 overflow-hidden">
    {{-- User Info --}}
    <div class="flex items-center gap-4 min-w-[300px] shrink-0">
        @if ($user?->avatarUrl())
            <img src="{{ $user->avatarUrl() }}" alt="" class="w-16 h-16 rounded-full object-cover" />
        @else
            <div class="w-16 h-16 rounded-full bg-teal-100 text-teal-700 flex items-center justify-center text-2xl font-bold">{{ mb_strtoupper(mb_substr($user?->name ?? '?', 0, 1)) }}</div>
        @endif
        <div>
            <h2 class="text-sm font-bold text-gray-800">{{ $user?->name }}</h2>
            <p class="text-xs text-gray-500 mb-1">{{ $user?->email }}</p>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 border border-orange-100">
                <div class="bg-orange-400 rounded-full w-4 h-4 flex items-center justify-center">
                    <x-shop.icon name="Star" :size="10" class="text-white fill-white" />
                </div>
                <a href="{{ route('points') }}" class="text-xs font-bold text-gray-800">{{ number_format($user?->points() ?? 0) }} Points</a>
            </div>
        </div>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-x-auto w-full scrollbar-hide flex" aria-label="Account">
        <div class="flex items-center gap-2 md:gap-4 min-w-max pr-2 xl:ml-auto">
            @foreach ($menuItems as $item)
                <a href="{{ route($item['id']) }}" @class([$itemClass, $active === $item['id'] ? 'bg-gray-100' : 'hover:bg-gray-50']) @if ($active === $item['id']) aria-current="page" @endif>
                    <x-shop.icon :name="$item['icon']" :size="24" class="text-teal-700" />
                    <span class="text-xs font-bold text-gray-800">{{ $item['name'] }}</span>
                </a>
            @endforeach

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ $itemClass }} hover:bg-gray-50">
                    <x-shop.icon name="LogOut" :size="24" class="text-teal-700" />
                    <span class="text-xs font-bold text-gray-800">Logout</span>
                </button>
            </form>
        </div>
    </nav>
</div>
