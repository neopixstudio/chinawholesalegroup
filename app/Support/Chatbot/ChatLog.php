<?php

namespace App\Support\Chatbot;

use App\Http\Requests\ChatbotMessageRequest;
use App\Models\ChatbotMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Ai\Streaming\Events\StreamEnd;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;

/**
 * Saves one question and its answer in chatbot_messages: the question at once, the rest when the answer is complete.
 * A database problem is logged and never reaches the visitor: the chat works without its log.
 */
class ChatLog
{
    private ?ChatbotMessage $row = null;

    private float $startedAt;

    private string $answer = '';

    private array $tools = [];

    private array $errors = [];

    private ?int $inputTokens = null;

    private ?int $outputTokens = null;

    private ?string $provider = null;

    private ?string $model = null;

    public function __construct(ChatbotMessageRequest $request)
    {
        $this->startedAt = microtime(true);
        $question = trim((string) $request->validated('message'));
        $page = parse_url((string) $request->headers->get('referer'), PHP_URL_PATH); // no query: it may hold personal data

        $this->safely(function () use ($request, $question, $page) {
            $this->row = ChatbotMessage::create([
                'conversation_id' => $request->validated('conversation_id') ?? (string) Str::uuid(),
                'question' => $question === '' ? null : $question,
                'has_image' => $request->hasFile('image'),
                'status' => ChatbotMessage::PENDING,
                'language' => VisitorLanguage::guess($question),
                'page' => is_string($page) ? Str::limit(mb_scrub($page), 500, '') : null,
            ]);
        });
    }

    /** The model asked now; its answer replaces nothing, because the next model is only asked when nothing was sent. */
    public function asking(string $provider, string $model): void
    {
        $this->provider = $provider;
        $this->model = $model;
        $this->tools = [];
    }

    public function event(object $event): void
    {
        if ($event instanceof TextDelta) {
            $this->answer .= $event->delta;
        } elseif ($event instanceof ToolCall) {
            $this->tools[] = ['name' => $event->toolCall->name, 'arguments' => $event->toolCall->arguments];
        } elseif ($event instanceof StreamEnd) {
            $this->inputTokens += $event->usage->inputTokens;
            $this->outputTokens += $event->usage->outputTokens;
        }
    }

    public function error(string $message): void
    {
        $this->errors[] = $this->provider.' / '.$this->model.': '.Str::limit(mb_scrub($message), 1000);
    }

    public function finish(string $status): void
    {
        $this->safely(fn () => $this->row?->update([
            'answer' => $this->answer === '' ? null : $this->answer,
            'status' => $status,
            'provider' => $this->provider,
            'model' => $this->model,
            'tools' => $this->tools ?: null,
            'input_tokens' => $this->inputTokens,
            'output_tokens' => $this->outputTokens,
            'duration_ms' => (int) round((microtime(true) - $this->startedAt) * 1000),
            'error' => $this->errors ? implode("\n", $this->errors) : null,
        ]));
    }

    private function safely(\Closure $write): void
    {
        try {
            $write();
        } catch (\Throwable $e) {
            // Not the message: a failed query's text contains what the visitor wrote
            Log::warning('chatbot: message not saved', ['exception' => $e::class, 'code' => $e->getCode()]);
        }
    }
}
