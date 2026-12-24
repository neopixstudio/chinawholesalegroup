<div class="w-full bg-teal-50 relative overflow-hidden h-[300px] sm:h-[400px] flex items-center mb-6 rounded-2xl">
    {{-- Abstract Background Pattern --}}
    <div class="absolute inset-0 opacity-20 pointer-events-none z-0">
        <div class="absolute -top-24 -left-24 w-96 h-96 bg-teal-300 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 right-10 w-64 h-64 bg-teal-400 rounded-full blur-3xl"></div>
    </div>

    <div class="relative w-full h-full z-10" x-data="heroSlider({{ $sliders->count() }})">
        @if ($sliders->isEmpty())
            {{-- Default slide when nothing is configured in the admin --}}
            <div class="absolute inset-0 w-full h-full">
                <div class="container mx-auto px-6 lg:px-12 h-full flex flex-col md:flex-row items-center justify-between">
                    <div class="md:w-1/2 space-y-6 text-center md:text-left">
                        <h1 class="text-3xl md:text-5xl font-bold text-gray-800 leading-tight">
                            {{ $siteSettings['site_name'] ?? config('app.name') }}
                        </h1>
                        @if (! empty($siteSettings['site_tagline']))
                            <p class="text-gray-600 text-lg">{{ $siteSettings['site_tagline'] }}</p>
                        @endif
                        <a href="{{ route('products') }}" class="inline-block bg-teal-500 text-white px-8 py-3 rounded-full font-semibold hover:bg-teal-600 transition shadow-lg shadow-teal-500/30">
                            Shop Now
                        </a>
                    </div>
                    <div class="md:w-1/2 mt-8 md:mt-0 flex justify-center md:justify-end">
                        {{-- Add slides under Content → Hero Sliders to replace this. --}}
                        <div class="w-48 h-48 md:w-64 md:h-64 rounded-3xl bg-white/70 shadow-2xl rotate-2 flex items-center justify-center text-teal-600">
                            <x-shop.icon name="ShoppingBag" :size="96" />
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @foreach ($sliders as $index => $slider)
            <div
                x-show="current === {{ $index }}"
                @if ($index > 0) x-cloak @endif
                x-transition.opacity.duration.800ms
                class="absolute inset-0 w-full h-full flex items-center"
            >
                <div class="container mx-auto px-6 lg:px-12 h-full flex flex-col md:flex-row items-center justify-between py-10 md:py-0">
                    <div class="md:w-1/2 space-y-6 text-center md:text-left relative z-20">
                        {{-- Only the first slide is the page heading --}}
                        @if ($loop->first)
                            <h1 class="text-3xl md:text-5xl font-bold text-gray-800 leading-tight">{!! \App\Support\HtmlSanitizer::inline($slider->title) !!}</h1>
                        @else
                            <h2 class="text-3xl md:text-5xl font-bold text-gray-800 leading-tight">{!! \App\Support\HtmlSanitizer::inline($slider->title) !!}</h2>
                        @endif
                        @if ($slider->subtitle)
                            <p class="text-gray-600 text-lg">{{ $slider->subtitle }}</p>
                        @endif
                        <a href="{{ $slider->link_url ?: route('products') }}" class="inline-block bg-teal-500 text-white px-8 py-3 rounded-full font-semibold hover:bg-teal-600 transition shadow-lg shadow-teal-500/30">
                            {{ $slider->link_text ?: 'Shop Now' }}
                        </a>
                    </div>

                    <div class="md:w-1/2 mt-8 md:mt-0 flex justify-center md:justify-end relative z-20 h-full items-center">
                        <img
                            src="{{ $slider->image_url }}"
                            alt="{{ strip_tags($slider->title) }}"
                            @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                            class="w-[80%] md:w-[90%] max-w-md max-h-[80%] object-contain rounded-2xl shadow-2xl rotate-2 hover:rotate-0 transition duration-500"
                        />
                    </div>
                </div>
            </div>
        @endforeach

        {{-- Pagination Indicators --}}
        @if ($sliders->count() > 1)
            <div class="absolute bottom-4 left-0 right-0 flex justify-center gap-2 z-30">
                @foreach ($sliders as $index => $slider)
                    <button
                        type="button"
                        @click="go({{ $index }})"
                        @class(['h-3 rounded-full transition-all duration-300', 'bg-teal-600 w-8' => $loop->first, 'w-3 bg-teal-300 hover:bg-teal-400' => ! $loop->first])
                        :class="{ 'bg-teal-600 w-8': current === {{ $index }}, 'w-3 bg-teal-300 hover:bg-teal-400': current !== {{ $index }} }"
                        aria-label="Go to slide {{ $index + 1 }}"
                    ></button>
                @endforeach
            </div>
        @endif
    </div>
</div>
