@extends($guest ? 'layouts.guest-order' : 'layouts.account')

@section('title', 'Order ' . $order->order_number)
@section('account_tab', 'orders')
@section('back_url', '/orders')

@php
    $due = $order->dueAmount();
    $advanceDue = max(0, round((float) $order->pay_now_amount - $order->collectedAmount(), 2));
    $canPay = ! $order->isVoid() && $order->payment_status !== 'paid' && $due > 0;
    $steps = ['order_placed' => 'Order placed', 'processing' => 'Processing', 'in_transit' => 'In transit', 'customs' => 'Customs', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered'];
    if ($order->shipping_method === 'local' && $order->tracking_status !== 'customs') {
        unset($steps['customs']);
    }
    $currentStep = array_search($order->status === 'delivered' ? 'delivered' : ($order->tracking_status ?: 'order_placed'), array_keys($steps));
    $methods = $paymentMethods->keyBy('code');
@endphp

@section('account_content')
    @if ($guest)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-gray-700" x-data="{ copied: false }">
            <p><span class="font-bold">Save this page's link.</span> You ordered without an account, so this private link is how you come back to pay and follow your order. Anyone with the link can see it.</p>
            <button type="button" class="mt-2 font-bold text-teal-700 underline" @click="navigator.clipboard.writeText(@js($order->guestUrl())).then(() => copied = true)" x-text="copied ? 'Link copied' : 'Copy link'">Copy link</button>
            @foreach ($order->checkoutSiblings() as $sibling)
                <p class="mt-2">Your {{ $sibling->shipping_label }} items are a separate order: <a href="{{ $sibling->guestUrl() }}" class="font-bold text-teal-700 underline">{{ $sibling->order_number }}</a></p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_360px] gap-6">
        <div class="space-y-6">
            {{-- Status --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    <span class="font-mono font-bold text-gray-900">{{ $order->order_number }}</span>
                    <span class="text-xs text-gray-400">placed {{ $order->created_at->format('d M Y, h:i A') }}</span>
                    <span class="ml-auto flex gap-1"><x-shop.status-badge :status="$order->status" /><x-shop.status-badge :status="$order->payment_status" /></span>
                </div>

                @if ($order->status === 'cancelled')
                    <p class="text-sm text-red-600 font-medium">This order was cancelled.</p>
                @elseif ($order->status === 'rto')
                    <p class="text-sm text-red-600 font-medium">This parcel could not be delivered and was returned to us.</p>
                @else
                    <ol class="grid grid-cols-3 md:grid-cols-6 gap-2">
                        @foreach ($steps as $key => $label)
                            <li class="text-center">
                                <div @class(['h-1.5 rounded-full mb-1.5', 'bg-teal-500' => $loop->index <= $currentStep, 'bg-gray-100' => $loop->index > $currentStep])></div>
                                <span @class(['text-xs font-semibold', 'text-teal-700' => $loop->index <= $currentStep, 'text-gray-400' => $loop->index > $currentStep])>{{ $label }}</span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($order->tracking_number || $order->courier_name || $order->estimated_delivery)
                        <div class="mt-4 grid sm:grid-cols-3 gap-3 text-sm">
                            @if ($order->courier_name)<div><span class="block text-xs text-gray-400">Courier</span><span class="font-bold text-gray-800">{{ $order->courier_name }}</span></div>@endif
                            @if ($order->tracking_number)<div><span class="block text-xs text-gray-400">Tracking number</span><span class="font-mono font-bold text-gray-800">{{ $order->tracking_number }}</span></div>@endif
                            @if ($order->estimated_delivery)<div><span class="block text-xs text-gray-400">Estimated delivery</span><span class="font-bold text-gray-800">{{ $order->estimated_delivery }}</span></div>@endif
                        </div>
                    @endif
                    @if ($order->tracking_notes)
                        <p class="mt-3 text-xs text-gray-500 bg-gray-50 rounded p-2">{{ $order->tracking_notes }}</p>
                    @endif
                @endif
            </div>

            {{-- Items --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h2 class="font-bold text-gray-800 mb-3">Items · {{ $order->shipping_method === 'local' ? 'local delivery' : "shipped by {$order->shipping_method}" }}</h2>
                @foreach ($order->items as $item)
                    <div class="flex items-center gap-3 py-3 border-t border-gray-50">
                        <img src="{{ $item->product?->primary_image_url ?: asset('images/placeholder.svg') }}" alt="" class="w-14 h-14 rounded-lg object-cover bg-gray-100" />
                        <div class="flex-1 min-w-0">
                            @if ($item->product?->trashed())
                                <span class="text-sm font-bold text-gray-800 line-clamp-2">{{ $item->product->title }}</span>
                            @elseif ($item->product)
                                <a href="{{ route('product.show', $item->product) }}" class="text-sm font-bold text-gray-800 hover:text-teal-700 line-clamp-2">{{ $item->product->title }}</a>
                            @else
                                <span class="text-sm font-bold text-gray-500">Deleted product</span>
                            @endif
                            @if ($item->variant)<span class="text-xs text-gray-500">{{ $item->variant->name }}</span>@endif
                            @if ($item->options)<span class="block text-xs text-gray-500">{{ \App\Support\ProductOptions::describe($item->options) }}</span>@endif
                        </div>
                        <div class="text-right text-sm">
                            <div class="text-xs text-gray-500">{{ $item->quantity }} × <x-shop.money base :value="$item->unit_price" /></div>
                            <x-shop.money base :value="$item->subtotal" class="font-bold text-gray-900" />
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Delivery --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-sm">
                <h2 class="font-bold text-gray-800 mb-2">Delivery address</h2>
                <p class="text-gray-700">{{ $order->customer_name }} · {{ $order->customer_phone }}@if ($order->emergency_phone) · {{ $order->emergency_phone }}@endif</p>
                <p class="text-gray-500">{{ $order->shipping_address }}@if ($order->city), {{ $order->city }}@endif @if ($order->district), {{ $order->district }}@endif</p>
                @if ($order->notes)<p class="mt-2 text-xs text-gray-500">Note: {{ $order->notes }}</p>@endif
            </div>
        </div>

        <div class="space-y-6">
            {{-- Totals --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-sm space-y-2">
                <h2 class="font-bold text-gray-800 mb-1">Payment summary</h2>
                @if ((float) $order->subtotal > 0)
                    <div class="flex justify-between"><span class="text-gray-600">Products</span><x-shop.money base :value="$order->subtotal" /></div>
                @endif
                @if ((float) $order->offer_discount > 0)<div class="flex justify-between"><span class="text-gray-600">Store offer</span><span class="text-green-600">- <x-shop.money base :value="$order->offer_discount" /></span></div>@endif
                @if ((float) $order->coupon_discount > 0)<div class="flex justify-between"><span class="text-gray-600">Coupon {{ $order->coupon_code }}</span><span class="text-green-600">- <x-shop.money base :value="$order->coupon_discount" /></span></div>@endif
                @if ((float) $order->manual_discount > 0)<div class="flex justify-between"><span class="text-gray-600">Discount</span><span class="text-green-600">- <x-shop.money base :value="$order->manual_discount" /></span></div>@endif
                @if ((float) $order->points_discount > 0)<div class="flex justify-between"><span class="text-gray-600">{{ number_format($order->points_used) }} points</span><span class="text-green-600">- <x-shop.money base :value="$order->points_discount" /></span></div>@endif
                @if ((float) $order->tax_total > 0)<div class="flex justify-between"><span class="text-gray-600">Tax{{ $order->tax_included ? ' (included)' : '' }}</span><x-shop.money base :value="$order->tax_total" /></div>@endif
                @if ((float) $order->delivery_fee > 0)<div class="flex justify-between"><span class="text-gray-600">Local delivery</span><x-shop.money base :value="$order->delivery_fee" /></div>@endif
                @if ($order->free_shipping)<div class="flex justify-between"><span class="text-gray-600">Delivery</span><span class="text-green-600">Free</span></div>@endif
                <div class="flex justify-between border-t border-gray-100 pt-2 text-base font-black text-gray-900"><span>Total</span><x-shop.money base :value="$order->total_price" /></div>
                <div class="flex justify-between"><span class="text-gray-600">Advance</span><x-shop.money base :value="$order->pay_now_amount" /></div>
                <div class="flex justify-between text-green-700 font-bold"><span>Paid</span><x-shop.money base :value="$order->collectedAmount()" /></div>
                <div class="flex justify-between text-red-600 font-bold"><span>Due</span><x-shop.money base :value="$due" /></div>
                <p class="text-xs text-gray-400">International shipping is charged by weight when the parcel arrives.</p>
            </div>

            {{-- Pay --}}
            @if ($canPay)
                <form id="pay" method="POST" action="{{ $guest ? $order->guestUrl('orders.guest.pay') : route('orders.pay', $order->order_number) }}" class="bg-white rounded-xl border-2 border-teal-100 shadow-sm p-5 space-y-3 scroll-mt-24"
                    x-data="{ method: @js(old('payment_method', $order->payment_method)) }">
                    @csrf
                    <h2 class="font-bold text-gray-800">{{ $order->collectedAmount() > 0 ? 'Make a payment' : 'Pay the advance' }}</h2>
                    <select name="payment_method" x-model="method" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-white" required>
                        @foreach ($paymentMethods as $method)
                            <option value="{{ $method->code }}">{{ $method->name }}</option>
                        @endforeach
                    </select>
                    @foreach ($paymentMethods as $method)
                        @if ($method->account_number || $method->instructions)
                            <div x-show="method === @js($method->code)" x-cloak class="rounded-lg bg-gray-50 p-3 text-xs text-gray-600 whitespace-pre-line">@if ($method->account_number)<span class="font-bold text-gray-800">Send to: {{ $method->account_number }}</span>
@endif{{ $method->instructions }}</div>
                        @endif
                    @endforeach
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Amount paid ({{ trim(\App\Support\Money::format(0, true), '0') }})</label>
                        <input type="number" name="amount" step="0.01" min="1" max="{{ $due }}" value="{{ old('amount', $advanceDue > 0 ? $advanceDue : $due) }}" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg" required />
                        @error('amount') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Transaction ID</label>
                        <input type="text" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="e.g. 8N7A6B5C4D" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg" required />
                        @error('transaction_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold py-2.5">Submit payment</button>
                    <p class="text-xs text-gray-400">We confirm payments manually, usually within a few hours.</p>
                </form>
            @endif

            {{-- Payment history --}}
            @if ($order->payments->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                    <h2 class="font-bold text-gray-800 mb-2">Payments</h2>
                    @foreach ($order->payments as $payment)
                        <div class="flex items-center justify-between gap-2 py-2 border-t border-gray-50 text-sm">
                            <div>
                                <span class="font-bold text-gray-800">{{ $payment->type === 'refund' ? '−' : '' }}<x-shop.money base :value="$payment->amount" /></span>
                                <span class="block text-xs text-gray-400">{{ $methods[$payment->payment_channel]->name ?? $payment->payment_channel }} · {{ $payment->transaction_id ?: '—' }}</span>
                            </div>
                            <x-shop.status-badge :status="$payment->status" />
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- After-sales --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-2 text-sm">
                <h2 class="font-bold text-gray-800">Need help?</h2>
                @if (! $guest && $order->status === 'delivered' && in_array($order->return_status, [null, 'none']))
                    <form method="POST" action="{{ route('orders.return', $order->order_number) }}" x-data="{ open: false }">
                        @csrf
                        <button type="button" @click="open = !open" class="font-bold text-teal-700 hover:underline">Request a return</button>
                        <div x-show="open" x-cloak class="mt-2 space-y-2">
                            <textarea name="reason" rows="3" required placeholder="What's wrong with the order?" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg"></textarea>
                            <button type="submit" class="rounded-lg bg-gray-900 text-white text-xs font-bold px-3 py-2">Send request</button>
                        </div>
                    </form>
                @elseif (! in_array($order->return_status, [null, 'none']))
                    <p>Return: <x-shop.status-badge :status="$order->return_status" /></p>
                @endif
                @if ($guest)
                    <a href="{{ route('contact') }}" class="block font-bold text-teal-700 hover:underline">Contact us about this order</a>
                @else
                <a href="{{ route('complain', ['order' => $order->order_number]) }}" class="block font-bold text-teal-700 hover:underline">Report a problem with this order</a>
                <a href="{{ route('chat') }}" class="block font-bold text-teal-700 hover:underline">Chat with us</a>
                @endif
            </div>
        </div>
    </div>
@endsection
