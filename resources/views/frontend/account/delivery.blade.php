@extends('layouts.account')

@section('title', 'Delivery')
@section('account_tab', 'delivery')

@section('account_content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 min-h-[400px]">
        @if ($orders->isEmpty())
            <x-shop.empty-state icon="Truck" message="Orders appear here once they are on their way." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-800 font-bold">
                            <th class="py-3 px-3">Order</th>
                            <th class="py-3 px-3">Shipping</th>
                            <th class="py-3 px-3">Courier</th>
                            <th class="py-3 px-3">Tracking number</th>
                            <th class="py-3 px-3">Stage</th>
                            <th class="py-3 px-3">Estimated delivery</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-b border-gray-50">
                                <td class="py-3 px-3"><a href="{{ route('orders.show', $order->order_number) }}" class="font-mono font-bold text-teal-700 hover:underline">{{ $order->order_number }}</a></td>
                                <td class="py-3 px-3">{{ $order->shipping_label }}</td>
                                <td class="py-3 px-3">{{ $order->courier_name ?: '—' }}</td>
                                <td class="py-3 px-3 font-mono text-xs">{{ $order->tracking_number ?: '—' }}</td>
                                <td class="py-3 px-3"><x-shop.status-badge :status="$order->status === 'delivered' ? 'delivered' : ($order->tracking_status ?: $order->status)" /></td>
                                <td class="py-3 px-3">{{ $order->status === 'delivered' ? 'Delivered' : ($order->estimated_delivery ?: '—') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $orders->links('frontend.partials.pagination') }}</div>
        @endif
    </div>
@endsection
