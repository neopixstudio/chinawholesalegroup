@extends('layouts.account')

@section('title', 'Points')
@section('account_tab', 'points')

@php($number = fn ($value) => rtrim(rtrim(number_format((float) $value, 2), '0'), '.'))

@section('account_content')
    <div class="grid grid-cols-1 lg:grid-cols-[300px_1fr] gap-6">
        <div class="bg-gradient-to-br from-orange-400 to-amber-500 rounded-xl p-6 text-white shadow-sm h-fit">
            <x-shop.icon name="Star" :size="28" class="fill-white mb-3" />
            <p class="text-sm font-medium opacity-90">Your points</p>
            <p class="text-4xl font-black">{{ number_format($total) }}</p>
            @if ($store['points_redeem_enabled'] === '1')
                <p class="text-sm font-medium mt-1">Worth {{ \App\Support\Money::format($total * (float) $store['points_value'], true) }} at checkout</p>
            @endif
            <p class="text-xs mt-3 opacity-90">You earn {{ $number($store['points_per_100']) }} {{ \Illuminate\Support\Str::plural('point', (float) $store['points_per_100'] == 1 ? 1 : 2) }} for every {{ \App\Support\Money::format(100, true) }} on delivered orders.</p>
            @if ($store['vip_enabled'] === '1' && (float) $store['points_vip_multiplier'] > 1)
                <p class="text-xs mt-2 opacity-90">{{ $store['vip_title'] }}: {{ $number($store['points_vip_multiplier']) }}× points{{ $isVip ? ' on your orders this month' : '' }}.</p>
            @endif
            @if ($store['points_redeem_enabled'] === '1')
                <p class="text-xs mt-2 opacity-90">Use them at checkout once you have {{ number_format((int) $store['points_min_redeem']) }}, for up to {{ $number($store['points_max_percent']) }}% of an order.</p>
            @endif
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 min-h-[300px]">
            <h2 class="font-bold text-gray-800 mb-2">Points history</h2>
            @forelse ($orders as $order)
                @foreach (array_filter(['Used on this order' => -$order->points_used, 'Earned on this delivered order' => (int) $order->points_earned]) as $label => $points)
                    <div class="flex items-center justify-between py-3 border-b border-gray-50 text-sm">
                        <div>
                            <a href="{{ route('orders.show', $order->order_number) }}" class="font-mono font-bold text-gray-800 hover:text-teal-700">{{ $order->order_number }}</a>
                            <span class="block text-xs text-gray-500">{{ $label }} · <x-shop.money base :value="$order->total_price" /></span>
                        </div>
                        <span class="font-bold {{ $points > 0 ? 'text-amber-600' : 'text-gray-700' }}">{{ $points > 0 ? '+' : '−' }}{{ number_format(abs($points)) }}</span>
                    </div>
                @endforeach
            @empty
                <x-shop.empty-state icon="Star" message="Points appear once an order is delivered." />
            @endforelse
        </div>
    </div>
@endsection
