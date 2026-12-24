@extends('layouts.frontend')

@section('title', $settings['shipping_calc_title'])
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($settings['shipping_calc_intro'] ?? ''), 158))

@php
    $input = 'w-full h-11 px-3 rounded-lg border border-gray-200 bg-white text-sm text-gray-800 outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 transition';
    $label = 'block text-sm font-semibold text-gray-800 mb-1.5';
    $hasRates = $options['sources']->isNotEmpty() && $options['categories']->isNotEmpty();
@endphp

@section('content')
    <div class="relative w-full">
        <div class="absolute inset-x-0 top-0 h-40 md:h-48 bg-teal-600" aria-hidden="true"></div>

        <div class="relative max-w-6xl mx-auto px-4 md:px-6 pt-8 md:pt-12 pb-16">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 md:p-8"
                 x-data="shippingCalculator(@js(['endpoint' => route('shipping-calculator.quote'), 'defaults' => $defaults]))">

                <h1 class="text-xl md:text-2xl font-bold text-gray-900">{{ $settings['shipping_calc_title'] }}</h1>
                @if (filled($settings['shipping_calc_intro']))
                    <p class="mt-1 text-sm text-gray-500 max-w-3xl">{{ $settings['shipping_calc_intro'] }}</p>
                @endif

                @unless ($hasRates)
                    <x-shop.empty-state icon="Calculator" message="We're still setting up our shipping prices.">
                        <a href="{{ route('contact') }}" class="mt-3 text-sm font-semibold text-teal-700 hover:underline">Contact us for a quote</a>
                    </x-shop.empty-state>
                @else
                <form class="mt-6 space-y-5" @submit.prevent="calculate" novalidate>
                    {{-- Order type --}}
                    <fieldset class="flex flex-wrap items-center gap-x-6 gap-y-2">
                        <legend class="sr-only">Order type</legend>
                        <span class="text-sm font-semibold text-gray-800" aria-hidden="true">Order Type <span class="text-red-500">*</span></span>
                        @foreach ($options['orderTypes'] as $type)
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input type="radio" value="{{ $type['value'] }}" x-model="form.order_type" class="h-4 w-4 text-teal-600 border-gray-300 focus:ring-teal-500">
                                {{ $type['label'] }}
                            </label>
                        @endforeach
                    </fieldset>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-5 gap-y-5">
                        {{-- From --}}
                        <div>
                            <label for="sc-source" class="{{ $label }}">From <span class="text-red-500">*</span> <span class="font-normal text-gray-400">(Source Country)</span></label>
                            <select id="sc-source" x-model="form.source_country_id" class="{{ $input }}">
                                @foreach ($options['sources'] as $country)
                                    <option value="{{ $country['id'] }}">{{ $country['flag'] }} {{ $country['name'] }}</option>
                                @endforeach
                            </select>
                            <p x-show="errors.source_country_id" x-text="errors.source_country_id" class="mt-1 text-xs text-red-500"></p>
                        </div>

                        {{-- To --}}
                        <div>
                            <label for="sc-postal" class="{{ $label }}">To <span class="font-normal text-gray-400">(Destination Postal / Zip Code)</span></label>
                            <div class="flex rounded-lg border border-gray-200 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 transition bg-white">
                                <label for="sc-destination" class="sr-only">Destination country</label>
                                <select id="sc-destination" x-model="form.destination_country_id" class="h-11 max-w-[45%] pl-3 pr-8 rounded-l-lg border-0 border-r border-gray-200 bg-gray-50 text-sm text-gray-800 outline-none focus:ring-0">
                                    @foreach ($options['destinations'] as $country)
                                        <option value="{{ $country['id'] }}">{{ $country['flag'] ?: $country['code'] }} {{ $country['name'] }}</option>
                                    @endforeach
                                </select>
                                <input id="sc-postal" type="text" inputmode="text" autocomplete="postal-code" maxlength="20" x-model.trim="form.postal_code" placeholder="e.g. 1202"
                                       class="h-11 flex-1 min-w-0 px-3 rounded-r-lg border-0 text-sm text-gray-800 outline-none focus:ring-0">
                            </div>
                            <p x-show="errors.destination_country_id || errors.postal_code" x-text="errors.destination_country_id || errors.postal_code" class="mt-1 text-xs text-red-500"></p>
                        </div>

                        {{-- Category --}}
                        <div>
                            <label for="sc-category" class="{{ $label }}">Product Category <span class="text-red-500">*</span></label>
                            <select id="sc-category" x-model="form.shipping_category_id" class="{{ $input }}" :class="errors.shipping_category_id && '!border-red-400'">
                                <option value="">Select a category</option>
                                @foreach ($options['categories'] as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <p x-show="errors.shipping_category_id" x-text="errors.shipping_category_id" class="mt-1 text-xs text-red-500"></p>
                        </div>

                        {{-- Contains --}}
                        <div>
                            <label for="sc-contains" class="{{ $label }}">Contains</label>
                            <select id="sc-contains" x-model="form.shipping_content_type_id" class="{{ $input }}">
                                @foreach ($options['contentTypes'] as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}{{ $type->description ? ' (' . $type->description . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Weight --}}
                        <div>
                            <label for="sc-weight" class="{{ $label }}">Weight <span class="text-red-500">*</span></label>
                            <div class="flex rounded-lg border border-gray-200 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 transition bg-white" :class="errors.weight && '!border-red-400'">
                                <input id="sc-weight" type="number" min="0.01" step="any" inputmode="decimal" x-model="form.weight" placeholder="0.00"
                                       class="h-11 flex-1 min-w-0 px-3 rounded-l-lg border-0 text-sm text-gray-800 outline-none focus:ring-0">
                                <span class="flex items-center px-4 border-l border-gray-200 text-sm text-gray-600">Kg</span>
                            </div>
                            <p x-show="errors.weight" x-text="errors.weight" class="mt-1 text-xs text-red-500"></p>
                        </div>

                        {{-- Dimensions --}}
                        <div>
                            <span class="{{ $label }}" id="sc-dims-label">
                                CBM <span class="font-normal text-gray-400">(optional)</span>
                                <span x-show="cbm > 0" x-cloak class="ml-1 text-xs font-medium text-teal-700" x-text="`= ${cbm} m³`"></span>
                            </span>
                            <div class="flex rounded-lg border border-gray-200 focus-within:border-teal-500 focus-within:ring-2 focus-within:ring-teal-500/20 transition bg-white" role="group" aria-labelledby="sc-dims-label">
                                @foreach (['length' => 'Length', 'width' => 'Width', 'height' => 'Height'] as $dim => $dimLabel)
                                    <input type="number" min="0" step="any" inputmode="decimal" x-model="form.{{ $dim }}" placeholder="{{ $dimLabel }}" aria-label="{{ $dimLabel }} in centimetres"
                                           class="h-11 w-full min-w-0 px-3 border-0 {{ $loop->first ? 'rounded-l-lg' : 'border-l border-gray-200' }} text-sm text-gray-800 outline-none focus:ring-0">
                                @endforeach
                                <span class="flex items-center px-4 border-l border-gray-200 text-sm text-gray-600">Cm</span>
                            </div>
                            <p x-show="errors.length || errors.width || errors.height" x-text="errors.length || errors.width || errors.height" class="mt-1 text-xs text-red-500"></p>
                            <p class="mt-1 text-xs text-gray-400">Adds volumetric weight for air and enables per-CBM sea rates.</p>
                        </div>
                    </div>

                    <p x-show="errors.general" x-text="errors.general" x-cloak class="text-sm text-red-600" role="alert"></p>

                    <div class="flex items-center gap-3">
                        <button type="submit" :disabled="loading"
                                class="inline-flex items-center gap-2 h-11 px-5 rounded-lg bg-teal-600 text-white text-sm font-semibold hover:bg-teal-700 disabled:opacity-60 transition">
                            <svg x-show="loading" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3"/></svg>
                            <span x-text="loading ? 'Calculating…' : 'Get Shipping Rate'">Get Shipping Rate</span>
                        </button>
                        <button type="button" @click="reset()" class="h-11 px-3 text-sm font-medium text-gray-700 hover:text-gray-900">Clear all</button>
                    </div>
                </form>

                {{-- Results --}}
                <section x-ref="results" x-show="searched" x-cloak class="mt-10 scroll-mt-24" aria-live="polite">
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                        <h2 class="text-lg font-bold text-gray-900">Results <span x-text="visible.length"></span></h2>

                        <div x-show="modes.length > 1" class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                            <span class="font-semibold text-gray-800">Shipping Mode:</span>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer text-gray-700">
                                <input type="radio" value="" x-model="mode" class="h-4 w-4 text-teal-600 border-gray-300 focus:ring-teal-500"> All
                            </label>
                            <template x-for="m in modes" :key="m.value">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer text-gray-700">
                                    <input type="radio" :value="m.value" x-model="mode" class="h-4 w-4 text-teal-600 border-gray-300 focus:ring-teal-500"> <span x-text="m.label"></span>
                                </label>
                            </template>
                        </div>

                        <div x-show="results.length > 1" class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                            <span class="font-semibold text-gray-800">Sort By:</span>
                            <button type="button" @click="sortBy('cost')" class="inline-flex items-center gap-1 hover:text-teal-700" :class="sort === 'cost' ? 'text-teal-700 font-semibold' : 'text-gray-700'">
                                <span x-text="sort === 'cost' && direction === 'desc' ? 'Cost (High to Low)' : 'Cost (Low to High)'"></span>
                                <x-shop.icon name="ArrowUpDown" :size="14" />
                            </button>
                            <button type="button" @click="sortBy('time')" class="inline-flex items-center gap-1 hover:text-teal-700" :class="sort === 'time' ? 'text-teal-700 font-semibold' : 'text-gray-700'">
                                <span x-text="sort === 'time' && direction === 'desc' ? 'Delivery Time (Slow to Fast)' : 'Delivery Time (Fast to Slow)'"></span>
                                <x-shop.icon name="ArrowUpDown" :size="14" />
                            </button>
                        </div>
                    </div>

                    {{-- Empty --}}
                    <div x-show="!visible.length" class="mt-5 rounded-xl border border-dashed border-gray-200 p-8 text-center">
                        <x-shop.icon name="PackageX" :size="36" class="mx-auto text-gray-300" />
                        <p class="mt-3 font-semibold text-gray-800">No shipping rates match this parcel</p>
                        <p class="mt-1 text-sm text-gray-500">Try another category or content type, check the postal code, or add the parcel's dimensions for sea freight. You can also <a href="{{ route('contact') }}" class="text-teal-700 font-semibold hover:underline">ask us for a quote</a>.</p>
                    </div>

                    {{-- Table header (desktop) --}}
                    <div x-show="visible.length" class="hidden lg:grid grid-cols-12 gap-4 mt-5 px-5 py-3 rounded-lg bg-gray-100 text-sm font-semibold text-gray-800">
                        <div class="col-span-3">Shipping Company Details</div>
                        <div class="col-span-2">Shipping Mode</div>
                        <div class="col-span-2">Shipping Type</div>
                        <div class="col-span-2">Expected Time</div>
                        <div class="col-span-3">Amount</div>
                    </div>

                    <div class="mt-3 space-y-3">
                        <template x-for="(rate, index) in visible" :key="rate.id">
                            <article class="rounded-xl border border-gray-100 shadow-sm" :class="index === 0 && sort === 'cost' && direction === 'asc' && 'ring-1 ring-teal-200'">
                                <div class="grid grid-cols-2 lg:grid-cols-12 gap-4 items-center p-4 md:p-5">
                                    {{-- Carrier --}}
                                    <div class="col-span-2 lg:col-span-3 flex items-center gap-3 min-w-0">
                                        <template x-if="rate.carrier.logo">
                                            <img :src="rate.carrier.logo" :alt="rate.carrier.name" class="h-12 w-12 shrink-0 rounded-lg object-contain border border-gray-100 bg-white p-1">
                                        </template>
                                        <template x-if="!rate.carrier.logo">
                                            <span class="h-12 w-12 shrink-0 rounded-lg bg-teal-600 text-white text-sm font-bold flex items-center justify-center" x-text="rate.carrier.initials"></span>
                                        </template>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gray-900 truncate" x-text="rate.carrier.name"></p>
                                            <span x-show="index === 0 && sort === 'cost' && direction === 'asc' && visible.length > 1" class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-teal-50 text-teal-700 text-[11px] font-semibold">Cheapest</span>
                                        </div>
                                    </div>

                                    {{-- Mode / type / time --}}
                                    <div class="lg:col-span-2 text-sm">
                                        <span class="lg:hidden block text-xs text-gray-400">Mode</span>
                                        <span class="inline-flex items-center gap-1.5 text-teal-700 font-medium"><x-shop.icon name="Globe" :size="16" /><span x-text="rate.mode_label"></span></span>
                                    </div>
                                    <div class="lg:col-span-2 text-sm text-gray-800">
                                        <span class="lg:hidden block text-xs text-gray-400">Type</span>
                                        <span x-text="rate.type_label"></span>
                                    </div>
                                    <div class="lg:col-span-2 text-sm text-gray-800">
                                        <span class="lg:hidden block text-xs text-gray-400">Expected time</span>
                                        <span x-text="rate.transit_label || 'Ask support'"></span>
                                    </div>

                                    {{-- Amount + actions --}}
                                    <div class="col-span-2 lg:col-span-3 flex items-center justify-between gap-3">
                                        <div class="text-sm">
                                            <p class="text-lg font-bold text-teal-700" x-text="$money(rate.total)"></p>
                                            <p class="text-gray-600" x-show="rate.basis !== 'flat'">(<span x-text="$money(rate.unit_price)"></span>/ <span x-text="rate.unit_label"></span>)</p>
                                            <p class="text-gray-600" x-show="rate.basis === 'per_cbm'">Total: <span x-text="rate.units"></span> CBM</p>
                                            <p class="text-gray-600" x-show="rate.basis !== 'per_cbm'">Total: <span x-text="rate.chargeable_weight"></span> Kg</p>
                                            <p x-show="rate.content_type" class="mt-0.5 text-xs">
                                                <span class="text-teal-700 font-semibold">&#9679; <span x-text="rate.content_type?.name"></span></span>
                                                <span class="text-gray-500" x-show="rate.content_type?.description" x-text="`(${rate.content_type?.description})`"></span>
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <a :href="rate.order_url" class="inline-flex items-center h-10 px-4 rounded-lg bg-teal-600 text-white text-sm font-semibold hover:bg-teal-700 transition">Let's Order</a>
                                            <button type="button" @click="toggle(rate.id)" class="p-2 rounded-lg text-gray-600 hover:bg-gray-100" :aria-expanded="!!open[rate.id]" aria-label="Show price details">
                                                <span class="block transition-transform" :class="open[rate.id] && 'rotate-180'"><x-shop.icon name="ChevronDown" :size="18" /></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Details --}}
                                <div x-show="open[rate.id]" x-transition.opacity class="border-t border-gray-100 px-4 md:px-5 pb-5">
                                    <div class="grid md:grid-cols-2 gap-6 pt-5 md:pl-16">
                                        <div x-show="rate.slabs.length || rate.basis !== 'flat'">
                                            <h3 class="font-semibold text-gray-900" x-text="rate.basis === 'per_cbm' ? 'CBM Slot Price:' : 'Kg Slot Price:'"></h3>
                                            <dl class="mt-2 grid grid-cols-[auto_auto] justify-start gap-x-8 gap-y-1.5 text-sm">
                                                <dt class="text-gray-500">Main Price:</dt>
                                                <dd class="text-gray-800" x-text="$money(rate.base_price)"></dd>
                                                <template x-for="slab in rate.slabs" :key="slab.label">
                                                    <div class="contents">
                                                        <dt :class="slab.active ? 'text-teal-700 font-semibold' : 'text-gray-500'" x-text="`Slot (${slab.label}):`"></dt>
                                                        <dd :class="slab.active ? 'text-teal-700 font-semibold' : 'text-gray-800'" x-text="$money(slab.price)"></dd>
                                                    </div>
                                                </template>
                                            </dl>
                                        </div>

                                        <div>
                                            <h3 class="font-semibold text-gray-900">Cost Breakdown:</h3>
                                            <dl class="mt-2 grid grid-cols-[1fr_auto] gap-x-8 gap-y-1.5 text-sm max-w-sm">
                                                <dt class="text-gray-500">Actual weight</dt><dd class="text-gray-800 text-right" x-text="`${rate.actual_weight} kg`"></dd>
                                                <template x-if="rate.volumetric_weight > 0">
                                                    <div class="contents"><dt class="text-gray-500">Volumetric weight</dt><dd class="text-gray-800 text-right" x-text="`${rate.volumetric_weight} kg`"></dd></div>
                                                </template>
                                                <template x-if="rate.cbm > 0">
                                                    <div class="contents"><dt class="text-gray-500">Volume</dt><dd class="text-gray-800 text-right" x-text="`${rate.cbm} CBM`"></dd></div>
                                                </template>
                                                <dt class="text-gray-500">Chargeable</dt><dd class="text-gray-800 text-right font-medium" x-text="rate.basis === 'per_cbm' ? `${rate.units} CBM` : (rate.basis === 'flat' ? '1 shipment' : `${rate.chargeable_weight} kg`)"></dd>
                                                <dt class="text-gray-500">Freight</dt><dd class="text-gray-800 text-right" x-text="$money(rate.freight)"></dd>
                                                <template x-if="rate.surcharge > 0">
                                                    <div class="contents"><dt class="text-gray-500" x-text="`Surcharge (${rate.surcharge_percent}%)`"></dt><dd class="text-gray-800 text-right" x-text="$money(rate.surcharge)"></dd></div>
                                                </template>
                                                <template x-if="rate.handling_fee > 0">
                                                    <div class="contents"><dt class="text-gray-500">Handling fee</dt><dd class="text-gray-800 text-right" x-text="$money(rate.handling_fee)"></dd></div>
                                                </template>
                                                <template x-if="rate.min_charge_applied">
                                                    <div class="contents"><dt class="text-amber-600">Minimum charge applied</dt><dd class="text-amber-600 text-right" x-text="$money(rate.min_charge)"></dd></div>
                                                </template>
                                                <dt class="font-semibold text-gray-900 border-t border-gray-100 pt-1.5">Estimated total</dt><dd class="font-bold text-teal-700 text-right border-t border-gray-100 pt-1.5" x-text="$money(rate.total)"></dd>
                                            </dl>
                                        </div>
                                    </div>

                                    <p x-show="rate.route.origin || rate.route.destination" class="mt-5 md:pl-16 flex flex-wrap items-center gap-2 text-sm text-gray-800">
                                        <span class="font-semibold">Route:</span>
                                        <span x-text="[rate.route.origin_flag, rate.route.origin].filter(Boolean).join(' ')"></span>
                                        <x-shop.icon name="ArrowRight" :size="16" class="text-gray-400" />
                                        <span x-text="[rate.route.destination_flag, rate.route.destination].filter(Boolean).join(' ')"></span>
                                    </p>

                                    <div x-show="rate.process.title || rate.process.description || rate.process.steps.length" class="mt-5 rounded-xl bg-teal-50/70 border border-teal-100 p-4 md:p-5">
                                        <h3 x-show="rate.process.title" class="font-bold text-gray-900" x-text="rate.process.title"></h3>
                                        <p x-show="rate.process.description" class="mt-1 text-sm text-gray-700 whitespace-pre-line" x-text="rate.process.description"></p>
                                        <ol x-show="rate.process.steps.length" class="mt-4 flex flex-wrap gap-x-6 gap-y-3">
                                            <template x-for="(step, i) in rate.process.steps" :key="i">
                                                <li class="flex items-center gap-2">
                                                    <span class="h-8 w-8 shrink-0 rounded-full bg-white border border-teal-100 text-teal-700 text-xs font-bold flex items-center justify-center" x-text="i + 1"></span>
                                                    <span class="leading-tight">
                                                        <span class="block text-xs font-semibold text-gray-900" x-text="step.title"></span>
                                                        <span class="block text-[11px] text-teal-700" x-text="step.subtitle"></span>
                                                    </span>
                                                </li>
                                            </template>
                                        </ol>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    @if (filled($settings['shipping_calc_disclaimer']))
                        <p x-show="visible.length" class="mt-5 flex items-start gap-2 text-xs text-gray-500">
                            <x-shop.icon name="Info" :size="14" class="mt-0.5 shrink-0" />
                            <span>{{ $settings['shipping_calc_disclaimer'] }}</span>
                        </p>
                    @endif
                </section>
                @endunless
            </div>
        </div>
    </div>
@endsection
