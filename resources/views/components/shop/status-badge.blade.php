@props(['status'])

@php
    $color = match ($status) {
        'delivered', 'paid', 'completed', 'resolved', 'approved', 'refunded' => 'bg-green-50 text-green-700 border-green-200',
        'pending', 'partially_paid', 'requested', 'open', 'processing', 'confirmed', 'packed' => 'bg-amber-50 text-amber-700 border-amber-200',
        'shipped', 'in_transit', 'handed_to_courier' => 'bg-blue-50 text-blue-700 border-blue-200',
        'cancelled', 'rto', 'unpaid', 'rejected', 'failed' => 'bg-red-50 text-red-600 border-red-200',
        default => 'bg-gray-50 text-gray-600 border-gray-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-block px-2 py-0.5 rounded border text-xs font-bold capitalize whitespace-nowrap {$color}"]) }}>{{ $status === 'rto' ? 'Returned' : str_replace('_', ' ', $status) }}</span>
