<?php

namespace App\Http\Controllers\Frontend;

use App\Ai\Agents\ShopAssistant;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChatbotMessageRequest;
use App\Models\ChatbotMessage;
use App\Models\User;
use App\Support\Chatbot\ChatbotGate;
use App\Support\Chatbot\ChatbotSettings;
use App\Support\Chatbot\ChatLog;
use App\Support\Chatbot\VisitorLanguage;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Files\File;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Streaming\Events\TextDelta;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The storefront chat assistant's endpoint. Streams the answer as server-sent events:
 *   data: {"type":"text","text":"…"}   (pieces of the answer)
 *   data: {"type":"busy","text":"…"}   (daily cap reached, or every model failed)
 *   data: [DONE]
 * Failures never surface as errors: the SDK throws inside the stream after headers are sent, so they are caught
 * here, and the next model is tried while nothing has been sent yet.
 */
class ChatbotController extends Controller
{
    public function message(ChatbotMessageRequest $request): StreamedResponse
    {
        ChatbotSettings::applyAiConfig();
        $log = new ChatLog($request);
        if (! ChatbotGate::take()) {
            $log->finish(ChatbotMessage::DAILY_LIMIT);

            return $this->events(fn () => yield $this->busy());
        }

        $history = array_map(fn (array $turn) => new Message($turn['role'], $turn['content']), array_values($request->validated('history') ?? []));
        $image = $request->file('image');
        $message = trim((string) $request->validated('message')) ?: 'Do you have something like this?';
        // Read once into memory (the upload is never stored); the type the server detected, not the browser's claim
        $attachments = $image ? [Image::fromUpload($image, $image->getMimeType())] : [];
        $customer = $request->user();

        return $this->events(function () use ($history, $message, $attachments, $customer, $log) {
            // An answer may look things up several times: PHP's usual 30 seconds would cut it off without a word
            set_time_limit(120);
            ignore_user_abort(true); // the visitor may leave the page mid-answer: it is still saved
            $answered = false;

            // Each model in turn, on any failure before the first word: the SDK's own failover only covers
            // rate limits and outages, not a retired or misspelled model (404) or a bad request (400).
            foreach (ChatbotSettings::models() as $provider => $model) {
                $log->asking($provider, $model);
                try {
                    foreach ($this->streamFrom($history, $message, $provider, $model, $attachments, $customer) as $event) {
                        $log->event($event);
                        if ($event instanceof TextDelta && $event->delta !== '') {
                            $answered = true;
                            yield ['type' => 'text', 'text' => $event->delta];
                        }
                    }

                    if ($answered) {
                        $log->finish(ChatbotMessage::ANSWERED);

                        return;
                    }
                    $log->error('empty answer');
                    Log::warning('chatbot: empty answer', ['provider' => $provider, 'model' => $model]);
                } catch (\Throwable $e) {
                    $log->error($e::class.': '.$e->getMessage());
                    Log::warning('chatbot: answer failed', ['provider' => $provider, 'model' => $model,
                        'exception' => $e::class, 'message' => $e->getMessage()]);

                    if ($answered) { // failed mid-answer: the visitor's partial answer is replaced by the busy text
                        $log->finish(ChatbotMessage::INTERRUPTED);
                        yield $this->busy();

                        return;
                    }
                }
            }

            ChatbotGate::giveBack(); // no answer at all: does not count against the day
            $log->finish(ChatbotMessage::FAILED);
            yield $this->busy();
        });
    }

    /** @return array{type: string, text: string} */
    private function busy(): array
    {
        return ['type' => 'busy', 'text' => 'The chat is busy right now. You can browse all products here: '.route('products').' or write to us: '.route('contact')];
    }

    private function events(\Closure $events): StreamedResponse
    {
        return response()->stream(function () use ($events) {
            foreach ($events() as $event) {
                yield 'data: '.json_encode($event)."\n\n";
            }

            yield "data: [DONE]\n\n";
        }, headers: [
            'Cache-Control' => 'no-cache, no-transform',
            'Content-Type' => 'text/event-stream',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * One model's answer as stream events (a new agent each time: withMessages() is used up by one prompt).
     *
     * @param  list<Message>  $history
     * @param  list<File>  $attachments
     * @return iterable<object>
     */
    protected function streamFrom(array $history, string $message, string $provider, string $model, array $attachments = [], ?User $customer = null): iterable
    {
        return (new ShopAssistant(VisitorLanguage::guess($message), $customer))->withMessages($history)
            ->stream($message, $attachments, provider: $provider, model: $model);
    }
}
