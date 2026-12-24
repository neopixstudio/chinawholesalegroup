@php
    $initialUnitPrice = (float) ($firstVariant ? $variantPrices[$firstVariant->id] : $pricing['price']);
    $initialSubtotal = round($initialUnitPrice);
    $contactErrors = $errors->hasAny(['customer_name', 'customer_email', 'customer_phone']);
    $shippingOptions = \App\Support\Delivery::options($product);
    $isLocal = isset($shippingOptions[\App\Support\Delivery::LOCAL]);
    $advance = \App\Support\StoreSettings::advancePercent();
    $offerPercent = $flashSale ? 0 : \App\Support\StoreSettings::offerPercent();
@endphp

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4" x-data="{ contactOpen: @js($contactErrors) }">
    @if ($isLocal)
        {{-- In stock in our own country: delivered locally, no air/sea choice --}}
        <div class="flex items-center gap-3 rounded-lg border-2 border-teal-500 bg-teal-50 px-3 py-3 mb-4">
            <span class="text-teal-600"><x-shop.icon name="Truck" :size="20" /></span>
            <div class="min-w-0">
                <p class="text-xs font-bold text-teal-800">In stock locally</p>
                <p class="text-2xs text-gray-600">{{ $shippingOptions['local']['time'] ? 'Delivery in '.$shippingOptions['local']['time'] : 'Delivered from our local warehouse' }}</p>
            </div>
        </div>
    @else
    {{-- Shipping Toggle --}}
    <div class="grid grid-cols-2 gap-2 mb-4" role="radiogroup" aria-label="Shipping method">
        @foreach ($shippingOptions as $method => $option)
            <button
                type="button"
                role="radio"
                @click="shippingMethod = @js($method)"
                :aria-checked="shippingMethod === @js($method)"
                @class(['flex flex-col items-center justify-center py-3 rounded-lg border-2 transition', 'border-teal-500 bg-teal-50' => $method === 'air', 'border-gray-100 hover:border-gray-200' => $method !== 'air'])
                :class="{ 'border-teal-500 bg-teal-50': shippingMethod === @js($method), 'border-gray-100 hover:border-gray-200': shippingMethod !== @js($method) }"
            >
                <span @class(['mb-1', 'text-teal-600' => $method === 'air', 'text-gray-400' => $method !== 'air']) :class="{ 'text-teal-600': shippingMethod === @js($method), 'text-gray-400': shippingMethod !== @js($method) }">
                    <x-shop.icon :name="$option['icon']" :size="20" />
                </span>
                <span @class(['text-xs font-bold', 'text-teal-800' => $method === 'air', 'text-gray-600' => $method !== 'air']) :class="{ 'text-teal-800': shippingMethod === @js($method), 'text-gray-600': shippingMethod !== @js($method) }">{{ $option['label'] }}</span>
                <span class="text-2xs text-gray-500 mt-1">{{ $option['rate'] }}</span>
                <span class="text-2xs text-gray-500">{{ $option['time'] }}</span>
                @if ($offerPercent > 0)
                    <span class="text-2xs text-red-500 mt-1 font-medium">Product Price {{ rtrim(rtrim(number_format($offerPercent, 2), '0'), '.') }}% OFF</span>
                @endif
            </button>
        @endforeach
    </div>
    @endif

    {{-- Cost Breakdown --}}
    <div class="space-y-3 mb-4 border-b border-gray-100 pb-4">
        <div class="flex justify-between items-center text-xs">
            <span class="font-bold text-gray-700">Stock</span>
            <span class="font-bold text-gray-800" x-text="stock">{{ $firstVariant?->stock ?? $product->stock }}</span>
        </div>
        <div class="flex justify-between items-center text-xs">
            <span class="font-bold text-gray-700">Unit price</span>
            <span class="font-bold text-gray-800" x-text="$money(unitPrice)">{{ \App\Support\Money::format($initialUnitPrice) }}</span>
        </div>
        <div class="flex justify-between items-center text-xs">
            <span class="font-bold text-gray-700">Pay now <span class="bg-gray-100 px-1 py-0.5 rounded text-2xs">{{ rtrim(rtrim(number_format($advance, 2), '0'), '.') }}%</span></span>
            <span class="font-bold text-gray-800" x-text="$money(payNow)">{{ \App\Support\Money::format(round($initialSubtotal * $advance / 100)) }}</span>
        </div>
        <div class="flex justify-between items-start text-xs">
            <span class="font-bold text-gray-700 mt-1">Pay on delivery <span class="bg-gray-100 px-1 py-0.5 rounded text-2xs">{{ rtrim(rtrim(number_format(100 - $advance, 2), '0'), '.') }}%</span></span>
            <div class="text-right">
                <span class="font-bold text-gray-800 block"><span x-text="$money(payOnDelivery)">{{ \App\Support\Money::format($initialSubtotal - round($initialSubtotal * $advance / 100)) }}</span> +</span>
                <span class="text-2xs text-teal-600">{{ $isLocal ? 'Local delivery' : 'Shipping + China Courier' }}</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('cart.add') }}" data-preserve-scroll>
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="variant_id" :value="selectedVariant?.id ?? ''" value="{{ $firstVariant?->id }}">
        <input type="hidden" name="shipping_method" :value="shippingMethod" value="{{ array_key_first($shippingOptions) }}">
        <template x-for="input in optionInputs" :key="input.name + input.value"><input type="hidden" :name="input.name" :value="input.value"></template>

        {{-- Quantity Stepper --}}
        <div class="mb-4">
            <label for="product-quantity" class="block text-xs font-bold text-gray-700 mb-2">Quantity</label>
            <div class="flex items-center border border-gray-200 rounded-lg overflow-hidden">
                <button type="button" @click="changeQty(-1)" class="w-10 h-10 flex items-center justify-center bg-gray-50 hover:bg-gray-100 text-gray-600 font-bold transition flex-shrink-0" aria-label="Decrease quantity">
                    <x-shop.icon name="Minus" :size="14" />
                </button>
                <input
                    id="product-quantity"
                    name="quantity"
                    x-model.number="quantity"
                    value="1"
                    type="number" min="1" max="999"
                    class="flex-1 text-center text-sm font-bold text-gray-800 outline-none bg-white h-10"
                />
                <button type="button" @click="changeQty(1)" class="w-10 h-10 flex items-center justify-center bg-gray-50 hover:bg-gray-100 text-gray-600 font-bold transition flex-shrink-0" aria-label="Increase quantity">
                    <x-shop.icon name="Plus" :size="14" />
                </button>
            </div>
            <p class="text-xs text-gray-500 text-right mt-1">Subtotal: <span class="font-bold text-gray-800" x-text="$money(subtotal)">{{ \App\Support\Money::format($initialSubtotal) }}</span></p>
        </div>

        {{-- Bulk prices for wholesale customers --}}
        @if ($wholesaleTiers->isNotEmpty())
            <div class="mb-4 rounded-lg border border-teal-100 bg-teal-50/50 p-3">
                <p class="text-xs font-bold text-teal-800 mb-2">Wholesale prices</p>
                @if (auth()->user()?->customer_group_id)
                    <table class="w-full text-xs">
                        @foreach ($wholesaleTiers as $tier)
                            <tr><td class="py-0.5 text-gray-600">{{ $tier->min_quantity }}+ units</td><td class="py-0.5 text-right font-bold text-gray-800">{{ \App\Support\Money::format(round($tier->price)) }} each</td></tr>
                        @endforeach
                    </table>
                @elseif (\App\Models\Setting::get('wholesale_hide_prices_for_guests', '0') !== '1')
                    <p class="text-xs text-gray-600">From {{ \App\Support\Money::format(round($wholesaleTiers->min('price'))) }} each for {{ $wholesaleTiers->min('min_quantity') }}+ units.</p>
                    <a href="{{ route('wholesale.apply') }}" class="text-xs font-bold text-teal-700 hover:underline">Apply for a wholesale account →</a>
                @else
                    <a href="{{ route('wholesale.apply') }}" class="text-xs font-bold text-teal-700 hover:underline">Bulk prices available — apply for a wholesale account →</a>
                @endif
            </div>
        @endif

        {{-- Extra Info --}}
        <div class="mb-4">
            @if ($product->weight)
                <div class="bg-orange-50 border border-orange-100 rounded p-2 flex gap-2 items-center mb-2">
                    <div class="w-1.5 h-1.5 rounded-full bg-orange-400 flex-shrink-0"></div>
                    <span class="text-2xs text-orange-800 font-medium">Approximate weight: {{ rtrim(rtrim(number_format((float) $product->weight, 3), '0'), '.') }}kg</span>
                </div>
            @endif
            @if ($store['weight_note'])
                <p class="text-2xs text-red-600 font-medium leading-relaxed bg-red-50 p-2 rounded">*** {{ $store['weight_note'] }}</p>
            @endif
        </div>

        {{-- Actions --}}
        <div class="flex flex-col gap-2">
            <div class="flex gap-2">
                <button type="submit" class="flex-1 min-w-0 flex items-center justify-center gap-2 rounded-lg h-11 border-2 border-teal-700 text-teal-800 text-sm font-bold transition hover:bg-teal-50">
                    <x-shop.icon name="ShoppingCart" :size="16" />
                    Add to Cart
                </button>
                <button
                    type="submit"
                    form="wishlist-toggle"
                    @class([
                        'flex items-center justify-center rounded-lg border-2 transition',
                        'border-pink-400 bg-pink-50 text-pink-500 hover:bg-pink-100' => $isWishlisted,
                        'border-gray-200 text-gray-400 hover:text-pink-500 hover:border-pink-400 hover:bg-pink-50' => ! $isWishlisted,
                    ])
                    style="flex: 0 0 2.75rem; width: 2.75rem; height: 2.75rem;"
                    title="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}"
                    aria-label="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}"
                >
                    <x-shop.icon name="Heart" :size="18" :fill="$isWishlisted ? 'currentColor' : 'none'" />
                </button>
            </div>
            <button type="submit" name="buy_now" value="1" class="w-full flex items-center justify-center gap-2 rounded-lg h-11 bg-teal-700 text-white text-sm font-bold hover:bg-teal-800 transition shadow-sm">
                <x-shop.icon name="CreditCard" :size="16" /> Buy Now
            </button>
            @if ($product->is_retail && filled($product->retail_url))
                <a href="{{ $product->retail_url }}" rel="noopener" class="w-full flex items-center justify-center gap-2 rounded-lg h-11 border-2 border-gray-200 text-gray-700 text-sm font-bold hover:border-teal-600 hover:text-teal-700 hover:bg-teal-50 transition">
                    <x-shop.icon name="Store" :size="16" /> Buy Retail
                </a>
            @endif
        </div>
    </form>

    <form id="wishlist-toggle" method="POST" action="{{ route('wishlist.toggle') }}" data-preserve-scroll class="hidden">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
    </form>

    {{-- Contact Seller --}}
    <div class="mt-3 pt-3 border-t border-gray-100">
        <button type="button" @click="contactOpen = true" class="w-full flex items-center justify-center gap-1.5 py-2 border border-teal-600 hover:bg-teal-50 text-teal-700 font-bold rounded text-xs transition cursor-pointer">
            <x-shop.icon name="MessageCircle" :size="14" /> Contact Seller
        </button>
    </div>

    {{-- Contact Modal --}}
    <template x-teleport="body">
        <div x-show="contactOpen" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm" @keydown.escape.window="contactOpen = false">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-md overflow-hidden border border-gray-100" role="dialog" aria-modal="true" aria-labelledby="contact-seller-title" @click.outside="contactOpen = false">
                <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                    <h2 id="contact-seller-title" class="text-xs font-bold text-gray-800 uppercase tracking-wider">Contact Store Representative</h2>
                    <button type="button" @click="contactOpen = false" class="text-gray-400 hover:text-gray-600 font-medium" aria-label="Close">✕</button>
                </div>
                <form method="POST" action="{{ route('product.contact-seller', $product) }}" data-preserve-scroll class="p-5 space-y-4">
                    @csrf
                    <p class="text-xs text-gray-500 font-medium leading-relaxed">
                        Fill out your details to contact the sellers assigned to this product. The first seller available will respond directly.
                    </p>
                    <div>
                        <label for="customer_name" class="block text-2xs font-bold text-gray-500 uppercase mb-1">Your Name</label>
                        <input id="customer_name" name="customer_name" value="{{ old('customer_name', auth()->user()?->name) }}" type="text" required class="w-full h-9 px-3 border border-gray-200 rounded text-xs focus:border-teal-500 outline-none bg-white text-gray-800" placeholder="Your Name" />
                        @error('customer_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="customer_email" class="block text-2xs font-bold text-gray-500 uppercase mb-1">Your Email</label>
                        <input id="customer_email" name="customer_email" value="{{ old('customer_email', auth()->user()?->email) }}" type="email" required class="w-full h-9 px-3 border border-gray-200 rounded text-xs focus:border-teal-500 outline-none bg-white text-gray-800" placeholder="you@example.com" />
                        @error('customer_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-2xs font-bold text-gray-500 uppercase mb-1">Phone Number (Optional)</label>
                        <input id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" type="tel" class="w-full h-9 px-3 border border-gray-200 rounded text-xs focus:border-teal-500 outline-none bg-white text-gray-800" placeholder="E.g., +8801..." />
                        @error('customer_phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="w-full py-2 bg-teal-700 hover:bg-teal-800 text-white font-bold rounded text-xs transition shadow-sm cursor-pointer">
                        Submit Inquiry
                    </button>
                </form>
            </div>
        </div>
    </template>
</div>
