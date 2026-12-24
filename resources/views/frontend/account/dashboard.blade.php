@extends('layouts.account')

@section('title', 'Dashboard')
@section('account_tab', 'dashboard')
@section('back_url', '/')

@php
    $vipOn = ($store['vip_enabled'] ?? '0') === '1';
    $vipProgress = $vipThreshold > 0 ? min(100, $monthSpend / $vipThreshold * 100) : 0;
@endphp

@section('account_content')
    <div class="grid grid-cols-1 lg:grid-cols-[1fr_300px] gap-6">
        <div class="space-y-4">
            {{-- Order Stats --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($stats as $label => $stat)
                    <a href="{{ route('orders', ['status' => ['Pending' => 'pending', 'Processing' => 'processing', 'Completed' => 'delivered'][$label]]) }}" class="bg-gray-50 rounded-xl p-6 flex items-center justify-between border border-gray-100 hover:border-teal-200 transition">
                        <div>
                            <p class="text-sm font-bold text-gray-800 mb-1">{{ $label }}</p>
                            <p class="text-2xl font-black text-gray-900">{{ $stat['count'] }}</p>
                        </div>
                        <div class="relative w-16 h-16 rounded-full flex items-center justify-center bg-white shadow-sm border border-gray-200"
                            style="background: conic-gradient(var(--color-teal-600) {{ $stat['percent'] * 3.6 }}deg, #f3f4f6 0deg)">
                            <span class="w-12 h-12 rounded-full bg-white flex items-center justify-center text-sm font-bold text-gray-800">{{ $stat['percent'] }}%</span>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- VIP progress --}}
            @if ($vipOn)
                <div class="border-2 border-dashed border-teal-400 rounded-xl p-6 bg-white">
                    <div class="flex items-center gap-2 mb-3">
                        <x-shop.icon name="Crown" :size="24" class="text-yellow-500 fill-yellow-500" />
                        <h2 class="text-lg font-bold text-gray-800">{{ $store['vip_title'] }}</h2>
                        @if ($isVip)
                            <span class="ml-auto text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 rounded-full px-2 py-0.5">VIP until {{ now()->endOfMonth()->format('j M') }}</span>
                        @endif
                        @if ($vipThreshold > 0 && $monthSpend >= $vipThreshold)
                            <span class="ml-auto text-xs font-bold text-green-700 bg-green-50 border border-green-200 rounded-full px-2 py-0.5">Qualified this month</span>
                        @endif
                    </div>
                    @if ($store['vip_description'])
                        <p class="text-sm font-medium text-gray-700 mb-4 leading-relaxed">{{ $store['vip_description'] }}</p>
                    @endif
                    @if ($perks = \App\Support\StoreSettings::vipPerks())
                        <ul class="space-y-2 mb-5">
                            @foreach ($perks as $perk)
                                <li class="flex items-center gap-3">
                                    <x-shop.icon name="CircleCheck" :size="18" class="text-emerald-500 fill-emerald-100 shrink-0" />
                                    <span class="text-sm font-bold text-gray-800">{{ $perk }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="pt-4 border-t border-dashed border-teal-200">
                        <div class="flex justify-between text-sm mb-2">
                            <span class="font-bold text-gray-800">This month: <x-shop.money base :value="$monthSpend" /></span>
                            <span class="text-gray-500">Goal: <x-shop.money base :value="$vipThreshold" /></span>
                        </div>
                        <div class="h-2 rounded-full bg-teal-50 overflow-hidden"><div class="h-full bg-teal-500 rounded-full" style="width: {{ $vipProgress }}%"></div></div>
                    </div>
                </div>
            @endif

            {{-- Recent orders --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold text-gray-800">Recent orders</h2>
                    <a href="{{ route('orders') }}" class="text-xs font-bold text-teal-700 hover:underline">All orders</a>
                </div>
                @forelse ($recentOrders as $order)
                    <a href="{{ route('orders.show', $order->order_number) }}" class="flex items-center justify-between gap-3 py-2.5 border-t border-gray-50 text-sm hover:bg-gray-50 -mx-2 px-2 rounded">
                        <span class="font-mono font-bold text-gray-800">{{ $order->order_number }}</span>
                        <span class="text-gray-500 hidden sm:inline">{{ $order->created_at->format('d M Y') }}</span>
                        <x-shop.money base :value="$order->total_price" class="font-bold text-gray-900" />
                        <x-shop.status-badge :status="$order->status" />
                    </a>
                @empty
                    <x-shop.empty-state icon="ShoppingBag" message="You haven't placed any orders yet.">
                        <a href="{{ route('products') }}" class="mt-3 text-sm font-bold text-teal-700 hover:underline">Start shopping</a>
                    </x-shop.empty-state>
                @endforelse
            </div>
        </div>

        {{-- Account Manager --}}
        @if ($store['manager_name'])
            <div>
                <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-12 h-12 rounded bg-teal-600 text-white flex items-center justify-center text-xl font-bold">{{ mb_substr($store['manager_name'], 0, 1) }}</div>
                        @if ($store['manager_phone'])
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $store['manager_phone']) }}" class="w-8 h-8 rounded-full bg-emerald-500 hover:bg-emerald-600 transition flex items-center justify-center text-white" aria-label="Call {{ $store['manager_name'] }}">
                                <x-shop.icon name="PhoneCall" :size="16" />
                            </a>
                        @endif
                    </div>
                    <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-1">Your account manager</p>
                    <h2 class="text-base font-bold text-gray-900 mb-1">{{ $store['manager_name'] }}</h2>
                    @if ($store['manager_phone'])
                        <p class="text-base font-bold text-teal-600 mb-4">{{ $store['manager_phone'] }}</p>
                    @endif
                    <p class="text-sm font-medium text-gray-500 leading-relaxed mb-4">{{ $store['manager_message'] }}</p>
                    <a href="{{ route('chat') }}" class="block text-center rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold py-2">Send a message</a>
                </div>
            </div>
        @endif
    </div>
@endsection
