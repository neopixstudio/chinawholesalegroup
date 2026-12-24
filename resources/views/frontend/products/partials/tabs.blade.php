@php
    $tabs = array_values(array_filter(['Specification', 'Description', 'Reviews', $displaySellers->isNotEmpty() ? 'Seller Info' : null]));
@endphp

{{-- Every tab panel is rendered in the HTML so its content is indexable. --}}
<div id="reviews" class="mb-8 scroll-mt-24" x-data="{ activeTab: @js(session('success') && str_contains(session('success'), 'review') || $errors->hasAny(['rating', 'comment']) ? 'Reviews' : 'Specification') }" x-on:open-tab.window="activeTab = $event.detail">
    <div class="flex border-b border-gray-200 mb-6 gap-2" role="tablist">
        @foreach ($tabs as $tab)
            <button
                type="button"
                role="tab"
                id="tab-{{ \Illuminate\Support\Str::slug($tab) }}"
                aria-controls="panel-{{ \Illuminate\Support\Str::slug($tab) }}"
                :aria-selected="activeTab === @js($tab)"
                @click="activeTab = @js($tab)"
                @class(['px-5 py-2.5 text-sm font-semibold transition rounded-t-lg', 'bg-teal-700 text-white' => $loop->first, 'text-gray-600 hover:text-teal-700 hover:bg-gray-50 border border-transparent hover:border-gray-200 hover:border-b-transparent' => ! $loop->first])
                :class="{ 'bg-teal-700 text-white': activeTab === @js($tab), 'text-gray-600 hover:text-teal-700 hover:bg-gray-50 border border-transparent hover:border-gray-200 hover:border-b-transparent': activeTab !== @js($tab) }"
            >
                {{ $tab }}@if ($tab === 'Reviews') ({{ $reviews->count() }})@endif
            </button>
        @endforeach
    </div>

    {{-- Specification --}}
    <div id="panel-specification" role="tabpanel" aria-labelledby="tab-specification" x-show="activeTab === 'Specification'" class="border border-gray-100 rounded-lg overflow-hidden shadow-sm bg-white">
        <dl>
            @foreach ($specs as $spec)
                <div class="flex border-b border-gray-100 last:border-0 hover:bg-gray-50 transition">
                    <dt class="w-1/3 md:w-1/4 p-4 text-xs font-semibold text-gray-500 bg-gray-50 border-r border-gray-100">{{ $spec['label'] }}</dt>
                    <dd class="w-2/3 md:w-3/4 p-4 text-xs font-medium text-gray-800">{{ $spec['value'] }}</dd>
                </div>
            @endforeach
        </dl>
        @foreach ($product->specSheet() as $group)
            <h3 class="px-4 py-2.5 text-xs font-bold text-gray-800 uppercase tracking-wide bg-gray-100 border-y border-gray-100">{{ $group['name'] }}</h3>
            <dl>
                @foreach ($group['rows'] as $row)
                    <div class="flex border-b border-gray-100 last:border-0 hover:bg-gray-50 transition">
                        <dt class="w-1/3 md:w-1/4 p-4 text-xs font-semibold text-gray-500 bg-gray-50 border-r border-gray-100">{{ $row['label'] }}</dt>
                        <dd class="w-2/3 md:w-3/4 p-4 text-xs font-medium text-gray-800">{{ $row['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        @endforeach
    </div>

    {{-- Description --}}
    <div id="panel-description" role="tabpanel" aria-labelledby="tab-description" x-show="activeTab === 'Description'" x-cloak class="p-6 bg-white rounded-lg border border-gray-100 shadow-sm">
        @if ($product->description)
            <div class="text-sm text-gray-600 prose">{!! \App\Support\HtmlSanitizer::clean($product->description) !!}</div>
        @else
            <p class="text-sm text-gray-400 italic font-medium">No description provided.</p>
        @endif
        @if ($product->tags->isNotEmpty())
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach ($product->tags as $tag)
                    <a href="{{ route('products', ['tag' => $tag->slug]) }}" class="px-2.5 py-1 rounded-full bg-gray-100 text-xs font-medium text-gray-600 hover:bg-teal-50 hover:text-teal-700">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Reviews --}}
    <div id="panel-reviews" role="tabpanel" aria-labelledby="tab-reviews" x-show="activeTab === 'Reviews'" x-cloak class="bg-white rounded-lg border border-gray-100 shadow-sm p-6">
        <div class="flex flex-col md:flex-row gap-8">
            <div class="md:w-56 shrink-0">
                <div class="text-4xl font-black text-gray-900">{{ $customerReviews->isNotEmpty() ? number_format($customerReviews->avg('rating'), 1) : '–' }}</div>
                <div class="text-amber-400 text-lg">{{ str_repeat('★', (int) round($customerReviews->avg('rating'))) }}<span class="text-gray-200">{{ str_repeat('★', 5 - (int) round($customerReviews->avg('rating'))) }}</span></div>
                <p class="text-xs text-gray-500 mb-3">{{ $customerReviews->count() }} customer {{ \Illuminate\Support\Str::plural('review', $customerReviews->count()) }}</p>
                @foreach ([5, 4, 3, 2, 1] as $star)
                    <div class="flex items-center gap-2 text-xs text-gray-500">
                        <span class="w-3">{{ $star }}</span>
                        <div class="h-1.5 flex-1 rounded-full bg-gray-100 overflow-hidden"><div class="h-full bg-amber-400" style="width: {{ $customerReviews->count() ? ($ratingCounts[$star] ?? 0) / $customerReviews->count() * 100 : 0 }}%"></div></div>
                        <span class="w-5 text-right">{{ $ratingCounts[$star] ?? 0 }}</span>
                    </div>
                @endforeach
            </div>

            <div class="flex-1 min-w-0">
                @if ($canReview)
                    <form method="POST" action="{{ route('product.reviews.store', $product) }}" class="mb-6 rounded-lg border border-gray-100 bg-gray-50/50 p-4" x-data="{ rating: {{ (int) old('rating', 5) }} }">
                        @csrf
                        <p class="text-sm font-bold text-gray-800 mb-2">Write a review</p>
                        <div class="flex gap-1 mb-3" role="radiogroup" aria-label="Rating">
                            @foreach ([1, 2, 3, 4, 5] as $star)
                                <button type="button" @click="rating = {{ $star }}" class="text-2xl leading-none" :class="rating >= {{ $star }} ? 'text-amber-400' : 'text-gray-300'" aria-label="{{ $star }} {{ \Illuminate\Support\Str::plural('star', $star) }}">★</button>
                            @endforeach
                            <input type="hidden" name="rating" :value="rating">
                        </div>
                        <textarea name="comment" rows="3" required maxlength="2000" placeholder="What did you think of this product?" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-teal-500 bg-white">{{ old('comment') }}</textarea>
                        @error('comment') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        <button type="submit" class="mt-2 px-4 py-2 bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold rounded-lg">Submit review</button>
                    </form>
                @elseif (! auth()->check())
                    <p class="mb-6 text-sm text-gray-500"><a href="{{ route('login') }}" class="font-bold text-teal-700 hover:underline">Sign in</a> to write a review. Reviews are open to customers who have received this product.</p>
                @elseif (! $hasPurchased)
                    <p class="mb-6 text-sm text-gray-500">Only customers who have received this product can review it, so every review here is from a real buyer.</p>
                @endif

                @forelse ($reviews as $review)
                    <div class="border-b border-gray-100 last:border-0 py-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="flex flex-wrap items-center gap-2 min-w-0">
                                <span class="text-sm font-bold text-gray-800">{{ $review->customer_name }}</span>
                                @if ($review->isFromStore())
                                    <span class="text-2xs font-semibold px-1.5 py-0.5 rounded bg-gray-100 text-gray-500" title="Added by our team, not counted in the rating">Added by store</span>
                                @elseif ($review->verified_purchase)
                                    <span class="inline-flex items-center gap-0.5 text-2xs font-semibold px-1.5 py-0.5 rounded bg-teal-50 text-teal-700"><x-shop.icon name="BadgeCheck" :size="11" /> Verified purchase</span>
                                @endif
                            </span>
                            <span class="text-xs text-gray-400">{{ $review->created_at->format('d M Y') }}</span>
                        </div>
                        <div class="text-amber-400 text-sm">{{ str_repeat('★', $review->rating) }}<span class="text-gray-200">{{ str_repeat('★', 5 - $review->rating) }}</span></div>
                        @if ($review->comment)
                            <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $review->comment }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-400 italic">No reviews yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Seller Info --}}
    <div id="panel-seller-info" role="tabpanel" aria-labelledby="tab-seller-info" x-show="activeTab === 'Seller Info'" x-cloak class="flex flex-col gap-4">
        @foreach ($displaySellers as $s)
            <div class="bg-white rounded-lg border border-gray-100 shadow-sm overflow-hidden p-5">
                <div class="flex items-center gap-3 mb-4">
                    <img src="{{ $s->store_logo ?: asset('images/placeholder.svg') }}" alt="{{ $s->store_name }} logo" loading="lazy" class="w-12 h-12 rounded object-cover border bg-teal-50 flex-shrink-0" />
                    <div class="min-w-0">
                        <h3 class="font-bold text-gray-900 text-sm truncate">{{ $s->store_name }}</h3>
                        <p class="text-xs text-gray-500 font-medium truncate">{{ $s->name }}</p>
                    </div>
                </div>
                <div class="border border-gray-100 rounded-lg p-3 bg-gray-50/50 text-xs">
                    @php($storeRating = $s->customerRating())
                    <span class="text-gray-500 inline-flex items-center gap-1"><x-shop.icon name="Star" :size="12" class="text-amber-400" fill="currentColor" />
                        @if ($storeRating['average'] !== null)
                            <span class="font-bold text-teal-700">{{ number_format($storeRating['average'], 1) }}</span> ({{ $storeRating['count'] }} customer {{ \Illuminate\Support\Str::plural('review', $storeRating['count']) }})
                        @else
                            No customer ratings yet
                        @endif
                    </span>
                </div>
                @if ($s->description)
                    <p class="text-xs text-gray-500 font-medium mt-3 italic leading-relaxed">"{{ $s->description }}"</p>
                @endif
            </div>
        @endforeach
    </div>
</div>
