@php
    // Open the dropdown of the category being viewed (category page or product page).
    $routeCategory = request()->route('category');
    $routeProduct = request()->route('product');
    $currentCategoryId = ($routeCategory instanceof \App\Models\Category ? $routeCategory->id : ($currentCategory->id ?? (is_numeric($routeCategory) ? (int) $routeCategory : null)))
        ?? ($routeProduct instanceof \App\Models\Product ? $routeProduct->category_id : null);

    if (! $currentCategoryId && is_string($routeCategory) && isset($globalCategories)) {
        $currentCategoryId = $globalCategories->firstWhere('slug', $routeCategory)?->id;
    }
@endphp

<div>
    {{-- Mobile Overlay --}}
    <div
        x-show="sidebarOpen"
        x-cloak
        @click="sidebarOpen = false"
        class="fixed inset-0 bg-black/50 z-[55] md:hidden backdrop-blur-sm"
    ></div>

    <aside
        x-data="{ activeCategory: @js($currentCategoryId) }"
        class="w-64 bg-white shadow-lg md:shadow-sm h-[100dvh] md:h-[calc(100vh-68px)] fixed md:sticky top-0 md:top-[68px] overflow-y-auto pb-10 z-[60] md:z-0 transition-transform duration-300 -translate-x-full md:translate-x-0"
        :class="{ 'max-md:translate-x-0': sidebarOpen }"
        aria-label="Product categories"
    >
        <div class="p-4 md:hidden border-b border-gray-100 flex items-center justify-between">
            <span class="font-bold text-gray-800">Categories</span>
            <button type="button" @click="sidebarOpen = false" class="text-gray-500 hover:text-red-500 p-1" aria-label="Close categories menu">
                <x-shop.icon name="X" :size="24" />
            </button>
        </div>

        <nav>
            <ul class="flex-1">
                @forelse ($globalCategories as $cat)
                    @php($isOpen = $currentCategoryId === $cat->id)
                    <li>
                        @if ($cat->subCategories->isNotEmpty())
                            {{-- Parent category: links to category page and allows toggling subcategories --}}
                            <div
                                @class([
                                    'w-full flex items-center justify-between text-sm transition',
                                    'text-teal-600 bg-teal-50/30' => $isOpen,
                                    'text-gray-800 hover:bg-gray-50' => ! $isOpen,
                                ])
                                :class="{
                                    'text-teal-600 bg-teal-50/30': activeCategory === {{ $cat->id }},
                                    'text-gray-800 hover:bg-gray-50': activeCategory !== {{ $cat->id }},
                                }"
                            >
                                <a
                                    href="{{ route('category', $cat) }}"
                                    @click="activeCategory = {{ $cat->id }}"
                                    class="flex items-center gap-3 font-semibold flex-1 min-w-0 py-3 pl-4 pr-2"
                                >
                                    <x-shop.icon :name="$cat->icon ?: 'Layers'" :size="20" class="text-teal-700 shrink-0" />
                                    <span class="truncate">{{ $cat->name }}</span>
                                </a>

                                <button
                                    type="button"
                                    @click.stop="activeCategory = activeCategory === {{ $cat->id }} ? null : {{ $cat->id }}"
                                    :aria-expanded="activeCategory === {{ $cat->id }}"
                                    aria-controls="sidebar-sub-{{ $cat->id }}"
                                    class="p-3 text-gray-400 hover:text-teal-600 transition flex items-center justify-center"
                                    aria-label="Toggle {{ $cat->name }} subcategories"
                                >
                                    <span
                                        @class(['transition-transform duration-200', 'rotate-90 text-teal-600' => $isOpen, 'text-gray-400' => ! $isOpen])
                                        :class="{ 'rotate-90 text-teal-600': activeCategory === {{ $cat->id }}, 'text-gray-400': activeCategory !== {{ $cat->id }} }"
                                    >
                                        <x-shop.icon name="ChevronRight" :size="16" />
                                    </span>
                                </button>
                            </div>
                        @else
                            {{-- No subcategories: the category itself is the only way in --}}
                            <a
                                href="{{ route('category', $cat) }}"
                                @class([
                                    'flex items-center gap-3 px-4 py-3 text-sm font-semibold transition',
                                    'text-teal-600 bg-teal-50/30' => $isOpen,
                                    'text-gray-800 hover:bg-gray-50' => ! $isOpen,
                                ])
                            >
                                <x-shop.icon :name="$cat->icon ?: 'Layers'" :size="20" class="text-teal-700" />
                                <span>{{ $cat->name }}</span>
                            </a>
                        @endif

                        {{-- Subcategories (kept in the markup so crawlers can follow them) --}}
                        @if ($cat->subCategories->isNotEmpty())
                            <ul id="sidebar-sub-{{ $cat->id }}" x-show="activeCategory === {{ $cat->id }}" @unless ($isOpen) x-cloak @endunless class="bg-white pb-2">
                                @foreach ($cat->subCategories as $sub)
                                    @php($isSubActive = $isOpen && (request('sub') === $sub->slug || request('sub') == $sub->id))
                                    <li>
                                        <a
                                            href="{{ route('category', ['category' => $cat, 'sub' => $sub->slug]) }}"
                                            @class([
                                                'block px-4 py-2.5 pl-[46px] text-sm font-medium transition',
                                                'text-teal-600 font-semibold' => $isSubActive,
                                                'text-gray-800 hover:text-teal-600' => ! $isSubActive,
                                            ])
                                        >
                                            {{ $sub->name }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-gray-400 text-sm">
                        No categories available.
                    </li>
                @endforelse
            </ul>
        </nav>
    </aside>
</div>
