<?php

namespace App\Http\Controllers\Admin;

use App\Support\Chatbot\ChatbotGate;
use App\Support\Chatbot\ChatbotSettings;
use App\Support\SystemSettings;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use function Laravel\Ai\agent;

/** Admin → Settings → Chat assistant: the storefront chat that answers visitors with Google Gemini. */
class ChatbotSettingController extends SettingsPageController
{
    protected function page(): array
    {
        return [
            'title' => 'Chat assistant',
            'subtitle' => 'Answers visitors\' questions about products, shipping and the shop, day and night. What they asked is under Customers → Chat assistant.',
            'endpoint' => '/admin/chatbot-settings',
        ];
    }

    protected function values(): array
    {
        $saved = array_filter(SystemSettings::all(), fn ($value) => $value !== null && $value !== '');

        return $saved + [
            'chatbot_enabled' => '0',
            'chatbot_retail_enabled' => '0',
            'chatbot_allow_images' => '1',
            'chatbot_daily_limit' => (string) config('chatbot.daily_limit'),
            'chatbot_per_ip_messages' => (string) config('chatbot.per_ip.messages'),
            'chatbot_per_ip_minutes' => (string) config('chatbot.per_ip.minutes'),
            'chatbot_per_ip_daily' => (string) config('chatbot.per_ip.daily'),
        ];
    }

    protected function saved(): void
    {
        SystemSettings::flush();
    }

    protected function sections(): array
    {
        $count = fn (string $label, string $key, string $help) => [$key, $label, 'number', ['required', 'integer', 'min:1', 'max:100000'], $help];
        $model = fn (string $label, string $key, string $provider, string $help) => [$key, $label, 'text', ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
            $help.' Blank: '.config("chatbot.models.{$provider}")];

        return [
            'Switch & key' => [
                ['chatbot_enabled', 'Show the chat assistant on the website', 'boolean', ['boolean'],
                    'Needs the API key. Visitors\' messages go to Google to be answered: mention that in your privacy policy.'],
                ['chatbot_gemini_api_key', 'Google Gemini API key', 'password', ['nullable', 'string', 'max:255'],
                    'From Google AI Studio: aistudio.google.com → Get API key. Stored encrypted. Leave blank to keep the saved one.'],
                ['chatbot_extra_info', 'More the assistant should know', 'textarea', ['nullable', 'string', 'max:5000'],
                    'Optional. For example: We are closed on Fridays. Bulk orders over 500 pieces get their own quote.'],
            ],
            'Chat window' => [
                ['chatbot_assistant_name', 'Assistant name', 'text', ['nullable', 'string', 'max:40'], 'Blank: '.config('chatbot.assistant_name')],
                ['chatbot_accent_color', 'Chat colour', 'text', ['nullable', 'regex:/^#([0-9a-f]{3}|[0-9a-f]{6})$/i'], 'Such as #0e7043. Blank: the shop\'s green'],
                ['chatbot_allow_images', 'Visitors may attach a photo', 'boolean', ['boolean'], 'JPG, PNG or WebP up to 4 MB. It goes to Google with the question and is not stored.'],
                ['chatbot_greeting', 'Welcome message', 'textarea', ['nullable', 'string', 'max:500'], 'Blank: '.config('chatbot.greeting')],
                ['chatbot_suggestions', 'Suggested questions (one per line, at most 4)', 'textarea', ['nullable', 'string', 'max:1000'], "Blank:\n".implode("\n", config('chatbot.suggestions'))],
                ['chatbot_custom_css', 'Custom CSS', 'textarea', ['nullable', 'string', 'max:20000'], 'Added after the chat\'s own styles, e.g. .shop-chat__header { background: #222; }'],
            ],
            'Retail shop' => [
                ['chatbot_retail_enabled', 'Show the chat assistant on the retail shop', 'boolean', ['boolean'],
                    'Same key, models, limits and photo setting as here; it only offers retail products. The retail site\'s .env needs this site\'s APP_KEY in APP_PREVIOUS_KEYS to read the key.'],
                ['chatbot_retail_assistant_name', 'Assistant name', 'text', ['nullable', 'string', 'max:40'], 'Blank: Shopping assistant'],
                ['chatbot_retail_accent_color', 'Chat colour', 'text', ['nullable', 'regex:/^#([0-9a-f]{3}|[0-9a-f]{6})$/i'], 'Such as #1155d4. Blank: the retail shop\'s blue'],
                ['chatbot_retail_greeting', 'Welcome message', 'textarea', ['nullable', 'string', 'max:500'], 'Blank: the usual welcome, in English and Bangla'],
                ['chatbot_retail_suggestions', 'Suggested questions (one per line, at most 4)', 'textarea', ['nullable', 'string', 'max:1000'], 'Blank: three usual questions'],
                ['chatbot_retail_extra_info', 'More the assistant should know', 'textarea', ['nullable', 'string', 'max:5000'], 'Only for the retail shop, e.g. pick-up times.'],
                ['chatbot_retail_custom_css', 'Custom CSS', 'textarea', ['nullable', 'string', 'max:20000'], 'Added after the chat\'s own styles on the retail shop.'],
            ],
            'Limits' => [
                $count('Messages per day, whole site', 'chatbot_daily_limit', 'The retail shop has the same limit and its own count. When reached, the chat says it is busy until midnight.'),
                $count('Messages per visitor in a short time', 'chatbot_per_ip_messages', 'Within the minutes in the next field.'),
                $count('…within this many minutes', 'chatbot_per_ip_minutes', ''),
                $count('Messages per visitor per day', 'chatbot_per_ip_daily', 'Visitors on one mobile network can share an address.'),
            ],
            'Models' => [
                $model('Model', 'chatbot_model_primary', 'gemini', 'Tried first.'),
                $model('Second model', 'chatbot_model_secondary', 'gemini_second', 'Used when the first is over its limit or fails.'),
                $model('Last model', 'chatbot_model_fallback', 'gemini_last', 'Used when both others fail.'),
            ],
        ];
    }

    protected function actions(): array
    {
        return ['Switch & key' => [['test', 'Test the key and models']], 'Models' => [['test', 'Test the key and models']]];
    }

    protected function check(array $validated): void
    {
        $removed = request()->boolean('chatbot_gemini_api_key_remove');
        if ((($validated['chatbot_enabled'] ?? false) || ($validated['chatbot_retail_enabled'] ?? false)) && blank($validated['chatbot_gemini_api_key'] ?? null) && ($removed || ChatbotSettings::apiKey() === null)) {
            throw ValidationException::withMessages(['chatbot_gemini_api_key' => 'Enter a Google Gemini API key before switching the chat assistant on.']);
        }
    }

    /** Asks every model for one word, so a wrong key or model name shows here and not in a visitor's chat. */
    protected function actionTest(): string
    {
        if (ChatbotSettings::apiKey() === null) {
            throw new \RuntimeException('Enter the API key first.');
        }
        ChatbotSettings::applyAiConfig();

        $failed = [];
        foreach (ChatbotSettings::models() as $provider => $model) {
            try {
                agent('You test a connection.')->prompt('Reply with the word OK.', provider: $provider, model: $model, timeout: 20);
            } catch (\Throwable $e) {
                $failed[] = "{$model}: ".Str::limit($e->getMessage(), 200);
            }
        }
        if ($failed) {
            throw new \RuntimeException(count($failed).' of '.count(ChatbotSettings::models()).' models did not answer. '.implode(' | ', $failed));
        }

        return 'All models answered.'.(ChatbotGate::enabled() ? '' : ' Switch the assistant on and save to show it on the website.');
    }
}
