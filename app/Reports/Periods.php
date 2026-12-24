<?php

namespace App\Reports;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Splits a date range into days, weeks or months for period tables and charts. */
class Periods
{
    /**
     * @param  bool  $short  Compact labels without the year, for chart axes.
     * @return Collection<string, string> period key => label, in order
     */
    public static function between(CarbonInterface $from, CarbonInterface $to, string $group, bool $short = false): Collection
    {
        $periods = collect();
        // Dates are immutable in this app, so each step reassigns $date.
        for ($date = self::start($from, $group); $date <= $to; $date = self::next($date, $group)) {
            $periods[self::key($date, $group)] = self::label($date, $group, $short);
        }

        return $periods;
    }

    public static function key(CarbonInterface $date, string $group): string
    {
        return self::start($date, $group)->format($group === 'month' ? 'Y-m' : 'Y-m-d');
    }

    private static function start(CarbonInterface $date, string $group): CarbonInterface
    {
        return match ($group) {
            'week' => $date->startOfWeek(),
            'month' => $date->startOfMonth(),
            default => $date->startOfDay(),
        };
    }

    private static function next(CarbonInterface $date, string $group): CarbonInterface
    {
        return match ($group) {
            'week' => $date->addWeek(),
            'month' => $date->addMonthNoOverflow(),
            default => $date->addDay(),
        };
    }

    private static function label(CarbonInterface $date, string $group, bool $short): string
    {
        return match ($group) {
            'week' => ($short ? '' : 'Week of ') . $date->format($short ? 'd M' : 'd M Y'),
            'month' => $date->format($short ? 'M y' : 'M Y'),
            default => $date->format($short ? 'd M' : 'd M Y'),
        };
    }
}
