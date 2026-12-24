@extends('layouts.account')

@section('title', 'Payments')
@section('account_tab', 'payments')

@section('account_content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 min-h-[400px]">
        @if ($payments->isEmpty())
            <x-shop.empty-state icon="Wallet" message="No payments yet. Payments you submit from an order page appear here." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-800 font-bold">
                            <th class="py-3 px-3">Date</th>
                            <th class="py-3 px-3">Order</th>
                            <th class="py-3 px-3 text-right">Amount</th>
                            <th class="py-3 px-3">Method</th>
                            <th class="py-3 px-3">Transaction ID</th>
                            <th class="py-3 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr class="border-b border-gray-50">
                                <td class="py-3 px-3 text-gray-500 whitespace-nowrap">{{ $payment->paidAtLocal()?->format('d M Y') }}</td>
                                <td class="py-3 px-3">
                                    @if ($payment->order)
                                        <a href="{{ route('orders.show', $payment->order->order_number) }}" class="font-mono font-bold text-teal-700 hover:underline">{{ $payment->order->order_number }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right font-bold">{{ $payment->type === 'refund' ? '−' : '' }}<x-shop.money base :value="$payment->amount" /></td>
                                <td class="py-3 px-3">{{ $methods[$payment->payment_channel] ?? $payment->payment_channel }}</td>
                                <td class="py-3 px-3 font-mono text-xs">{{ $payment->transaction_id ?: '—' }}</td>
                                <td class="py-3 px-3"><x-shop.status-badge :status="$payment->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $payments->links('frontend.partials.pagination') }}</div>
        @endif
    </div>
@endsection
