<?php

// Storefront chat assistant. Everything is set in Admin → Settings → Chat assistant (App\Support\Chatbot\ChatbotSettings);
// these are the defaults used when a setting is blank.
return [
    // provider name (config/ai.php) => Gemini model, tried in this order
    'models' => [
        'gemini' => 'gemini-4-hydrogen',
        'gemini_second' => 'gemini-4-neon',
        'gemini_last' => 'gemini-3.5-flash-lite',
    ],

    // Per visitor IP: 10 messages in 10 minutes, 40 a day
    'per_ip' => ['messages' => 10, 'minutes' => 10, 'daily' => 40],
    'daily_limit' => 400, // whole site

    'message_max' => 500,
    'history_max' => 10,
    'history_content_max' => 2000,
    'image_max_kb' => 4096,

    'assistant_name' => 'Shopping assistant',
    'greeting' => 'Hi! Ask me about products, prices, shipping or how to order. আপনি বাংলাতেও লিখতে পারেন।',
    'suggestions' => ['What are your best sellers?', 'How long does shipping take?', 'How do I pay for an order?'],
];
