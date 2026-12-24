@extends('layouts.account')

@section('title', 'Chat')
@section('account_tab', 'chat')

@section('account_content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 flex flex-col h-[600px] overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-teal-600 text-white flex items-center justify-center font-bold">{{ mb_substr($store['manager_name'] ?: ($siteSettings['site_name'] ?? config('app.name')), 0, 1) }}</div>
            <div>
                <p class="font-bold text-gray-800">{{ $store['manager_name'] ?: ($siteSettings['site_name'] ?? config('app.name')) . ' support' }}</p>
                <p class="text-xs text-gray-400">We usually reply within a few hours</p>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto p-6 space-y-4 bg-gray-50/50" x-data x-init="$el.scrollTop = $el.scrollHeight">
            @if ($store['manager_message'])
                <div class="flex gap-3 max-w-[80%]">
                    <div class="bg-white border border-gray-100 rounded-2xl rounded-tl-sm px-4 py-3 text-sm text-gray-800">{{ $store['manager_message'] }}</div>
                </div>
            @endif

            @foreach ($messages as $message)
                @php($mine = $message->sender === 'customer')
                @if ($loop->first || ! $message->created_at->isSameDay($messages[$loop->index - 1]->created_at))
                    <div class="text-center text-2xs font-bold text-gray-400 tracking-wider uppercase">{{ $message->created_at->format('F j, Y') }}</div>
                @endif
                <div @class(['flex', 'justify-end' => $mine])>
                    <div @class(['max-w-[80%] rounded-2xl px-4 py-2.5 text-sm whitespace-pre-line', 'bg-teal-700 text-white rounded-tr-sm' => $mine, 'bg-white border border-gray-100 text-gray-800 rounded-tl-sm' => ! $mine])>
                        {{ $message->body }}
                        <span @class(['block text-2xs mt-1', 'text-teal-100' => $mine, 'text-gray-400' => ! $mine])>{{ $message->created_at->format('h:i A') }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('chat.send') }}" class="px-4 py-3 border-t border-gray-100 flex items-end gap-2">
            @csrf
            <textarea name="body" rows="1" required maxlength="2000" placeholder="Type a message…" class="flex-1 resize-none rounded-lg border border-gray-200 px-3 py-2 text-sm outline-none focus:border-teal-500"
                @keydown.enter.prevent="if (!$event.shiftKey) $el.form.requestSubmit()"></textarea>
            <button type="submit" class="h-10 px-4 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-sm font-bold">Send</button>
        </form>
    </div>
@endsection
