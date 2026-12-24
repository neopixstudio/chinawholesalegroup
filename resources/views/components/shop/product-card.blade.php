{{-- Home page product card. Accepts a Product model or an array. --}}
@props(['product'])

@php
    $price = data_get($product, 'base_price');
    $originalPrice = data_get($product, 'original_price');
    $label = $product instanceof \App\Models\Product && $product->relationLoaded('labels') ? $product->labels->firstWhere('is_active', true) : null;
@endphp

<a href="{{ route('product.show', data_get($product, 'slug')) }}" class="bg-white rounded-xl overflow-hidden hover:shadow-lg transition group cursor-pointer border border-gray-100 flex flex-col h-full">
    <div class="relative aspect-[4/5] bg-gray-50 overflow-hidden">
        @if ($label)
            <span class="absolute top-2 left-2 z-10 text-2xs font-bold px-1.5 py-0.5 rounded shadow-sm" style="background: {{ $label->color }}; color: {{ $label->text_color }}">{{ $label->name }}</span>
        @elseif (data_get($product, 'badge'))
            <span class="absolute top-2 left-2 z-10 bg-red-500 text-white text-2xs font-bold px-1.5 py-0.5 rounded shadow-sm">
                {{ data_get($product, 'badge') }}
            </span>
        @endif
        <img src="{{ data_get($product, 'primary_image_url') ?: data_get($product, 'primary_image') ?: asset('images/placeholder.svg') }}" alt="{{ data_get($product, 'primary_image_alt') ?: data_get($product, 'title') }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" />
    </div>
    <div class="p-3 flex flex-col flex-1">
        <div class="flex items-end gap-2 mb-1">
            <span class="text-red-500 font-bold text-lg">{{ \App\Support\Money::format($price) }}</span>
            @if ($originalPrice && $originalPrice > $price)
                <span class="text-gray-400 text-xs line-through pb-1">{{ \App\Support\Money::format($originalPrice) }}</span>
            @endif
        </div>
        <h3 class="text-gray-700 text-sm line-clamp-2 leading-snug mb-2 flex-1 font-normal">
            {{ data_get($product, 'title') }}
        </h3>
        <div class="flex items-center text-xs gap-1 bg-green-50 text-green-700 w-fit px-2 py-0.5 rounded">
            <span>Min order:</span>
            @php($minOrder = $product instanceof \App\Models\Product ? $product->minOrderQuantity() : ((int) \App\Support\StoreSettings::get('min_order_quantity') ?: 1))
            <span class="font-medium">{{ $minOrder }} {{ \Illuminate\Support\Str::plural('unit', $minOrder) }}</span>
        </div>
    </div>
</a>
