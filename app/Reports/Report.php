<?php

namespace App\Reports;

use App\Models\Order;

/**
 * One report in the Reports module. build() returns plain arrays that the
 * admin/reports/Show page renders and ReportExport turns into CSV, Excel and PDF files:
 *
 *   summary: [tile(), ...]
 *   chart:   ['title', 'format', 'points' => [['label', 'value', 'note'], ...]] or null
 *   tables:  [['title', 'columns' => [['key', 'label', 'format'], ...], 'rows' => [[key => value], ...]], ...]
 *
 * Formats: text, number, money, percent, badge, date.
 */
abstract class Report
{
    public static string $slug;

    public static string $title;

    public static string $description = '';

    /** Whether the report is limited to a date range. */
    public static bool $dateRange = true;

    /** Whether the report is a position on one day, so only an end date applies. */
    public static bool $asOf = false;

    /** Whether the report has period rows that can be grouped by day/week/month. */
    public static bool $groupable = false;

    /** Select filters, as name => [label, [value => label]]. */
    public function filters(): array
    {
        return [];
    }

    abstract public function build(ReportContext $context): array;

    /**
     * build(), with each summary figure compared to the equal period before.
     * Reports without a period come back as they are, with comparison null.
     */
    public function compared(ReportContext $context): array
    {
        $data = $this->build($context);
        $data['comparison'] = null;

        if (! static::$dateRange || static::$asOf) {
            return $data;
        }

        [$before, $name] = $context->previous();
        $previous = collect($this->build($before)['summary'])->keyBy('compareAs');

        $data['summary'] = array_map(function ($tile) use ($previous) {
            $match = $tile['format'] === 'text' || ! $tile['compareAs'] ? null : $previous->get($tile['compareAs']);

            // An unknown figure (null) has nothing to be compared with.
            return isset($match['value'], $tile['value']) ? [...$tile, 'previous' => $match['value'], ...self::change($tile['value'], $match['value'], $tile['format'])] : $tile;
        }, $data['summary']);

        $data['comparison'] = ['name' => $name, 'from' => $before->from->toDateString(), 'to' => $before->to->toDateString()];

        return $data;
    }

    /**
     * Rates change by points. A percentage needs a positive figure to start
     * from; growth from nothing, or from a loss, is given as an amount.
     */
    private static function change(float $now, float $before, string $format): array
    {
        return match (true) {
            $format === 'percent' => ['change' => round($now - $before, 1), 'changeFormat' => 'points'],
            $before > 0 => ['change' => round(($now - $before) / $before * 100, 1), 'changeFormat' => 'percent'],
            default => ['change' => round($now - $before, 2), 'changeFormat' => $format],
        };
    }

    public function meta(): array
    {
        return [
            'slug' => static::$slug,
            'title' => static::$title,
            'description' => static::$description,
            'dateRange' => static::$dateRange,
            'asOf' => static::$asOf,
            'groupable' => static::$groupable,
            'filters' => collect($this->filters())->map(fn ($filter, $name) => [
                'name' => $name,
                'label' => $filter[0],
                'options' => collect($filter[1])->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values(),
            ])->values(),
        ];
    }

    /**
     * $compareAs matches the tile with the previous period's: its label unless
     * given, false for figures that do not depend on the period.
     */
    protected static function tile(string $label, mixed $value, string $format = 'number', string|false|null $compareAs = null): array
    {
        return ['label' => $label, 'value' => $value, 'format' => $format, 'compareAs' => $compareAs ?? $label];
    }

    protected static function column(string $key, string $label, string $format = 'text'): array
    {
        return ['key' => $key, 'label' => $label, 'format' => $format];
    }

    protected static function percent(float $part, float $whole): float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : 0;
    }

    /** What the customer has paid so far, based on the order's payment status. */
    protected static function collected(Order $order): float
    {
        return $order->collectedAmount();
    }
}
