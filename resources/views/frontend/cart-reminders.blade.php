@extends('layouts.frontend')

@section('title', 'Cart reminders')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="max-w-lg mx-auto px-4 py-16 text-center">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-8">
            @if ($off)
                <h1 class="text-xl font-bold text-gray-900 mb-2">{{ isset($saved) ? 'You are unsubscribed' : 'Cart reminders are off' }}</h1>
                <p class="text-sm text-gray-600 mb-6">We will not send you reminders about your cart. You will still get messages about your orders.</p>
            @else
                <h1 class="text-xl font-bold text-gray-900 mb-2">{{ isset($saved) ? 'Cart reminders are back on' : 'Stop cart reminders?' }}</h1>
                <p class="text-sm text-gray-600 mb-6">{{ isset($saved) ? 'We may remind you when you leave something in your cart.' : 'We will no longer remind you about items left in your cart. You will still get messages about your orders.' }}</p>
            @endif

            {{-- Posts back to the same signed address. --}}
            <form method="POST" action="{{ request()->fullUrl() }}">
                @csrf
                @if ($off)<input type="hidden" name="resume" value="1">@endif
                <button type="submit" class="{{ $off ? 'border border-gray-200 text-gray-700 hover:bg-gray-50' : 'bg-teal-700 hover:bg-teal-800 text-white' }} px-5 py-2.5 rounded-lg text-sm font-bold transition">{{ $off ? 'Turn reminders back on' : 'Unsubscribe' }}</button>
            </form>
        </div>
    </div>
@endsection
