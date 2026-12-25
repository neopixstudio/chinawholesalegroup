<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotMessage;
use App\Support\Chatbot\ChatbotGate;
use App\Support\Chatbot\ChatbotSettings;
use App\Support\Chatbot\ChatReport;
use App\Support\Chatbot\VisitorLanguage;
use App\Support\CsvExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin → Customers → Chat assistant: what visitors asked and what it answered, with figures, export and delete. */
class ChatbotConversationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $report = new ChatReport($filters);

        return Inertia::render('admin/chatbot/Index', [
            'filters' => ['from' => $report->from->toDateString(), 'to' => $report->to->toDateString()] + $filters,
            'filtered' => $filters !== [],
            'statuses' => ChatbotMessage::STATUSES,
            'languages' => VisitorLanguage::LANGUAGES,
            'shops' => ChatbotMessage::SHOPS,
            'enabled' => ChatbotGate::enabled() || ChatbotGate::retailEnabled(),
            'today' => ['count' => ChatbotGate::todayCount(), 'limit' => ChatbotSettings::dailyLimit(), 'retail' => ChatbotGate::retailEnabled() ? ChatbotGate::retailTodayCount() : null],
            'conversations' => $report->conversations(),
            'totals' => $report->totals(),
            'timeline' => $report->timeline(),
            'topQuestions' => $report->topQuestions(),
            'topPages' => $report->topPages(),
        ]);
    }

    public function show(string $conversation): Response
    {
        $messages = ChatbotMessage::where('conversation_id', $conversation)->orderBy('id')->get();
        abort_if($messages->isEmpty(), 404);

        return Inertia::render('admin/chatbot/Show', [
            'conversation' => $conversation,
            'shop' => ChatbotMessage::SHOPS[$messages->first()->shop] ?? $messages->first()->shop,
            'statuses' => ChatbotMessage::STATUSES,
            'messages' => $messages->map->only(['id', 'question', 'has_image', 'answer', 'status', 'page', 'model', 'tools',
                'input_tokens', 'output_tokens', 'duration_ms', 'error', 'created_at']),
        ]);
    }

    /** One conversation (from its page) or the ticked ones (from the list), for good */
    public function destroy(Request $request): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:100'], 'ids.*' => ['uuid']])['ids'];
        ChatbotMessage::whereIn('conversation_id', $ids)->delete();

        return redirect()->route('admin.chatbot.index');
    }

    /** The messages of the list's period and filters, for Excel */
    public function export(Request $request): StreamedResponse
    {
        $report = new ChatReport($this->filters($request));
        $rows = (function () use ($report) {
            yield ['Time', 'Shop', 'Conversation', 'Question', 'Image', 'Answer', 'Status', 'Language', 'Page', 'Model', 'Looked up',
                'Input tokens', 'Output tokens', 'Duration (ms)', 'Error'];
            foreach ($report->messages()->lazyById(500) as $m) {
                yield [
                    $m->created_at?->timezone(config('app.shop_timezone'))->format('Y-m-d H:i:s'), $m->shop, $m->conversation_id, $m->question, $m->has_image ? 'yes' : 'no',
                    $m->answer, $m->status, $m->language, $m->page, $m->model, collect($m->tools)->pluck('name')->implode(', '),
                    $m->input_tokens, $m->output_tokens, $m->duration_ms, $m->error,
                ];
            }
        })();

        return CsvExport::download("chat-assistant-{$report->from->toDateString()}-{$report->to->toDateString()}.csv", $rows);
    }

    /**
     * The filters in the address; one that makes no sense is left out (never an error page)
     *
     * @return array<string, string>
     */
    private function filters(Request $request): array
    {
        $rules = [
            'from' => ['date_format:Y-m-d'], 'to' => ['date_format:Y-m-d'],
            'shop' => ['in:'.implode(',', array_keys(ChatbotMessage::SHOPS))],
            'status' => ['in:'.implode(',', array_keys(ChatbotMessage::STATUSES))],
            'language' => ['in:other,'.implode(',', VisitorLanguage::LANGUAGES)],
            'search' => ['string', 'max:200'],
        ];

        return array_filter($request->only(array_keys($rules)),
            fn ($value, $key) => is_string($value) && $value !== '' && Validator::make([$key => $value], [$key => $rules[$key]])->passes(), ARRAY_FILTER_USE_BOTH);
    }
}
