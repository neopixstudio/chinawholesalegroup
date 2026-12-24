{{-- Shared list + form for support tickets and complaints. Expects $type, $tickets, $orders. --}}
@php
    $isComplaint = $type === 'complaint';
    $presetOrder = request('order');
@endphp

<div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-6" x-data>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 min-h-[400px]">
        @forelse ($tickets as $ticket)
            <details class="border-b border-gray-50 py-3 group" @if ($loop->first && $ticket->reply) open @endif>
                <summary class="flex flex-wrap items-center gap-2 cursor-pointer list-none">
                    <span class="font-bold text-gray-800">{{ $ticket->subject }}</span>
                    @if ($ticket->order)<span class="font-mono text-xs text-gray-400">{{ $ticket->order->order_number }}</span>@endif
                    <span class="ml-auto text-xs text-gray-400">{{ $ticket->created_at->format('d M Y') }}</span>
                    <x-shop.status-badge :status="$ticket->status" />
                    @if ($ticket->reply)<span class="text-xs font-bold text-teal-700">Replied</span>@endif
                </summary>
                <p class="mt-2 text-sm text-gray-600 whitespace-pre-line">{{ $ticket->message }}</p>
                @if ($ticket->reply)
                    <div class="mt-3 rounded-lg bg-teal-50 border border-teal-100 p-3 text-sm text-gray-700 whitespace-pre-line"><span class="block text-xs font-bold text-teal-700 mb-1">Our reply · {{ $ticket->replied_at?->format('d M Y') }}</span>{{ $ticket->reply }}</div>
                @endif
            </details>
        @empty
            <x-shop.empty-state :icon="$isComplaint ? 'MessageSquareWarning' : 'Headset'" :message="$isComplaint ? 'No complaints. We hope it stays that way!' : 'No support tickets yet.'" />
        @endforelse
        <div class="mt-4">{{ $tickets->links('frontend.partials.pagination') }}</div>
    </div>

    <form method="POST" action="{{ route('tickets.store') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3 h-fit">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <h2 class="font-bold text-gray-800">{{ $isComplaint ? 'Submit a complaint' : 'Open a ticket' }}</h2>
        @if ($isComplaint)
            <p class="text-xs text-gray-500 leading-relaxed">Tell us here instead of on social media — we treat every complaint as a priority and get back to you quickly.</p>
        @endif
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Order {{ $isComplaint ? '' : '(optional)' }}</label>
            <select name="order" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-white" @if ($isComplaint) required @endif>
                <option value="">{{ $isComplaint ? 'Choose an order' : 'Not about an order' }}</option>
                @foreach ($orders as $order)
                    <option value="{{ $order->order_number }}" @selected(old('order', $presetOrder) === $order->order_number)>{{ $order->order_number }} · {{ $order->created_at->format('d M Y') }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Subject</label>
            <input type="text" name="subject" value="{{ old('subject') }}" required maxlength="255" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg" />
            @error('subject') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Details</label>
            <textarea name="message" rows="5" required maxlength="5000" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg">{{ old('message') }}</textarea>
            @error('message') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="w-full rounded-lg {{ $isComplaint ? 'bg-red-600 hover:bg-red-700' : 'bg-teal-700 hover:bg-teal-800' }} text-white text-sm font-bold py-2.5">{{ $isComplaint ? 'Submit complaint' : 'Send' }}</button>
    </form>
</div>
