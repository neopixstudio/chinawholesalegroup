<?php

namespace App\Support\Chatbot;

use App\Models\ChatbotMessage;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Admin → Customers → Chat assistant: the saved conversations and their figures for a period and filters.
 * Days are the shop's days (app.shop_timezone); the database keeps UTC.
 */
class ChatReport
{
    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    /** @param array{from?: string, to?: string, status?: string, language?: string, search?: string, shop?: string} $filters validated */
    public function __construct(private readonly array $filters)
    {
        $zone = config('app.shop_timezone');
        $to = CarbonImmutable::parse($filters['to'] ?? 'now', $zone)->endOfDay();
        $from = isset($filters['from']) ? CarbonImmutable::parse($filters['from'], $zone)->startOfDay() : $to->subDays(29)->startOfDay();
        $this->to = $to;
        $this->from = $from->greaterThan($to) ? $to->startOfDay() : $from;
    }

    /**
     * The messages in the period that match the filters
     *
     * @return Builder<ChatbotMessage>
     */
    public function messages(): Builder
    {
        $words = trim($this->filters['search'] ?? '');

        return ChatbotMessage::query()
            ->whereBetween('created_at', [$this->from->utc(), $this->to->utc()])
            ->when($this->filters['shop'] ?? null, fn ($q, $shop) => $q->where('shop', $shop))
            ->when($this->filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($this->filters['language'] ?? null, fn ($q, $language) => $language === 'other' ? $q->whereNull('language') : $q->where('language', $language))
            ->when($words !== '', fn ($q) => $q->where(fn ($q) => $q->where('question', 'like', "%{$words}%")->orWhere('answer', 'like', "%{$words}%")));
    }

    /** Conversations with at least one matching message, latest first, each summed up from all of its messages */
    public function conversations(int $perPage = 25): LengthAwarePaginator
    {
        $page = $this->messages()->toBase()->select('conversation_id', DB::raw('MAX(id) as last_id'))
            ->groupBy('conversation_id')->orderByDesc('last_id')->paginate($perPage)->withQueryString();
        $messages = ChatbotMessage::whereIn('conversation_id', $page->pluck('conversation_id'))->orderBy('id')
            ->get(['id', 'conversation_id', 'shop', 'question', 'status', 'language', 'page', 'created_at'])->groupBy('conversation_id');

        return $page->through(function ($row) use ($messages) {
            $all = $messages[$row->conversation_id];

            return [
                'id' => $row->conversation_id,
                'shop' => $all->first()->shop,
                'question' => $all->first()->question,
                'count' => $all->count(),
                'language' => $all->pluck('language')->filter()->first(),
                'page' => $all->first()->page,
                'problems' => $all->pluck('status')->unique()->reject(fn ($status) => $status === ChatbotMessage::ANSWERED)->values(),
                'last_at' => $all->last()->created_at?->toIso8601String(),
            ];
        });
    }

    /** @return array<string, int> */
    public function totals(): array
    {
        $count = fn (string ...$statuses) => "SUM(CASE WHEN status IN ('".implode("','", $statuses)."') THEN 1 ELSE 0 END)";
        $row = $this->messages()->toBase()->selectRaw(
            'COUNT(*) as messages, COUNT(DISTINCT conversation_id) as conversations, '
            .$count(ChatbotMessage::ANSWERED).' as answered, '
            .$count(ChatbotMessage::FAILED, ChatbotMessage::INTERRUPTED).' as broken, '
            .$count(ChatbotMessage::DAILY_LIMIT).' as capped, '
            ."AVG(CASE WHEN status = '".ChatbotMessage::ANSWERED."' THEN duration_ms END) as duration_ms,
             SUM(input_tokens) as input_tokens, SUM(output_tokens) as output_tokens")->first();

        return array_map(intval(...), (array) $row);
    }

    /** @return list<array{label: string, value: int}> questions per day, for longer periods per week or month */
    public function timeline(): array
    {
        $days = (int) $this->from->diffInDays($this->to) + 1;
        $unit = $days <= 62 ? 'day' : ($days <= 370 ? 'week' : 'month');

        $points = [];
        for ($at = $this->from->startOf($unit); $at->lessThanOrEqualTo($this->to); $at = $at->add(1, $unit)) {
            $points[$at->toDateString()] = 0;
        }
        // Counted per UTC hour in the database ("2026-12-25 14"), then put on the shop's day
        $hours = $this->messages()->toBase()->selectRaw('SUBSTR(created_at, 1, 13) as hour, COUNT(*) as n')->groupBy('hour')->pluck('n', 'hour');
        foreach ($hours as $hour => $n) {
            $key = CarbonImmutable::parse("{$hour}:00:00", 'UTC')->setTimezone(config('app.shop_timezone'))->startOf($unit)->toDateString();
            $points[$key] = ($points[$key] ?? 0) + (int) $n;
        }

        return collect($points)->map(fn ($n, $date) => ['label' => CarbonImmutable::parse($date)->format($unit === 'month' ? 'M Y' : 'j M'), 'value' => $n])->values()->all();
    }

    /** @return list<array{label: string, count: int}> the questions asked most often (upper/lower case does not matter) */
    public function topQuestions(int $limit = 8): array
    {
        return $this->top('SUBSTR(question, 1, 200)', 'question', $limit);
    }

    /** @return list<array{label: string, count: int}> the pages visitors asked from */
    public function topPages(int $limit = 8): array
    {
        return $this->top('page', 'page', $limit);
    }

    /** @return list<array{label: string, count: int}> */
    private function top(string $expression, string $column, int $limit): array
    {
        return $this->messages()->toBase()->whereNotNull($column)
            ->selectRaw("MIN({$expression}) as label, COUNT(*) as n")->groupByRaw("LOWER({$expression})")
            ->orderByDesc('n')->orderBy('label')->limit($limit)->get()
            ->map(fn ($row) => ['label' => (string) $row->label, 'count' => (int) $row->n])->all();
    }
}
