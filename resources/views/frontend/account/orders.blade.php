@extends('layouts.account')

@section('title', 'Orders')
@section('account_tab', 'orders')

@section('header_actions')
    <form method="GET" class="flex items-center gap-2 w-full md:w-auto">
        <select name="status" onchange="this.form.submit()" aria-label="Filter by status" class="md:w-44 bg-white border border-gray-200 text-gray-700 text-sm rounded-lg px-3 py-2 focus:outline-none focus:border-teal-600">
            <option value="">All statuses</option>
            @foreach (array_replace(\App\Models\Order::STATUSES, ['rto' => 'Returned']) as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Order ID" aria-label="Order ID" class="w-full md:w-40 bg-white border border-gray-200 text-gray-800 text-sm rounded-lg px-3 py-2 focus:outline-none focus:border-teal-600" />
        <button type="submit" class="bg-teal-700 hover:bg-teal-800 text-white px-4 py-2 rounded-lg text-sm font-bold transition">Search</button>
    </form>
@endsection

@section('account_content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 min-h-[400px]">
        @if ($orders->isEmpty())
            <x-shop.empty-state icon="ShoppingBag" message="No orders found.">
                <a href="{{ route('products') }}" class="mt-3 text-sm font-bold text-teal-700 hover:underline">Browse products</a>
            </x-shop.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-800 font-bold">
                            <th class="py-3 px-3">Order ID</th>
                            <th class="py-3 px-3">Product</th>
                            <th class="py-3 px-3 text-right">Total</th>
                            <th class="py-3 px-3 text-right">Paid</th>
                            <th class="py-3 px-3 text-right">Due</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php($first = $order->items->first())
                            <tr class="border-b border-gray-50 align-middle">
                                <td class="py-3 px-3">
                                    <div class="font-mono font-bold text-gray-800">{{ $order->order_number }}</div>
                                    <div class="text-xs text-gray-400">{{ $order->created_at->format('d M Y') }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2 max-w-xs">
                                        <img src="{{ $first?->product?->primary_image_url ?: asset('images/placeholder.svg') }}" alt="" class="w-10 h-10 rounded object-cover bg-gray-100 shrink-0" />
                                        <span class="truncate text-gray-700">{{ $first?->product?->title ?? 'Deleted product' }}@if ($order->items->count() > 1) <span class="text-gray-400">+{{ $order->items->count() - 1 }} more</span>@endif</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-right font-bold"><x-shop.money base :value="$order->total_price" /></td>
                                <td class="py-3 px-3 text-right text-green-700"><x-shop.money base :value="$order->collectedAmount()" /></td>
                                <td class="py-3 px-3 text-right text-red-600"><x-shop.money base :value="$order->dueAmount()" /></td>
                                <td class="py-3 px-3 space-y-1">
                                    <x-shop.status-badge :status="$order->status" />
                                    <x-shop.status-badge :status="$order->payment_status" />
                                </td>
                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                    <a href="{{ route('orders.show', $order->order_number) }}" class="px-3 py-1.5 text-xs font-bold rounded-lg border border-gray-200 text-gray-700 hover:border-teal-500 hover:text-teal-700">View</a>
                                    @if (! $order->isVoid() && $order->payment_status !== 'paid')
                                        <a href="{{ route('orders.show', $order->order_number) }}#pay" class="ml-1 px-3 py-1.5 text-xs font-bold rounded-lg bg-teal-700 text-white hover:bg-teal-800">Pay</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $orders->links('frontend.partials.pagination') }}</div>
        @endif
    </div>
@endsection
