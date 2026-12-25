<?php

namespace App\Http\Middleware;

use App\Support\Chatbot\ChatbotGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Switched off in the admin, the chat endpoint answers 404 before its rate limit and validation run. */
class EnsureChatbotEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(ChatbotGate::enabled(), 404);

        return $next($request);
    }
}
