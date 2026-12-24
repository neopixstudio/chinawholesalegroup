@extends('layouts.frontend')

@section('title', 'Cart')
@section('robots', 'noindex, follow')

@php
    if (! empty($cartItems)) {
        $trackItems = collect($cartItems)->map(fn ($line) => \App\Support\Tracking::cartItem($line))->all();
        \App\Support\Tracking::event('view_cart', \App\Support\Tracking::ecommerce($trackItems));
    }
@endphp

@section('content')
    <div class="min-h-screen bg-gray-50 font-sans flex flex-col relative pb-20 md:pb-0">
        <div class="flex flex-1">
            <div class="flex-1 w-full overflow-hidden flex flex-col">
                <x-shop.page-header title="Cart" back-url="/" />

                <div
                    class="max-w-[1400px] mx-auto w-full p-4 md:p-6 lg:p-8 flex flex-col lg:flex-row gap-6"
                    x-data="{
                        rows: @js(array_column($cartItems, 'rowId')),
                        selected: @js(array_column($cartItems, 'rowId')),
                        get allSelected() { return this.rows.length > 0 && this.selected.length === this.rows.length },
                        toggleAll() { this.selected = this.allSelected ? [] : [...this.rows] },
                        toggleRow(id) { this.selected = this.selected.includes(id) ? this.selected.filter(r => r !== id) : [...this.selected, id] },
                    }"
                >
                    {{-- Cart Items --}}
                    <div class="flex-1 flex flex-col gap-4">
                        @if (empty($cartItems))
                            <div class="bg-white rounded-xl shadow-sm p-16 flex flex-col items-center justify-center text-center">
                                <x-shop.icon name="ShoppingCart" :size="64" class="text-gray-200 mb-4" />
                                <h2 class="text-xl font-bold text-gray-700 mb-2">Your cart is empty</h2>
                                <p class="text-sm text-gray-400 mb-6">Add items from the product page to get started.</p>
                                <a href="{{ route('products') }}" class="px-6 py-2.5 bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold rounded-lg transition">
                                    Browse Products
                                </a>
                            </div>
                        @else
                            {{-- Select All Bar --}}
                            <div class="bg-white rounded-lg p-3.5 flex items-center justify-between shadow-sm">
                                <button type="button" class="flex items-center gap-3 cursor-pointer" @click="toggleAll()">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-white flex-shrink-0 transition bg-teal-600" :class="{ 'bg-teal-600': allSelected, 'bg-gray-200': !allSelected }">
                                        <x-shop.icon name="Check" :size="14" stroke-width="3" />
                                    </span>
                                    <span class="font-bold text-sm text-gray-800">Select All</span>
                                </button>
                                <div class="px-3 py-1 bg-blue-50 text-blue-500 text-xs font-bold rounded-full border border-blue-100">
                                    <span x-text="selected.length">{{ count($cartItems) }}</span> of {{ count($cartItems) }} selected
                                </div>
                            </div>

                            {{-- Cart Item Cards --}}
                            @foreach ($cartItems as $item)
                                @php($rowId = $item['rowId'])
                                <div class="bg-white rounded-lg shadow-sm p-4 md:p-5 flex flex-col gap-4 transition" x-data="{ removing: false }" :class="{ 'opacity-50 pointer-events-none': removing }">
                                    {{-- Shipping Method (per item). Local stock has no air/sea choice. --}}
                                    @if ($item['shipping_method'] === \App\Support\Delivery::LOCAL)
                                        <div class="rounded-lg p-2.5 text-center border-2 border-teal-600 text-teal-700 bg-teal-50 text-xs font-bold">
                                            <x-shop.icon name="Truck" :size="16" class="mx-auto mb-1 text-teal-600" />
                                            {{ $item['delivery']['local']['label'] }}{{ $item['delivery']['local']['time'] ? ' · '.$item['delivery']['local']['time'] : '' }}
                                        </div>
                                    @else
                                    <form method="POST" action="{{ route('cart.update', $rowId) }}" data-preserve-scroll class="flex gap-2">
                                        @csrf
                                        @method('PATCH')
                                        @foreach ($item['delivery'] as $method => $option)
                                            @php([$icon, $label] = [$option['icon'], $option['label'].' · '.$option['time']])
                                            <button
                                                type="submit"
                                                name="shipping_method"
                                                value="{{ $method }}"
                                                @class([
                                                    'flex-1 rounded-lg p-2.5 text-center border-2 transition text-xs font-bold',
                                                    'border-teal-600 text-teal-700 bg-teal-50' => $item['shipping_method'] === $method,
                                                    'border-gray-100 text-gray-500' => $item['shipping_method'] !== $method,
                                                ])
                                            >
                                                <x-shop.icon :name="$icon" :size="16" :class="\Illuminate\Support\Arr::toCssClasses(['mx-auto mb-1', 'text-teal-600' => $item['shipping_method'] === $method, 'text-gray-300' => $item['shipping_method'] !== $method])" />
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </form>
                                    @endif

                                    {{-- Top part --}}
                                    <div class="flex items-start gap-3 border-b border-gray-100 pb-4">
                                        <button
                                            type="button"
                                            class="w-5 h-5 mt-4 rounded-full flex items-center justify-center text-white flex-shrink-0 cursor-pointer transition bg-teal-600"
                                            :class="{ 'bg-teal-600': selected.includes(@js($rowId)), 'bg-gray-200': !selected.includes(@js($rowId)) }"
                                            @click="toggleRow(@js($rowId))"
                                            aria-label="Select item"
                                        >
                                            <x-shop.icon name="Check" :size="14" stroke-width="3" />
                                        </button>
                                        <a href="{{ route('product.show', $item['product']['slug']) }}" class="flex-shrink-0">
                                            <img
                                                src="{{ $item['product']['primary_image'] ?: asset('images/placeholder.svg') }}"
                                                alt="{{ $item['product']['title'] }}"
                                                class="w-16 h-16 rounded-lg object-cover bg-gray-100"
                                            />
                                        </a>
                                        <div class="flex-1 mt-1 min-w-0">
                                            <a href="{{ route('product.show', $item['product']['slug']) }}">
                                                <div class="text-xs font-bold text-gray-700 leading-snug line-clamp-3 hover:text-teal-700 transition">{{ $item['product']['title'] }}</div>
                                            </a>
                                            @if ($item['variant'])
                                                <div class="text-xs text-gray-500 mt-1">
                                                    Variant: <span class="font-bold text-gray-700">{{ $item['variant']['name'] }}</span>
                                                </div>
                                            @endif
                                            @if (! empty($item['options']))
                                                <div class="text-xs text-gray-500 mt-1">{{ \App\Support\ProductOptions::describe($item['options']) }}</div>
                                            @endif
                                        </div>
                                        <form method="POST" action="{{ route('cart.remove', $rowId) }}" data-preserve-scroll @submit="removing = true">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-[#fb5454] hover:text-red-700 transition flex-shrink-0 mt-1" aria-label="Remove item">
                                                <x-shop.icon name="Trash2" :size="18" />
                                            </button>
                                        </form>
                                    </div>

                                    {{-- Quantity + Price --}}
                                    <div class="flex flex-col md:flex-row md:items-center justify-between pl-8 gap-4">
                                        <div class="flex items-center gap-2">
                                            <form
                                                method="POST"
                                                action="{{ route('cart.update', $rowId) }}"
                                                data-preserve-scroll
                                                x-data="{ qty: {{ $item['quantity'] }} }"
                                                class="flex items-center border border-gray-200 rounded-lg overflow-hidden"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button type="button" @click="qty = Math.max(1, qty - 1); $nextTick(() => $root.requestSubmit())" class="w-8 h-8 flex items-center justify-center bg-gray-50 hover:bg-gray-100 text-gray-600 font-bold transition" aria-label="Decrease quantity">
                                                    <x-shop.icon name="Minus" :size="12" />
                                                </button>
                                                <input
                                                    name="quantity"
                                                    x-model.number="qty"
                                                    value="{{ $item['quantity'] }}"
                                                    @change="$root.requestSubmit()"
                                                    class="w-12 text-center text-xs font-bold text-gray-800 outline-none bg-white h-8"
                                                    type="number" min="1" max="999"
                                                    aria-label="Quantity"
                                                />
                                                <button type="button" @click="qty = qty + 1; $nextTick(() => $root.requestSubmit())" class="w-8 h-8 flex items-center justify-center bg-gray-50 hover:bg-gray-100 text-gray-600 font-bold transition" aria-label="Increase quantity">
                                                    <x-shop.icon name="Plus" :size="12" />
                                                </button>
                                            </form>
                                            <span class="text-xs text-gray-500">× {{ \App\Support\Money::format($item['unit_price']) }}</span>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="font-bold text-sm text-gray-900">{{ \App\Support\Money::format($item['subtotal']) }}</span>
                                        </div>
                                    </div>

                                    {{-- Footer badges --}}
                                    <div class="flex items-center justify-between pl-8">
                                        <div class="px-2 py-0.5 bg-blue-50 text-blue-500 border border-blue-200 rounded text-2xs font-bold">{{ $item['quantity'] }} {{ \Illuminate\Support\Str::plural('Item', $item['quantity']) }}</div>
                                        <div class="px-2 py-0.5 bg-orange-50 text-orange-500 border border-orange-200 rounded text-2xs font-bold">{{ \App\Support\Money::format($item['subtotal']) }}</div>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    {{-- Cart Summary --}}
                    @if (! empty($cartItems))
                        <div class="w-full lg:w-[400px] flex-shrink-0">
                            <div class="bg-white rounded-xl shadow-sm p-6 flex flex-col gap-4 lg:sticky lg:top-24">
                                <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-4 text-center">Cart Summary</h2>

                                <div class="flex items-center justify-between text-sm">
                                    <span class="font-bold text-gray-800">Product price</span>
                                    <span class="font-bold text-gray-900">{{ \App\Support\Money::format($summary['product_total']) }}</span>
                                </div>

                                @if ($summary['offer_discount'] > 0)
                                    <div class="flex items-center justify-between text-sm">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-gray-800">{{ $store['offer_title'] }}</span>
                                            <span class="bg-green-50 text-green-600 text-2xs px-1.5 py-0.5 rounded font-bold border border-green-200">{{ rtrim(rtrim(number_format($summary['offer_percent'], 2), '0'), '.') }}%</span>
                                        </div>
                                        <span class="font-bold text-gray-900">- {{ \App\Support\Money::format($summary['offer_discount']) }}</span>
                                    </div>
                                @endif

                                <div class="flex items-center justify-between text-sm mt-2 border-t border-gray-100 pt-4">
                                    <span class="font-bold text-gray-900">Final price</span>
                                    <span class="font-bold text-gray-900">{{ \App\Support\Money::format($summary['final_price']) }}</span>
                                </div>

                                <div class="flex items-center justify-between text-sm mt-2">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-900">Pay now</span>
                                        <span class="bg-pink-50 text-pink-500 text-2xs px-1.5 py-0.5 rounded font-bold border border-pink-200">{{ rtrim(rtrim(number_format($summary['advance_percent'], 2), '0'), '.') }}%</span>
                                    </div>
                                    <span class="font-bold text-gray-900 text-lg">{{ \App\Support\Money::format($summary['pay_now']) }}</span>
                                </div>

                                <div class="bg-teal-50 border border-teal-200 border-dashed rounded-lg p-3 flex flex-col items-center justify-center text-center mt-3 relative">
                                    <div class="text-sm font-bold text-gray-900">Pay on delivery</div>
                                    <div class="text-xs font-medium text-gray-800 flex items-center gap-1 mt-1">
                                        {{ \App\Support\Money::format($summary['pay_on_delivery']) }} + Shipping &amp; Courier Charges
                                        <x-shop.icon name="Info" :size="14" class="text-gray-500 cursor-help" />
                                    </div>
                                </div>

                                <p class="text-xs text-gray-400 mt-2">Coupons and delivery charges are applied at checkout.</p>
                                <a :href="selected.length ? `{{ route('checkout') }}?items=${selected.join(',')}` : null" :class="{ 'opacity-50 pointer-events-none': !selected.length }" href="{{ route('checkout') }}" class="w-full bg-teal-700 hover:bg-teal-800 text-white font-bold py-3 rounded-lg shadow-sm transition mt-3 text-center block">
                                    Go to Checkout
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <x-shop.chat-button />
    </div>
@endsection
