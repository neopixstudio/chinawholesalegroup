@php
    $priceRanges = $filterOptions['priceBands'];
    $brands = $filterOptions['brands'];
    $activeMin = $filters['min_price'] ?? '';
    $activeMax = $filters['max_price'] ?? '';
    $activeIndex = collect($priceRanges)->search(fn ($r) => (string) $r['min'] === (string) $activeMin && (string) $r['max'] === (string) $activeMax);
    $activeIndex = $activeIndex === false ? null : $activeIndex;
    // Hidden fields keep the search and other filters when the panel submits.
    $keep = collect($filters)->except(['min_price', 'max_price', 'brand', 'sort'])->filter(fn ($v) => $v !== null && $v !== '');
@endphp

<template x-teleport="body">
    <div
        x-data="{
            minPrice: @js($activeMin),
            maxPrice: @js($activeMax),
            activeRange: @js($activeIndex),
            selectRange(range) {
                if (this.activeRange === range.index) {
                    this.activeRange = null;
                    this.minPrice = '';
                    this.maxPrice = '';
                } else {
                    this.activeRange = range.index;
                    this.minPrice = range.min;
                    this.maxPrice = range.max;
                }
            },
        }"
        @keydown.escape.window="filterOpen = false"
    >
        {{-- Backdrop --}}
        <div
            x-show="filterOpen"
            x-cloak
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-black/50 z-[100]"
            @click="filterOpen = false"
        ></div>

        {{-- Slide-over panel --}}
        <form
            method="GET"
            action="{{ url()->current() }}"
            x-show="filterOpen"
            x-cloak
            x-transition:enter="transform transition ease-in-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in-out duration-300"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="fixed inset-y-0 right-0 z-[110] w-full max-w-[400px] bg-white shadow-xl flex flex-col"
            role="dialog"
            aria-modal="true"
            aria-label="Filters"
        >
            <div class="flex items-center px-4 py-4 border-b border-gray-100">
                <button type="button" @click="filterOpen = false" class="p-1 text-gray-500 hover:text-gray-700 transition rounded-full hover:bg-gray-100 mr-3" aria-label="Close filters">
                    <x-shop.icon name="X" :size="24" />
                </button>
                <h2 class="text-xl font-bold text-gray-900">Filters</h2>
            </div>

            @foreach ($keep as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach

            <div class="flex-1 overflow-y-auto p-5 space-y-6">
                <div>
                    <label for="filter-sort" class="block text-sm font-bold text-gray-800 mb-2">Sort by</label>
                    <select id="filter-sort" name="sort" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:outline-none focus:border-teal-600">
                        @foreach (['' => 'Newest', 'popular' => 'Best selling', 'rating' => 'Top rated', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-4">
                    <div class="flex-1">
                        <label for="filter-min-price" class="block text-sm font-bold text-gray-800 mb-2">Min Price</label>
                        <input id="filter-min-price" type="number" min="0" name="min_price" x-model="minPrice" placeholder="Min price" class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-600 focus:border-teal-600 transition text-sm" />
                    </div>
                    <div class="flex-1">
                        <label for="filter-max-price" class="block text-sm font-bold text-gray-800 mb-2">Max Price</label>
                        <input id="filter-max-price" type="number" min="0" name="max_price" x-model="maxPrice" placeholder="Max price" class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-600 focus:border-teal-600 transition text-sm" />
                    </div>
                </div>

                @if ($priceRanges)
                <div>
                    <h3 class="text-sm font-bold text-teal-600 mb-3">Price Ranges</h3>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ($priceRanges as $index => $range)
                            <button
                                type="button"
                                @click="selectRange(@js($range + ['index' => $index]))"
                                class="flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition select-none text-left bg-gray-50/80 border-transparent hover:bg-gray-100"
                                :class="{ 'bg-teal-50 border-teal-200': activeRange === {{ $index }}, 'bg-gray-50/80 border-transparent hover:bg-gray-100': activeRange !== {{ $index }} }"
                            >
                                <span class="rounded-full flex items-center justify-center shrink-0 text-white" :class="activeRange === {{ $index }} ? '[&_svg]:fill-teal-600' : '[&_svg]:fill-gray-200'">
                                    <x-shop.icon name="CircleCheck" :size="18" class="fill-gray-200" />
                                </span>
                                <span class="text-sm font-medium text-gray-700">{{ $range['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
                @endif

                @if ($brands->isNotEmpty())
                    <div>
                        <h3 class="text-sm font-bold text-teal-600 mb-3">Brand</h3>
                        <div class="flex flex-wrap gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="brand" value="" class="peer sr-only" @checked(empty($filters['brand']))>
                                <span class="block px-3 py-1.5 rounded-full border text-sm border-gray-200 text-gray-600 peer-checked:bg-teal-50 peer-checked:border-teal-300 peer-checked:text-teal-700">All</span>
                            </label>
                            @foreach ($brands as $brand)
                                <label class="cursor-pointer">
                                    <input type="radio" name="brand" value="{{ $brand->slug }}" class="peer sr-only" @checked(($filters['brand'] ?? '') === $brand->slug)>
                                    <span class="block px-3 py-1.5 rounded-full border text-sm border-gray-200 text-gray-600 peer-checked:bg-teal-50 peer-checked:border-teal-300 peer-checked:text-teal-700">{{ $brand->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="p-4 border-t border-gray-100 bg-white mt-auto flex gap-3">
                <a href="{{ url()->current() . ($keep->isNotEmpty() ? '?' . http_build_query($keep->all()) : '') }}" class="px-4 py-3 border border-gray-200 text-gray-600 font-medium rounded-lg hover:bg-gray-50 text-center">Clear</a>
                <button type="submit" class="flex-1 py-3 bg-teal-700 hover:bg-teal-800 text-white font-medium rounded-lg transition shadow-sm">
                    Apply Filters
                </button>
            </div>
        </form>
    </div>
</template>
