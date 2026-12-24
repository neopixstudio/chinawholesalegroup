@if ($videos->isNotEmpty())
    <div class="mb-8" x-data="{ activeVideo: null }" @keydown.escape.window="activeVideo = null">
        {{-- Scroll strip --}}
        <div class="flex overflow-x-auto snap-x snap-mandatory gap-4 pb-4 scrollbar-hide">
            @foreach ($videos as $video)
                <div class="flex-shrink-0 w-full sm:w-[calc(50%-8px)] md:w-[calc(33.333%-11px)] xl:w-[calc(25%-12px)] snap-start">
                    <button
                        type="button"
                        @click="activeVideo = @js(['embed_url' => $video->embed_url.'&autoplay=1', 'title' => $video->title])"
                        class="relative block w-full text-left rounded-xl overflow-hidden group cursor-pointer shadow-sm border border-gray-100"
                        aria-label="Play video: {{ $video->title }}"
                    >
                        <img src="{{ $video->thumbnail_url }}" alt="{{ $video->title }}" loading="lazy" class="w-full h-40 object-cover group-hover:scale-105 transition duration-300" />

                        <div class="absolute inset-0 bg-black/30 group-hover:bg-black/15 transition duration-300 flex items-center justify-center">
                            <div class="w-[3.25rem] h-[3.25rem] bg-teal-500 group-hover:bg-teal-400 rounded-full flex items-center justify-center text-white shadow-lg transition duration-300 scale-100 group-hover:scale-110">
                                <x-shop.icon name="Play" :size="26" class="ml-1" />
                            </div>
                        </div>

                        <div class="absolute bottom-0 inset-x-0 bg-gradient-to-t from-black/80 to-transparent p-4 pt-12">
                            <h3 class="text-white font-medium text-sm truncate">{{ $video->title }}</h3>
                        </div>
                    </button>
                </div>
            @endforeach
        </div>

        {{-- YouTube Lightbox --}}
        <template x-teleport="body">
            <div
                x-show="activeVideo"
                x-cloak
                class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
                @click.self="activeVideo = null"
            >
                <template x-if="activeVideo">
                    <div class="relative w-full max-w-4xl">
                        <button type="button" @click="activeVideo = null" class="absolute -top-12 right-0 text-white/80 hover:text-white transition flex items-center gap-2 text-sm font-medium">
                            <x-shop.icon name="X" :size="20" /> Close
                        </button>

                        <p class="text-white/90 text-base font-semibold mb-3 truncate" x-text="activeVideo.title"></p>

                        <div class="relative w-full rounded-xl overflow-hidden shadow-2xl" style="padding-bottom: 56.25%;">
                            <iframe
                                :src="activeVideo.embed_url"
                                :title="activeVideo.title"
                                class="absolute inset-0 w-full h-full"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                                frameborder="0"
                            ></iframe>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>
@endif
