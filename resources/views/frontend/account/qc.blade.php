@extends('layouts.account')

@section('title', 'QC')
@section('account_tab', 'qc')

@section('header_actions')
    <x-shop.filter-pills :filters="['ongoing' => 'On going', 'complained' => 'Complained', 'resolved' => 'Resolved', 'passed' => 'QC Passed']" />
@endsection

@section('account_content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 min-h-[400px]">
        @forelse ($orders as $order)
            <div class="flex flex-wrap items-center gap-3 py-3 border-b border-gray-50 text-sm">
                <a href="{{ route('orders.show', $order->order_number) }}" class="font-mono font-bold text-gray-800 hover:text-teal-700">{{ $order->order_number }}</a>
                <span class="text-gray-400">{{ $order->created_at->format('d M Y') }}</span>
                <x-shop.status-badge :status="$order->status" />
                @if ($complaint = $order->complaints->first())
                    <span class="text-xs text-gray-600 truncate max-w-xs">“{{ $complaint->subject }}”</span>
                    <x-shop.status-badge :status="$complaint->status" />
                @endif
                <span class="ml-auto"><x-shop.money base :value="$order->total_price" class="font-bold" /></span>
            </div>
        @empty
            <x-shop.empty-state icon="CircleCheckBig" message="No orders in this list." />
        @endforelse
        <div class="mt-4">{{ $orders->links('frontend.partials.pagination') }}</div>
    </div>
@endsection
