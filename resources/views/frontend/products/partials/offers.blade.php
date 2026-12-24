@php
    $offerPercent = \App\Support\StoreSettings::offerPercent();
    $offerEnds = \App\Support\StoreSettings::offerEndsAt();
    // A product on flash sale shows the sale instead of the store offer, which it doesn't get.
    $countdownTo = $flashSale ? \Illuminate\Support\Carbon::parse($flashSale->ends_at) : $offerEnds;
@endphp

@if ($flashSale || $offerPercent > 0 || ($store['vip_enabled'] ?? '0') === '1')
<div class="flex flex-col gap-3">
    @if ($flashSale || $offerPercent > 0)
        <div class="bg-gradient-to-r from-pink-600 to-pink-500 rounded-xl px-4 py-3 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                @if ($flashSale)
                    <h2 class="font-bold text-base leading-tight mb-1 flex items-center gap-1.5"><x-shop.icon name="Zap" :size="18" fill="currentColor" /> {{ $flashSale->name }}</h2>
                    <p class="text-xs text-pink-100">
                        Flash price {{ \App\Support\Money::format(round($pricing['price'])) }} <span class="line-through opacity-75">{{ \App\Support\Money::format(round($pricing['regular'])) }}</span>
                        @if ($flashSale->quantity > 0)
                            · {{ max($flashSale->quantity - $flashSale->sold, 0) }} left at this price
                        @endif
                    </p>
                @else
                    <h2 class="font-bold text-base leading-tight mb-1">{{ rtrim(rtrim(number_format($offerPercent, 2), '0'), '.') }}% {{ $store['offer_title'] }}</h2>
                    @if ($store['offer_note'])
                        <p class="text-xs text-pink-100">{{ $store['offer_note'] }}</p>
                    @endif
                @endif
            </div>

            @if ($countdownTo)
                <div
                    class="flex items-center gap-2 self-start sm:self-auto"
                    x-data="{
                        end: {{ $countdownTo->getTimestamp() * 1000 }},
                        left: { Days: 0, Hours: 0, Min: 0, Sec: 0 },
                        tick() {
                            const s = Math.max(0, Math.floor((this.end - Date.now()) / 1000));
                            this.left = { Days: Math.floor(s / 86400), Hours: Math.floor(s % 86400 / 3600), Min: Math.floor(s % 3600 / 60), Sec: s % 60 };
                        },
                    }"
                    x-init="tick(); setInterval(() => tick(), 1000)"
                    role="timer"
                    aria-label="Offer ends {{ $countdownTo->toDayDateTimeString() }}"
                >
                    @foreach (['Days', 'Hours', 'Min', 'Sec'] as $unit)
                        @unless ($loop->first)
                            <span class="text-pink-300 font-bold -mt-3">:</span>
                        @endunless
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-8 rounded-full bg-pink-700/50 flex items-center justify-center font-bold text-sm border border-pink-400/30" x-text="left.{{ $unit }}">–</div>
                            <span class="text-2xs mt-1 text-pink-100 uppercase">{{ $unit }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if (($store['vip_enabled'] ?? '0') === '1')
        <div class="bg-blue-50 border border-blue-100 rounded-xl px-4 py-3 shadow-sm relative overflow-hidden">
            <x-shop.icon name="Crown" :size="80" class="absolute -right-4 -bottom-4 text-blue-100/50 -rotate-12" />

            <div class="relative z-10">
                <div class="flex items-center gap-2 mb-2">
                    <x-shop.icon name="Crown" :size="16" class="text-orange-500" fill="currentColor" />
                    <h2 class="font-bold text-gray-800">{{ $store['vip_title'] }}</h2>
                </div>
                <p class="text-xs text-gray-600 leading-relaxed mb-3">{{ $store['vip_description'] }}</p>

                <div class="flex items-center justify-between gap-3">
                    <p class="text-2xs text-gray-500">
                        Spend <span class="text-teal-600 font-bold">{{ \App\Support\Money::format($store['vip_threshold']) }}</span> or more in a month to qualify
                    </p>
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex items-center text-teal-600 hover:text-teal-700 font-medium text-2xs shrink-0">
                        Details <x-shop.icon name="ChevronRight" :size="12" />
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
@endif
