@extends('layouts.frontend')

@section('title', 'Recently Viewed')
@section('robots', 'noindex, follow')

@section('content')
    <div class="min-h-screen bg-gray-50 font-sans flex flex-col relative pb-20 md:pb-0">
        <div class="flex flex-1">
            <div class="flex-1 w-full overflow-hidden flex flex-col">
                <x-shop.page-header title="History" back-url="/" />

                <div class="max-w-[1400px] mx-auto w-full p-4 md:p-6 lg:p-8">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 lg:p-8 min-h-[500px]">
                        @if ($products->isEmpty())
                            <x-shop.empty-state icon="History" message="Products you view will show up here.">
                                <a href="{{ route('products') }}" class="mt-3 text-sm font-bold text-teal-700 hover:underline">Browse products</a>
                            </x-shop.empty-state>
                        @else
                            <div class="flex items-center justify-between mb-4">
                                <p class="text-sm text-gray-500">{{ $products->count() }} recently viewed</p>
                                <form method="POST" action="{{ route('history.clear') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-gray-500 hover:text-red-600">Clear history</button>
                                </form>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                                @foreach ($products as $product)
                                    <x-shop.product-card :product="$product" />
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
