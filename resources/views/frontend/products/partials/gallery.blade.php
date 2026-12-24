<div class="flex flex-col gap-3" x-data="{ active: 0, images: @js($gallery), alts: @js($galleryAlts) }" data-zoom-gallery='@json($gallery->values())' data-zoom-alts="{{ $galleryAlts->toJson() }}">
    {{-- Main Image --}}
    <div class="relative w-full aspect-square bg-gray-50 rounded-xl overflow-hidden shadow-sm border border-gray-100">
        <img data-zoom-image src="{{ $gallery->first() }}" :src="images[active]" alt="{{ $galleryAlts->first() }}" :alt="alts[active]" fetchpriority="high" class="w-full h-full object-cover" />
    </div>

    {{-- Thumbnails --}}
    <div class="flex gap-2 overflow-x-auto pb-1 scrollbar-hide @if ($gallery->count() < 2) hidden @endif">
        @foreach ($gallery as $index => $url)
            <button
                type="button"
                @click="active = {{ $index }}"
                @class(['relative w-16 h-16 flex-shrink-0 rounded-lg overflow-hidden cursor-pointer border-2 bg-gray-50 transition', 'border-teal-600' => $loop->first, 'border-gray-100 hover:border-teal-300' => ! $loop->first])
                :class="{ 'border-teal-600': active === {{ $index }}, 'border-gray-100 hover:border-teal-300': active !== {{ $index }} }"
            >
                <img src="{{ $url }}" alt="{{ $galleryAlts[$index] }}" loading="lazy" class="w-full h-full object-cover" />
            </button>
        @endforeach
    </div>
</div>
