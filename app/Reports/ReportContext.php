<?php

namespace App\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** The date range, grouping and filters a report is run with. */
class ReportContext
{
    public const GROUPS = ['day' => 'Day', 'week' => 'Week', 'month' => 'Month'];

    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public string $group,
        public array $filters = [],
    ) {}

    public static function fromRequest(Request $request, Report $report): static
    {
        $from = self::date($request->input('from'))?->startOfDay() ?? CarbonImmutable::now()->subDays(29)->startOfDay();
        $to = self::date($request->input('to'))?->endOfDay() ?? CarbonImmutable::now()->endOfDay();
        if ($report::$asOf) {
            $from = $to->startOfDay();
        } elseif ($from > $to) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        $group = array_key_exists($request->input('group'), self::GROUPS) ? $request->input('group') : self::autoGroup($from, $to);

        $filters = [];
        foreach ($report->filters() as $name => [$label, $options]) {
            $value = $request->input($name);
            if ($value !== null && $value !== '' && array_key_exists($value, $options)) {
                $filters[$name] = $value;
            }
        }

        return new static($from, $to, $group, $filters);
    }

    public function filter(string $name): ?string
    {
        return $this->filters[$name] ?? null;
    }

    public function range(): array
    {
        return [$this->from, $this->to];
    }

    /**
     * The equal period before this one, and what to call it. Calendar ranges are
     * compared like for like (1–14 Dec with 1–14 Nov, a year with the year before);
     * any other range with the same number of days just before it.
     *
     * @return array{0: static, 1: string}
     */
    public function previous(): array
    {
        $days = (int) $this->from->diffInDays($this->to->startOfDay()) + 1;
        $months = ($this->to->year - $this->from->year) * 12 + $this->to->month - $this->from->month + 1;
        $toMonthEnd = $this->to->isLastOfMonth();

        // How many months back to compare with, or null to count in days.
        $back = match (true) {
            $days === 1 || $this->from->day !== 1 => null,
            $months === 1 => 1,
            $this->from->month === 1 && $months <= 12 => 12,
            $toMonthEnd => $months,
            default => null,
        };

        if ($back) {
            $from = $this->from->subMonthsNoOverflow($back);
            $to = $this->to->subMonthsNoOverflow($back);
            $to = $toMonthEnd ? $to->endOfMonth() : $to;
        } else {
            $from = $this->from->subDays($days);
            $to = $this->from->subDay()->endOfDay();
        }

        $name = match (true) {
            $back === 1 => 'previous month',
            $back === 12 => 'previous year',
            $back !== null => "previous {$back} months",
            $days === 1 => 'previous day',
            default => "previous {$days} days",
        };

        return [new static($from, $to, $this->group, $this->filters), $name];
    }

    /** Days for short ranges, weeks up to six months, months beyond. */
    private static function autoGroup(CarbonImmutable $from, CarbonImmutable $to): string
    {
        $days = $from->diffInDays($to);

        return $days <= 62 ? 'day' : ($days <= 183 ? 'week' : 'month');
    }

    private static function date(?string $value): ?CarbonImmutable
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return CarbonImmutable::createFromFormat('Y-m-d', $value) ?: null;
    }
}
