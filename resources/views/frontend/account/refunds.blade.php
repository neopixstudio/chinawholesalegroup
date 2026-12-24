@extends('layouts.account')

@section('title', 'Refunds')
@section('account_tab', 'refunds')

@section('account_content')
    <div class="grid grid-cols-1 lg:grid-cols-[1fr_360px] gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 min-h-[300px]">
            <h2 class="font-bold text-gray-800 mb-2">Returns &amp; refunds</h2>
            @forelse ($returns as $order)
                <div class="py-3 border-b border-gray-50 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('orders.show', $order->order_number) }}" class="font-mono font-bold text-gray-800 hover:text-teal-700">{{ $order->order_number }}</a>
                        <x-shop.status-badge :status="$order->return_status" />
                        <span class="ml-auto"><x-shop.money base :value="$order->total_price" class="font-bold" /></span>
                    </div>
                    @if ($order->return_reason)<p class="text-xs text-gray-500 mt-1">Reason: {{ $order->return_reason }}</p>@endif
                    @if ($order->return_notes)<p class="text-xs text-teal-700 mt-1">Our note: {{ $order->return_notes }}</p>@endif
                </div>
            @empty
                <x-shop.empty-state icon="Banknote" message="No return or refund requests." />
            @endforelse
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 h-fit">
            <h2 class="font-bold text-gray-800 mb-1">Request a return</h2>
            <p class="text-xs text-gray-500 mb-3">Delivered orders can be returned. Tell us what went wrong and we'll arrange a refund or replacement.</p>
            @if ($returnable->isEmpty())
                <p class="text-sm text-gray-400">You have no delivered orders to return.</p>
            @else
                <form method="POST" x-data="{ order: @js($returnable->first()->order_number) }" :action="`{{ url('/orders') }}/${order}/return`" class="space-y-3">
                    @csrf
                    <select x-model="order" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-white">
                        @foreach ($returnable as $order)
                            <option value="{{ $order->order_number }}">{{ $order->order_number }} · {{ $order->created_at->format('d M Y') }}</option>
                        @endforeach
                    </select>
                    <textarea name="reason" rows="4" required placeholder="What's wrong with the order?" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg"></textarea>
                    @error('reason') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                    <button type="submit" class="w-full rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold py-2.5">Request return</button>
                </form>
            @endif
        </div>
    </div>
@endsection
