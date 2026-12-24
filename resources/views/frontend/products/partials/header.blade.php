<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4 bg-white p-3 rounded-xl border border-gray-100 shadow-sm">
    <div class="flex items-start md:items-center gap-3">
        <a href="{{ route('products') }}" class="p-1.5 rounded bg-gray-100 hover:bg-gray-200 transition text-gray-600 mt-1 md:mt-0 flex-shrink-0" aria-label="Back to products">
            <x-shop.icon name="ArrowLeft" :size="18" />
        </a>

        <div>
            <h1 class="text-base md:text-lg font-bold text-gray-800 leading-tight mb-1">{{ $product->title }}</h1>
            <div class="flex items-center gap-2">
                <span class="flex items-center gap-1 bg-teal-600 text-white text-2xs font-bold px-1.5 py-0.5 rounded">
                    <span class="w-2 h-2 rounded-full bg-white opacity-50"></span>
                    {{ $product->sold ?? '0' }} Sold
                </span>
                <a href="#reviews" @click="$dispatch('open-tab', 'Reviews')" class="flex items-center gap-1 bg-orange-400 text-white text-2xs font-bold px-1.5 py-0.5 rounded">
                    <x-shop.icon name="Star" :size="10" fill="currentColor" />
                    {{ number_format((float) $product->rating, 1) }} ({{ $customerReviews->count() }})
                </a>
                @if ($product->brand)
                    <a href="{{ route('products', ['brand' => $product->brand->slug]) }}" class="text-2xs font-bold text-gray-500 hover:text-teal-700">{{ $product->brand->name }}</a>
                @endif
                @foreach ($product->labels->where('is_active', true) as $label)
                    <span class="text-2xs font-bold px-1.5 py-0.5 rounded" style="background: {{ $label->color }}; color: {{ $label->text_color }}">{{ $label->name }}</span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="flex items-center gap-2 self-start md:self-auto">
        <button
            type="button"
            x-data="shareLink(@js($product->title), @js(route('product.show', $product)))"
            @click="share()"
            class="relative w-8 h-8 rounded bg-gray-100 flex items-center justify-center text-gray-500 hover:bg-gray-200 transition"
            aria-label="Share"
        >
            <x-shop.icon name="Share2" :size="16" />
            <span x-show="copied" x-cloak class="absolute -bottom-7 right-0 whitespace-nowrap rounded bg-gray-900 px-2 py-0.5 text-2xs text-white">Link copied</span>
        </button>
        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('product.show', $product)) }}" target="_blank" rel="noopener" class="w-8 h-8 rounded bg-blue-600 flex items-center justify-center text-white hover:bg-blue-700 transition font-bold text-sm" aria-label="Share on Facebook">
            f
        </a>
        <a href="https://wa.me/?text={{ urlencode($product->title.' '.route('product.show', $product)) }}" target="_blank" rel="noopener" class="w-8 h-8 rounded bg-green-500 flex items-center justify-center text-white hover:bg-green-600 transition font-bold text-sm" aria-label="Share on WhatsApp">
            w
        </a>
        @if ($product->primary_image_url)
            <a href="{{ $product->primary_image_url }}" download="{{ $product->slug }}" class="flex items-center gap-2 bg-teal-700 text-white px-3 py-1.5 rounded hover:bg-teal-800 transition text-xs font-medium">
                <x-shop.icon name="Download" :size="14" />
                <span>Image Download</span>
            </a>
        @endif
    </div>
</div>
