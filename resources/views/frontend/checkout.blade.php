@extends('layouts.frontend')

@section('title', 'Checkout')
@section('robots', 'noindex, nofollow')

@php
    if (! empty($items)) {
        \App\Support\Tracking::event('begin_checkout', \App\Support\Tracking::ecommerce(
            collect($items)->map(fn ($line) => \App\Support\Tracking::cartItem($line))->all(),
            null,
            array_filter(['coupon' => session('checkout_coupon')]),
        ));
    }
@endphp

@php
    $inputClass = 'w-full px-4 py-2.5 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-teal-600 focus:border-teal-600 transition';
    // Checkout shows what is charged, always in the base currency.
    $money = fn ($value) => \App\Support\Money::format($value, true);
    $baseSymbol = trim(\App\Support\Money::format(0, true), '0');
    $percent = fn ($value) => rtrim(rtrim(number_format((float) $value, 2), '0'), '.') . '%';
    // Delivery fee by city, so the totals update as soon as a city is picked.
    $cityOptions = $states->mapWithKeys(fn ($state) => [$state->id => $state->cities->map(fn ($city) => [
        'id' => $city->id, 'name' => $city->name, 'fee' => (float) $city->shipping_fee,
    ])->values()]);
    $savedState = $states->firstWhere('name', $user?->district);
    $savedCity = $savedState?->cities->firstWhere('name', $user?->city);
    $groups = collect($items)->groupBy('shipping_method');
@endphp

@section('content')
    <div class="min-h-screen bg-gray-50 font-sans flex flex-col relative pb-20 md:pb-0">
        <div class="flex flex-1">
            <div class="flex-1 w-full overflow-hidden flex flex-col">
                <x-shop.page-header title="Checkout" back-url="/cart" />

                <div
                    class="max-w-[1400px] mx-auto w-full p-4 md:p-6 lg:p-8 flex flex-col lg:flex-row gap-6"
                    x-data="{
                        cities: @js($cityOptions),
                        stateId: @js(old('state_id', $savedState?->id)),
                        cityId: @js(old('city_id', $savedCity?->id)),
                        payment: @js(old('payment_method', $paymentMethods->first()?->code)),
                        base: {{ $summary['final_price'] }},
                        advance: {{ $summary['advance_percent'] }},
                        freeShipping: @js($summary['free_shipping']),
                        get cityList() { return this.cities[this.stateId] ?? [] },
                        get fee() { const city = this.cityList.find(c => c.id == this.cityId); return city && !this.freeShipping ? city.fee : 0 },
                        get total() { return Math.round((this.base + this.fee) * 100) / 100 },
                        get payNow() { return Math.round(this.total * this.advance) / 100 },
                        money(v) { return @js($baseSymbol) + Number(v).toLocaleString(undefined, { maximumFractionDigits: 2 }) },
                    }"
                >
                    {{-- Delivery & payment --}}
                    <div class="flex-1 flex flex-col gap-6">
                        <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8 space-y-6">
                            @csrf
                            @foreach ($rows as $row)
                                <input type="hidden" name="rows[]" value="{{ $row }}">
                            @endforeach

                            <div>
                                <h2 class="text-base font-bold text-gray-900 mb-4">Delivery details</h2>
                                @guest
                                    <p class="mb-5 rounded-lg bg-teal-50 border border-teal-100 px-4 py-3 text-sm text-gray-700">
                                        You can order without an account. Already have one?
                                        <a href="{{ route('checkout.sign-in', ['items' => implode(',', $rows)]) }}" class="font-bold text-teal-700 underline">Sign in</a>
                                    </p>
                                @endguest
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <div>
                                        <label for="checkout-name" class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> Name</label>
                                        <input id="checkout-name" type="text" name="name" value="{{ old('name', $user?->name) }}" class="{{ $inputClass }}" required />
                                        @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div @if ($needsPhoneCode) x-data="phoneCode(@js(old('phone', '')), @js(session('checkout_phone')))" @endif>
                                        <label for="checkout-phone" class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> Phone</label>
                                        <input id="checkout-phone" type="tel" name="phone" value="{{ old('phone', $user?->phone) }}" placeholder="01XXXXXXXXX" class="{{ $inputClass }}" required @if ($needsPhoneCode) x-model="phone" @endif />
                                        @error('phone') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                        @if ($needsPhoneCode)
                                            <p x-show="confirmed" x-cloak class="text-xs text-teal-700 mt-1">This number is confirmed.</p>
                                            <div x-show="!confirmed" class="mt-3">
                                                <label for="checkout-phone-code" class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> SMS code</label>
                                                <div class="flex gap-2">
                                                    <input id="checkout-phone-code" type="text" name="phone_code" value="{{ $errors->has('phone_code') ? '' : old('phone_code') }}" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="Code" :required="!confirmed" class="{{ $inputClass }} min-w-0 flex-1" />
                                                    <button type="button" @click="send()" :disabled="sending || wait > 0" class="shrink-0 rounded-lg border border-teal-700 px-4 text-sm font-bold text-teal-700 transition hover:bg-teal-50 disabled:opacity-50" x-text="wait > 0 ? `Resend in ${wait}s` : 'Send code'">Send code</button>
                                                </div>
                                                <p x-show="message" x-text="message" x-cloak role="status" class="text-xs mt-1" :class="failed ? 'text-red-500' : 'text-gray-600'"></p>
                                                @error('phone_code') <p x-show="!message" class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                            </div>
                                        @endif
                                    </div>
                                    <div>
                                        <label for="checkout-emergency" class="block text-xs font-bold text-gray-800 mb-1.5">Emergency number</label>
                                        <input id="checkout-emergency" type="tel" name="emergency_phone" value="{{ old('emergency_phone', $user?->emergency_phone) }}" placeholder="Optional" class="{{ $inputClass }}" />
                                    </div>

                                    @if ($states->isNotEmpty())
                                        <div>
                                            <label for="checkout-district" class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> District</label>
                                            <select id="checkout-district" name="state_id" x-model="stateId" @change="cityId = null" class="{{ $inputClass }} bg-white" required>
                                                <option value="">Select district</option>
                                                @foreach ($states as $state)
                                                    <option value="{{ $state->id }}">{{ $state->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('state_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label for="checkout-city" class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> City / area</label>
                                            <select id="checkout-city" name="city_id" x-model="cityId" class="{{ $inputClass }} bg-white" required :disabled="!cityList.length">
                                                <option value="">Select city</option>
                                                <template x-for="city in cityList" :key="city.id">
                                                    <option :value="city.id" x-text="city.name + (city.fee ? ` (+${money(city.fee)} delivery)` : '')" :selected="city.id == cityId"></option>
                                                </template>
                                            </select>
                                            @error('city_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                        </div>
                                    @else
                                        <div>
                                            <label for="checkout-district" class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> District</label>
                                            <input id="checkout-district" type="text" name="district" value="{{ old('district', $user?->district) }}" class="{{ $inputClass }}" required />
                                            @error('district') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label for="checkout-city" class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> City</label>
                                            <input id="checkout-city" type="text" name="city" value="{{ old('city', $user?->city) }}" class="{{ $inputClass }}" required />
                                            @error('city') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-5">
                                    <label for="checkout-address" class="block text-xs font-bold text-gray-800 mb-1.5"><span class="text-red-500">*</span> Address</label>
                                    <textarea id="checkout-address" name="address" rows="3" placeholder="House, road, area" class="{{ $inputClass }} resize-none" required>{{ old('address', $user?->address) }}</textarea>
                                    @error('address') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <h2 class="text-base font-bold text-gray-900 mb-1">Payment method</h2>
                                <p class="text-xs text-gray-500 mb-3">Pay the {{ $percent($summary['advance_percent']) }} advance after placing the order, then submit the transaction ID from your order page.</p>
                                @if ($paymentMethods->isEmpty())
                                    <p class="text-sm text-red-500">No payment methods are available right now. Please contact us.</p>
                                @endif
                                <div class="grid sm:grid-cols-2 gap-3">
                                    @foreach ($paymentMethods as $method)
                                        <label class="flex items-start gap-3 p-3 rounded-lg border-2 cursor-pointer transition" :class="payment === @js($method->code) ? 'border-teal-500 bg-teal-50' : 'border-gray-100 hover:border-gray-200'">
                                            <input type="radio" name="payment_method" value="{{ $method->code }}" x-model="payment" class="mt-1 text-teal-600" required>
                                            <span>
                                                <span class="block text-sm font-bold text-gray-800">{{ $method->name }}</span>
                                                @if ($method->description)
                                                    <span class="block text-xs text-gray-500">{{ $method->description }}</span>
                                                @endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @foreach ($paymentMethods as $method)
                                    @if ($method->instructions || $method->account_number)
                                        <div x-show="payment === @js($method->code)" x-cloak class="mt-3 rounded-lg bg-gray-50 border border-gray-100 p-3 text-xs text-gray-600 whitespace-pre-line">@if ($method->account_number)<span class="font-bold text-gray-800">Account: {{ $method->account_number }}</span>
@endif{{ $method->instructions }}</div>
                                    @endif
                                @endforeach
                                @error('payment_method') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="checkout-notes" class="block text-xs font-bold text-gray-800 mb-1.5">Order note</label>
                                <textarea id="checkout-notes" name="notes" rows="2" placeholder="Anything we should know? (optional)" class="{{ $inputClass }} resize-none">{{ old('notes') }}</textarea>
                            </div>
                        </form>

                        {{-- Items --}}
                        @foreach ($groups as $method => $lines)
                            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 flex flex-col gap-4">
                                <div class="flex items-center gap-2 text-sm font-bold text-gray-800">
                                    @php($option = $lines->first()['delivery'][$method] ?? $shippingOptions[$method] ?? ['icon' => 'Truck', 'label' => ucfirst($method), 'time' => ''])
                                    @php($times = $lines->map(fn ($line) => $line['delivery'][$method]['time'] ?? $option['time'])->filter()->unique())
                                    <x-shop.icon :name="$option['icon']" :size="18" class="text-teal-600" />
                                    {{ $option['label'] }}{{ $times->count() === 1 ? ' · '.$times->first() : '' }}
                                    @if ($groups->count() > 1)
                                        <span class="text-xs font-medium text-gray-400">(placed as a separate order)</span>
                                    @endif
                                </div>
                                @foreach ($lines as $line)
                                    <div class="flex items-center gap-3 border-t border-gray-100 pt-4">
                                        <img src="{{ $line['product']['primary_image'] ?: asset('images/placeholder.svg') }}" alt="" class="w-14 h-14 rounded-lg object-cover bg-gray-100" />
                                        <div class="flex-1 min-w-0">
                                            <a href="{{ route('product.show', $line['product']['slug']) }}" class="text-sm font-bold text-gray-800 line-clamp-2 hover:text-teal-700">{{ $line['product']['title'] }}</a>
                                            @if ($line['variant'])
                                                <span class="text-xs text-gray-500">{{ $line['variant']['name'] }}</span>
                                            @endif
                                            @if (! empty($line['options']))
                                                <span class="block text-xs text-gray-500">{{ \App\Support\ProductOptions::describe($line['options']) }}</span>
                                            @endif
                                            @if ($line['price_source'] === 'flash')
                                                <span class="ml-1 text-2xs font-bold text-pink-600">Flash sale</span>
                                            @elseif (in_array($line['price_source'], ['wholesale', 'rule', 'group']))
                                                <span class="ml-1 text-2xs font-bold text-teal-600">Wholesale price</span>
                                            @endif
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="text-xs text-gray-500">{{ $line['quantity'] }} × {{ $money($line['unit_price']) }}</div>
                                            <div class="text-sm font-bold text-gray-900">{{ $money($line['subtotal']) }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    {{-- Summary --}}
                    <div class="w-full lg:w-[400px] flex-shrink-0">
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col gap-3 lg:sticky lg:top-24">
                            <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-4 text-center">Order Summary</h2>

                            {{-- Coupon --}}
                            @if ($summary['coupon_code'])
                                <form method="POST" action="{{ route('checkout.coupon.remove') }}" class="flex items-center justify-between rounded-lg bg-green-50 border border-green-200 px-3 py-2 text-sm">
                                    @csrf @method('DELETE')
                                    <span class="font-bold text-green-700">Coupon {{ $summary['coupon_code'] }} applied</span>
                                    <button type="submit" class="text-xs text-gray-500 hover:text-red-600">Remove</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('checkout.coupon') }}">
                                    @csrf
                                    @foreach ($rows as $row)
                                        <input type="hidden" name="rows[]" value="{{ $row }}">
                                    @endforeach
                                    <div class="flex gap-2">
                                        <input type="text" name="coupon" value="{{ old('coupon') }}" placeholder="Coupon code" class="{{ $inputClass }} uppercase" />
                                        <button type="submit" class="px-4 rounded-lg bg-gray-900 text-white text-sm font-bold hover:bg-gray-800">Apply</button>
                                    </div>
                                    @error('coupon') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                </form>
                            @endif

                            @if ($points)
                                <form method="POST" action="{{ route('checkout.points') }}" class="flex items-center justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs">
                                    @csrf
                                    @if ($summary['points_used'] > 0)
                                        <input type="hidden" name="use" value="0">
                                        <span class="text-gray-800">Using {{ number_format($summary['points_used']) }} of your {{ number_format($points['balance']) }} points</span>
                                        <button type="submit" class="shrink-0 font-bold text-teal-700 underline">Remove</button>
                                    @elseif ($points['points'] > 0)
                                        <input type="hidden" name="use" value="1">
                                        <span class="text-gray-800">You have {{ number_format($points['balance']) }} points. Use {{ number_format($points['points']) }} for {{ $money($points['discount']) }} off.</span>
                                        <button type="submit" class="shrink-0 font-bold text-teal-700 underline">Use points</button>
                                    @else
                                        <span class="text-gray-800">You have {{ number_format($points['balance']) }} points.{{ $points['balance'] < $points['minimum'] ? ' You can use them once you have '.number_format($points['minimum']).'.' : '' }}</span>
                                    @endif
                                </form>
                            @endif
                            @error('points') <p class="text-xs text-red-500">{{ $message }}</p> @enderror

                            <div class="flex justify-between text-sm pt-2"><span class="text-gray-700">Products ({{ $summary['item_count'] }})</span><span class="font-bold text-gray-900">{{ $money($summary['product_total']) }}</span></div>
                            @if ($summary['offer_discount'] > 0)
                                <div class="flex justify-between text-sm"><span class="text-gray-700">{{ $store['offer_title'] }} ({{ $percent($summary['offer_percent']) }})</span><span class="font-bold text-green-600">- {{ $money($summary['offer_discount']) }}</span></div>
                            @endif
                            @if ($summary['coupon_discount'] > 0)
                                <div class="flex justify-between text-sm"><span class="text-gray-700">Coupon {{ $summary['coupon_code'] }}</span><span class="font-bold text-green-600">- {{ $money($summary['coupon_discount']) }}</span></div>
                            @endif
                            @if ($summary['points_discount'] > 0)
                                <div class="flex justify-between text-sm"><span class="text-gray-700">{{ number_format($summary['points_used']) }} points</span><span class="font-bold text-green-600">- {{ $money($summary['points_discount']) }}</span></div>
                            @endif
                            @if ($summary['tax_total'] > 0)
                                <div class="flex justify-between text-sm"><span class="text-gray-700">{{ $summary['tax_name'] }} ({{ $percent($summary['tax_percent']) }}{{ $summary['tax_included'] ? ', included' : '' }})</span><span class="font-bold text-gray-900">{{ $summary['tax_included'] ? '' : '+ ' }}{{ $money($summary['tax_total']) }}</span></div>
                            @endif
                            <div class="flex justify-between text-sm" x-show="fee > 0 || freeShipping" x-cloak>
                                <span class="text-gray-700">Local delivery</span>
                                <span class="font-bold text-gray-900" x-text="freeShipping ? 'Free' : '+ ' + money(fee)"></span>
                            </div>

                            <div class="flex justify-between text-base border-t border-gray-100 pt-3 mt-1"><span class="font-bold text-gray-900">Total</span><span class="font-black text-gray-900" x-text="money(total)">{{ $money($summary['final_price']) }}</span></div>
                            @unless (\App\Support\Money::isBase())
                                <p class="text-xs text-gray-500">About <span class="font-bold">{{ \App\Support\Money::format($summary['final_price']) }}</span>. Orders are charged in {{ \App\Support\Currencies::base() }}.</p>
                            @endunless
                            <div class="flex justify-between text-sm">
                                <span class="font-bold text-gray-900">Pay now <span class="bg-pink-50 text-pink-500 text-2xs px-1.5 py-0.5 rounded font-bold border border-pink-200">{{ $percent($summary['advance_percent']) }}</span></span>
                                <span class="font-bold text-gray-900 text-lg" x-text="money(payNow)">{{ $money($summary['pay_now']) }}</span>
                            </div>
                            <div class="bg-teal-50 border border-teal-200 border-dashed rounded-lg p-3 text-center text-xs text-gray-700">
                                <span class="font-bold">Pay on delivery:</span> <span x-text="money(total - payNow)">{{ $money($summary['pay_on_delivery']) }}</span> + international shipping, charged by weight on arrival.
                            </div>

                            <label class="flex items-start gap-2 text-xs text-gray-600 mt-2 cursor-pointer">
                                <input type="checkbox" name="accept_terms" value="1" form="checkout-form" required @checked(old('accept_terms')) class="mt-0.5 rounded border-gray-300 text-teal-600 focus:ring-teal-500">
                                <span>I have read and agree to the <a href="{{ route('terms') }}" target="_blank" class="font-semibold text-teal-700 underline">Terms &amp; Conditions</a>, <a href="{{ route('refund.policy') }}" target="_blank" class="font-semibold text-teal-700 underline">Refund Policy</a> and <a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-teal-700 underline">Privacy Policy</a>, including the advance payment and delivery times shown above.</span>
                            </label>
                            @error('accept_terms') <p class="text-xs text-red-500">{{ $message }}</p> @enderror

                            <button type="submit" form="checkout-form" class="w-full bg-teal-700 hover:bg-teal-800 text-white font-bold py-3 rounded-lg shadow-sm transition mt-2" @disabled($paymentMethods->isEmpty())>
                                Place Order
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
