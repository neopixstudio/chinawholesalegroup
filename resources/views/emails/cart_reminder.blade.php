<x-mail::message>
{!! nl2br(e($text)) !!}

**In your cart**

@foreach ($items as $item)
- {{ $item['quantity'] }} × {{ $item['title'] }}
@endforeach

<x-mail::button :url="$link">
Complete your order
</x-mail::button>

<x-mail::subcopy>
Don't want reminders about your cart? [Unsubscribe]({{ $unsubscribe }})
</x-mail::subcopy>
</x-mail::message>
