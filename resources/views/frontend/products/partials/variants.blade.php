@if ($product->variants->isNotEmpty())
    <div class="flex flex-col gap-4">
        {{-- Variant Selection --}}
        <div>
            <p class="text-sm text-gray-800 mb-2 font-medium">
                Variant : <span class="text-teal-600 font-bold" x-text="selectedVariant?.name">{{ $firstVariant->name }}</span>
            </p>
            <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Variants">
                @foreach ($product->variants as $index => $variant)
                    <button
                        type="button"
                        role="radio"
                        @click="activeVariantIndex = {{ $index }}"
                        :aria-checked="activeVariantIndex === {{ $index }}"
                        @class(['relative p-2 text-sm rounded cursor-pointer border-2 transition flex items-center justify-center bg-white', 'border-red-500 font-bold text-red-500' => $loop->first, 'border-gray-200 hover:border-gray-400 text-gray-600' => ! $loop->first])
                        :class="{ 'border-red-500 font-bold text-red-500': activeVariantIndex === {{ $index }}, 'border-gray-200 hover:border-gray-400 text-gray-600': activeVariantIndex !== {{ $index }} }"
                    >
                        <span>{{ $variant->name }}</span>
                        <span x-show="activeVariantIndex === {{ $index }}" @unless ($loop->first) x-cloak @endunless class="absolute bottom-0 right-0 w-4 h-4 bg-red-500 flex items-center justify-center rounded-tl">
                            <x-shop.icon name="Check" :size="10" class="text-white" />
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Price & Quantity Table --}}
        <div class="border border-gray-200 rounded-lg overflow-hidden mt-2">
            <div class="grid grid-cols-12 bg-gray-50 text-xs font-bold text-gray-700 uppercase border-b border-gray-200 py-2 px-3">
                <div class="col-span-5">Variant</div>
                <div class="col-span-3 text-center">Price</div>
                <div class="col-span-4 text-center">Qty / Add</div>
            </div>
            <form method="POST" action="{{ route('cart.add') }}" data-preserve-scroll class="grid grid-cols-12 items-center py-3 px-3">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="variant_id" :value="selectedVariant.id" value="{{ $firstVariant->id }}">
                <input type="hidden" name="shipping_method" :value="shippingMethod" value="{{ \App\Support\Delivery::method($product, 'air') }}">
                <template x-for="input in optionInputs" :key="input.name + input.value"><input type="hidden" :name="input.name" :value="input.value"></template>

                <div class="col-span-5">
                    <p class="text-xs text-gray-800 pr-2" x-text="selectedVariant.name">{{ $firstVariant->name }}</p>
                    <span class="text-2xs text-gray-500"><span x-text="selectedVariant.stock">{{ $firstVariant->stock }}</span> left</span>
                </div>
                <div class="col-span-3 text-center flex flex-col items-center">
                    <span class="text-sm font-bold text-gray-800 leading-tight" x-text="$money(selectedVariant.price)">{{ \App\Support\Money::format($firstVariant->price) }}</span>
                    <span class="text-2xs text-gray-400 line-through leading-tight" x-show="selectedVariant.original_price" x-text="$money(selectedVariant.original_price)" @unless ($firstVariant->original_price) x-cloak @endunless>{{ \App\Support\Money::format($firstVariant->original_price) }}</span>
                </div>
                <div class="col-span-4 flex flex-col items-center gap-1">
                    <div class="flex items-center border border-gray-200 rounded overflow-hidden w-full">
                        <button type="button" @click="setVariantQty(selectedVariant.id, variantQty(selectedVariant.id) - 1)" class="w-7 h-7 flex items-center justify-center bg-gray-50 hover:bg-gray-100 text-gray-600 font-bold text-sm transition flex-shrink-0" aria-label="Decrease quantity">−</button>
                        <input
                            name="quantity"
                            :value="variantQty(selectedVariant.id)"
                            @change="setVariantQty(selectedVariant.id, $event.target.value)"
                            value="1"
                            aria-label="Quantity"
                            class="w-full text-center text-xs font-bold text-gray-800 outline-none bg-white py-1"
                            type="number" min="1" max="999"
                        />
                        <button type="button" @click="setVariantQty(selectedVariant.id, variantQty(selectedVariant.id) + 1)" class="w-7 h-7 flex items-center justify-center bg-gray-50 hover:bg-gray-100 text-gray-600 font-bold text-sm transition flex-shrink-0" aria-label="Increase quantity">+</button>
                    </div>
                    <button type="submit" class="bg-teal-700 text-white w-full py-1.5 rounded text-xs font-medium hover:bg-teal-800 transition">
                        Add
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
