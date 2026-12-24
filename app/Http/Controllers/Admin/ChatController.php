<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** The admin side of customer chat. */
class ChatController extends Controller
{
    public function index(Request $request)
    {
        $conversations = User::whereHas('chatMessages')
            ->withMax('chatMessages', 'created_at')
            ->withCount(['chatMessages as unread' => fn ($q) => $q->where('sender', 'customer')->whereNull('read_at')])
            ->with(['chatMessages' => fn ($q) => $q->latest()->limit(1)])
            ->orderByDesc('chat_messages_max_created_at')
            ->get(['id', 'name', 'email', 'phone'])
            ->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'unread' => $user->unread,
                'last' => $user->chatMessages->first()?->only(['body', 'sender', 'created_at']),
            ]);

        if ($request->ajax() && ! $request->header('X-Inertia')) {
            return response()->json(['conversations' => $conversations]);
        }

        return Inertia::render('admin/chats/Index', ['conversations' => $conversations]);
    }

    public function show(User $user)
    {
        $user->chatMessages()->where('sender', 'customer')->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json([
            'messages' => $user->chatMessages()->oldest()->get(['id', 'sender', 'body', 'created_at']),
            'orders' => $user->orders()->latest()->limit(5)->get(['id', 'order_number', 'status', 'total_price', 'created_at']),
        ]);
    }

    public function reply(Request $request, User $user)
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $message = $user->chatMessages()->create(['sender' => 'admin', 'body' => $validated['body']]);

        return response()->json(['message' => $message->only(['id', 'sender', 'body', 'created_at'])]);
    }
}
