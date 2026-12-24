<header class="bg-white/80 backdrop-blur-md border-b border-gray-200/50 py-3 px-4 md:px-6 flex flex-wrap items-center justify-between gap-y-3 sticky top-0 z-50 transition-all duration-300">

    {{-- Logo & Hamburger --}}
    <div class="flex items-center gap-2 md:mr-8 group order-1">
        <button type="button" @click="sidebarOpen = !sidebarOpen" class="md:hidden p-1.5 -ml-2 text-gray-600 hover:text-teal-600 transition-colors" aria-label="Toggle categories menu">
            <x-shop.icon name="Menu" :size="24" />
        </button>
        <a href="{{ route('home') }}" class="flex items-center gap-2" aria-label="{{ $siteSettings['site_name'] ?? config('app.name') }} home">
            @if (! empty($siteSettings['site_logo']))
                <img src="{{ asset('storage/' . $siteSettings['site_logo']) }}" alt="{{ $siteSettings['site_name'] ?? config('app.name') }}" class="h-9 w-auto max-w-[180px] object-contain" />
            @else
                <div class="bg-gradient-to-tr from-teal-600 to-teal-700 text-white p-1.5 rounded-xl shadow-sm group-hover:shadow-md group-hover:-translate-y-0.5 transition-all duration-300">
                    <x-shop.icon name="ShoppingCart" :size="24" stroke-width="2.5" />
                </div>
                <span class="text-xl font-extrabold bg-clip-text text-transparent bg-gradient-to-r from-teal-700 to-teal-800 tracking-tight">
                    {{ $siteSettings['site_name'] ?? 'China Wholesale Group' }}
                </span>
            @endif
        </a>
    </div>

    {{-- Search Bar --}}
    <div
        x-data="searchBox(@js(request('search', '')))"
        @click.outside="open = false"
        class="w-full order-3 md:order-2 md:flex-1 max-w-2xl mx-auto relative group"
    >
        <form action="{{ route('products') }}" method="GET" role="search" class="relative" @submit="open = false">
            <label for="site-search" class="sr-only">Search products</label>
            <input
                id="site-search"
                name="search"
                x-model="query"
                @input="fetchSuggestions()"
                @focus="open = suggestions.length > 0"
                value="{{ request('search') }}"
                type="text"
                autocomplete="off"
                placeholder="Search for products, brands and more..."
                class="w-full h-11 rounded-full pl-5 pr-24 bg-gray-50 border border-gray-200 text-gray-800 outline-none focus:bg-white focus:border-teal-300 focus:ring-4 focus:ring-teal-500/10 transition-all duration-300 placeholder:text-gray-400 shadow-sm hover:border-teal-300/60"
            />
            <div class="absolute right-1.5 top-1/2 -translate-y-1/2 flex items-center gap-1.5">
                <button type="button" @click="$refs.imageInput.click()" class="text-gray-400 hover:text-teal-600 p-1.5 rounded-full hover:bg-teal-50 transition-colors" title="Search by image" aria-label="Search by image">
                    <x-shop.icon name="Camera" :size="18" />
                </button>
                <button type="submit" class="bg-gradient-to-r from-teal-500 to-teal-600 text-white p-2 rounded-full hover:shadow-lg hover:shadow-teal-500/25 transition-all active:scale-95" aria-label="Search">
                    <x-shop.icon name="Search" :size="18" />
                </button>
            </div>
        </form>

        {{-- Image search posts the picked file straight away --}}
        <form action="{{ route('products.image-search') }}" method="POST" enctype="multipart/form-data" class="hidden">
            @csrf
            <input type="file" name="image" accept="image/*" x-ref="imageInput" @change="$el.form.requestSubmit()" />
        </form>

        {{-- Suggestions Dropdown --}}
        <div
            x-show="open"
            x-cloak
            class="absolute left-0 right-0 top-full mt-2 bg-white rounded-2xl border border-gray-100 shadow-xl overflow-hidden z-[100]"
        >
            <div class="p-4 border-b border-gray-50 flex justify-between items-center bg-gray-50/50">
                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Suggested Products</span>
                <button type="button" @click="open = false" class="text-xs text-gray-400 hover:text-teal-600 font-bold">Close</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 p-3 gap-2">
                <template x-for="product in suggestions" :key="product.id">
                    <a
                        :href="`/product/${product.slug}`"
                        class="flex items-center gap-3 p-2 hover:bg-teal-50/50 rounded-xl transition group/item border border-transparent hover:border-teal-100/50"
                    >
                        <div class="w-12 h-12 bg-gray-50 rounded-lg overflow-hidden border border-gray-100 flex-shrink-0">
                            <img :src="product.image || '{{ asset('images/placeholder.svg') }}'" :alt="product.title" class="w-full h-full object-cover" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h4 class="text-xs font-bold text-gray-700 truncate group-hover/item:text-teal-700 transition" x-text="product.title"></h4>
                            <p class="text-xs font-bold text-red-500 mt-0.5" x-text="$money(product.price)"></p>
                        </div>
                    </a>
                </template>
            </div>

            <div class="bg-gray-50 p-2.5 text-center border-t border-gray-50">
                <a :href="`{{ route('products') }}?search=${encodeURIComponent(query)}`" class="text-xs font-bold text-teal-700 hover:text-teal-800 transition">
                    View all results for "<span x-text="query"></span>"
                </a>
            </div>
        </div>
    </div>

    {{-- Icons (hidden on mobile) --}}
    <nav class="hidden md:flex items-center gap-4 ml-8 order-3" aria-label="Account">
        @php $storeCurrencies = \App\Support\Money::storefrontCurrencies(); @endphp
        @if ($storeCurrencies->count() > 1)
            <form method="POST" action="{{ route('currency.update') }}">
                @csrf
                <label for="currency-switch" class="sr-only">Currency</label>
                <select id="currency-switch" name="currency" onchange="this.form.submit()" class="text-xs font-bold text-gray-700 border border-gray-200 rounded-full pl-3 pr-7 py-1.5 bg-white hover:border-teal-300 cursor-pointer">
                    @foreach ($storeCurrencies as $currency)
                        <option value="{{ $currency['code'] }}" @selected($currency['code'] === \App\Support\Money::display()['code'])>{{ $currency['symbol'] }} {{ $currency['code'] }}</option>
                    @endforeach
                </select>
            </form>
        @endif
        <a href="{{ route('notifications') }}" class="relative text-gray-600 hover:text-teal-600 transition-colors group" aria-label="Notifications">
            <div class="p-2 rounded-full group-hover:bg-teal-50 transition-colors">
                <x-shop.icon name="Bell" :size="22" />
            </div>
            @if ($unreadNotifications > 0)
                <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-red-500 rounded-full animate-pulse border-2 border-white"><span class="sr-only">{{ $unreadNotifications }} unread</span></span>
            @endif
        </a>

        <a href="{{ route('wishlist') }}" class="relative text-gray-600 hover:text-pink-500 transition-colors group" aria-label="Wishlist">
            <div class="p-2 rounded-full group-hover:bg-pink-50 transition-colors">
                <x-shop.icon name="Heart" :size="22" />
            </div>
            @if ($wishlistCount > 0)
                <span class="absolute -top-1 -right-1 bg-gradient-to-r from-pink-500 to-red-500 text-2xs text-white rounded-full h-5 w-5 flex items-center justify-center font-bold shadow-sm ring-2 ring-white group-hover:scale-110 transition-transform">
                    {{ $wishlistCount }}
                </span>
            @endif
        </a>

        <a href="{{ route('cart') }}" class="relative text-gray-600 hover:text-teal-600 transition-colors group" aria-label="Cart">
            <div class="p-2 rounded-full group-hover:bg-teal-50 transition-colors">
                <x-shop.icon name="ShoppingCart" :size="22" />
            </div>
            @if ($cartCount > 0)
                <span class="absolute -top-1 -right-1 bg-gradient-to-r from-teal-500 to-teal-600 text-2xs text-white rounded-full h-5 w-5 flex items-center justify-center font-bold shadow-sm ring-2 ring-white group-hover:scale-110 transition-transform">
                    {{ $cartCount }}
                </span>
            @endif
        </a>

        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex items-center gap-2 cursor-pointer bg-white p-1 rounded-full border border-gray-200 hover:border-teal-300 hover:shadow-md hover:shadow-teal-500/10 transition-all group ml-2">
            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-teal-100 to-blue-100 flex items-center justify-center text-teal-700 group-hover:bg-gradient-to-tr group-hover:from-teal-600 group-hover:to-blue-600 group-hover:text-white transition-all duration-300">
                <x-shop.icon name="User" :size="16" />
            </div>
            <span class="hidden sm:inline-block text-sm font-semibold text-gray-700 pr-3 group-hover:text-teal-700 transition-colors">
                {{ auth()->check() ? 'Dashboard' : 'Sign In' }}
            </span>
        </a>
    </nav>
</header>
