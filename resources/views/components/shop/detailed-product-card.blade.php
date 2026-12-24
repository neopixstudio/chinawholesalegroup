{{-- Listing / related product card. Accepts a Product model or an array. --}}
@props(['product'])

<a href="{{ route('product.show', data_get($product, 'slug')) }}" {{ $attributes->merge(['class' => 'bg-white rounded-xl overflow-hidden hover:shadow-lg transition group cursor-pointer border border-gray-100 flex flex-col h-full']) }}>
    <div class="relative aspect-square bg-gray-50 overflow-hidden">
        @if (data_get($product, 'badge'))
            <span @class(['absolute top-2 left-2 z-10 text-white text-2xs font-bold px-1.5 py-0.5 rounded shadow-sm', data_get($product, 'badgeColor') ?: 'bg-red-500'])>
                {{ data_get($product, 'badge') }}
            </span>
        @endif
        <img src="{{ data_get($product, 'primary_image_url') ?: asset('images/placeholder.svg') }}" alt="{{ data_get($product, 'primary_image_alt') ?: data_get($product, 'title') }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" />
    </div>
    <div class="p-3 flex flex-col flex-1">
        <div class="flex items-end justify-between mb-1">
            <div class="flex items-end gap-1">
                <span class="text-red-500 font-bold text-lg leading-none">{{ \App\Support\Money::format(data_get($product, 'base_price')) }}</span>
                <span class="text-gray-400 text-xs line-through leading-none">{{ \App\Support\Money::format(data_get($product, 'original_price')) }}</span>
            </div>
            <div class="flex items-center gap-0.5 text-yellow-500">
                <x-shop.icon name="Star" :size="12" fill="currentColor" />
                <span class="text-2xs text-gray-600 font-medium">{{ data_get($product, 'rating') }}</span>
            </div>
        </div>
        <h3 class="text-gray-700 text-xs line-clamp-2 leading-snug mb-2 flex-1 font-normal">
            {{ data_get($product, 'title') }}
        </h3>
        <div class="flex flex-wrap items-center gap-1 mt-auto">
            @if ((int) data_get($product, 'stock') > 0)
                <span class="text-2xs px-1.5 py-0.5 rounded font-medium bg-green-50 text-green-700">{{ data_get($product, 'stock') }} IN STOCK</span>
            @else
                <span class="text-2xs px-1.5 py-0.5 rounded font-medium bg-orange-50 text-orange-700">PRE-ORDER</span>
            @endif
            <span class="text-2xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">{{ (int) data_get($product, 'sold') }} sold</span>
        </div>
    </div>
</a>
