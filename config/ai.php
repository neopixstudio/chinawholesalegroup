<?php

// Providers of the AI SDK (laravel/ai). Only the storefront chat assistant uses it. The key is entered in
// Admin → Settings → Chat assistant (App\Support\Chatbot\ChatbotSettings::applyAiConfig); nothing is needed in .env.
$gemini = [
    'driver' => 'gemini',
    'key' => null,
    'url' => 'https://generativelanguage.googleapis.com/v1beta/',
];

return [
    'default' => 'gemini',

    // One Gemini account, three entries: the assistant goes from one model to the next when one is over its limit or down.
    'providers' => [
        'gemini' => $gemini,
        'gemini_second' => $gemini,
        'gemini_last' => $gemini,
    ],
];
