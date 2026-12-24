@extends('layouts.frontend')

@section('title', 'Wishlist')
@section('robots', 'noindex, follow')

@section('content')
    <div class="min-h-screen bg-gray-50 font-sans flex flex-col relative pb-20 md:pb-0">
        <div class="flex flex-1">
            <div class="flex-1 w-full overflow-hidden flex flex-col">
                <x-shop.page-header title="Wishlist" back-url="/" />

                <div class="max-w-[1400px] mx-auto w-full p-4 md:p-6 lg:p-8">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 lg:p-8 min-h-[500px] flex flex-col">
                        @if ($items->isEmpty())
                            <div class="flex-1 flex flex-col items-center justify-center text-center py-20">
                                <x-shop.icon name="Heart" :size="64" class="text-gray-200 mb-4" />
                                <h2 class="text-xl font-bold text-gray-700 mb-2">Your wishlist is empty</h2>
                                <p class="text-sm text-gray-400 mb-6">Save products you love and come back to them anytime.</p>
                                <a href="{{ route('products') }}" class="px-6 py-2.5 bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold rounded-lg transition">
                                    Browse Products
                                </a>
                            </div>
                        @else
                            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 md:gap-6">
                                @foreach ($items as $item)
                                    @php($product = $item['product'])
                                    <div class="border border-gray-100 rounded-lg overflow-hidden bg-white flex flex-col shadow-sm hover:shadow-md transition" x-data="{ removing: false }" :class="{ 'opacity-40 pointer-events-none': removing }">
                                        <a href="{{ route('product.show', $product['slug']) }}" class="aspect-[4/5] bg-gray-100 relative group cursor-pointer block">
                                            <img
                                                src="{{ $product['primary_image'] ?: asset('images/placeholder.svg') }}"
                                                alt="{{ $product['title'] }}"
                                                loading="lazy"
                                                class="w-full h-full object-cover group-hover:scale-105 transition duration-500 mix-blend-multiply"
                                            />
                                        </a>

                                        <div class="p-3 md:p-4 flex-1 flex flex-col">
                                            <div class="flex items-end gap-2 mb-1.5">
                                                <span class="text-[#fb5454] font-bold text-lg md:text-xl leading-none">{{ \App\Support\Money::format($product['base_price']) }}</span>
                                                @if ($product['original_price'] && $product['original_price'] > $product['base_price'])
                                                    <span class="text-gray-400 font-medium text-xs line-through leading-none pb-0.5">{{ \App\Support\Money::format($product['original_price']) }}</span>
                                                @endif
                                            </div>
                                            <a href="{{ route('product.show', $product['slug']) }}">
                                                <h3 class="text-xs text-gray-600 line-clamp-2 font-medium hover:text-teal-700 transition leading-snug">{{ $product['title'] }}</h3>
                                            </a>

                                            <form method="POST" action="{{ route('cart.add') }}" data-preserve-scroll>
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <input type="hidden" name="shipping_method" value="air">
                                                <button type="submit" class="mt-3 w-full flex items-center justify-center gap-1.5 py-1.5 bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold rounded transition">
                                                    <x-shop.icon name="ShoppingCart" :size="13" /> Add to Cart
                                                </button>
                                            </form>
                                        </div>

                                        <form method="POST" action="{{ route('wishlist.remove', $item['product']['slug']) }}" data-preserve-scroll @submit="removing = true" class="border-t border-gray-100 p-2 mt-auto">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-full flex items-center justify-center gap-2 py-2 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded transition font-bold text-xs">
                                                <x-shop.icon name="Trash2" :size="14" /> Remove
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($items->hasPages())
                            <div class="mt-auto pt-12 pb-4">
                                {{ $items->links('frontend.partials.pagination') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <x-shop.chat-button />
    </div>
@endsection
