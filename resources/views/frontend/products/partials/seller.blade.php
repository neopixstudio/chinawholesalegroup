@if ($seller)
    <div class="bg-teal-50 border border-teal-100 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm mb-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-teal-600 rounded flex items-center justify-center flex-shrink-0 text-white shadow overflow-hidden">
                @if ($seller->store_logo)
                    <img src="{{ $seller->store_logo }}" alt="{{ $seller->store_name }} logo" loading="lazy" class="w-full h-full object-cover bg-white" />
                @else
                    <x-shop.icon name="Store" :size="24" />
                @endif
            </div>

            <div>
                <h2 class="font-bold text-gray-800 mb-1 uppercase">{{ $seller->store_name }}</h2>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="text-xs">
                        @php($storeRating = $seller->customerRating())
                        <span class="text-gray-500 inline-flex items-center gap-1"><x-shop.icon name="Star" :size="12" class="text-amber-400" fill="currentColor" />
                            @if ($storeRating['average'] !== null)
                                <span class="font-bold text-teal-700">{{ number_format($storeRating['average'], 1) }}</span> ({{ $storeRating['count'] }} customer {{ \Illuminate\Support\Str::plural('review', $storeRating['count']) }})
                            @else
                                No customer ratings yet
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </div>

        @if ($seller->store_status === 'published' && $seller->verified_at)
            <a href="{{ route('store.show', $seller) }}" class="bg-teal-700 text-white px-5 py-2 rounded font-medium text-xs hover:bg-teal-800 transition shadow-sm w-full md:w-auto text-center">
                Visit Store
            </a>
        @endif
    </div>
@endif
