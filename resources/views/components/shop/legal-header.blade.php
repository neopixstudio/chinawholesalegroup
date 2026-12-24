@props(['icon', 'eyebrow', 'title', 'subtitle', 'updated'])

<header class="bg-gradient-to-r from-gray-900 to-gray-800 rounded-2xl p-8 md:p-12 text-white shadow-lg mb-10 relative overflow-hidden">
    <div class="absolute top-0 right-0 -mt-8 -mr-8 w-64 h-64 bg-teal-500 rounded-full blur-[80px] opacity-20"></div>

    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-3 mb-4 text-teal-400">
                <x-shop.icon :name="$icon" :size="28" />
                <span class="font-bold tracking-wider text-sm uppercase">{{ $eyebrow }}</span>
            </div>
            <h1 class="text-3xl md:text-4xl font-black mb-2">{{ $title }}</h1>
            <p class="text-gray-400 font-medium">{{ $subtitle }}</p>
        </div>
        <div class="bg-gray-800/50 backdrop-blur-sm border border-gray-700 rounded-lg p-4 flex flex-col justify-center max-w-[200px]">
            <span class="text-xs text-gray-400 font-semibold uppercase mb-1">Last Updated</span>
            <time class="font-bold text-gray-200" datetime="{{ \Illuminate\Support\Carbon::parse($updated)->toDateString() }}">{{ $updated }}</time>
        </div>
    </div>
</header>
