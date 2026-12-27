<?php

namespace App\Support;

use Carbon\Carbon;

/** The dates offered and shown on the income and expense pages. */
class ReportPeriod
{
    public const ZONE = 'Africa/Nairobi';

    /** One-click date ranges in local time, as [from, to]. */
    public static function quick(): array
    {
        $today = now(self::ZONE);
        $lastMonth = $today->copy()->subMonthNoOverflow();

        return [
            'Today' => [$today->toDateString(), $today->toDateString()],
            'This week' => [$today->copy()->startOfWeek()->toDateString(), $today->copy()->endOfWeek()->toDateString()],
            'This month' => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
            'Last month' => [$lastMonth->copy()->startOfMonth()->toDateString(), $lastMonth->copy()->endOfMonth()->toDateString()],
            'This year' => [$today->copy()->startOfYear()->toDateString(), $today->copy()->endOfYear()->toDateString()],
            'All dates' => [null, null],
        ];
    }

    /** A date from the address bar, or null if it is not one. */
    public static function date($value): ?string
    {
        return is_string($value) && Carbon::hasFormat($value, 'Y-m-d') ? $value : null;
    }

    public static function day($date): string
    {
        return Carbon::parse($date)->format('M j, Y');
    }

    /** A range in words; either end can be open. */
    public static function text(?string $from, ?string $to): string
    {
        return match (true) {
            $from && $to => $from === $to ? self::day($from) : self::day($from) . ' to ' . self::day($to),
            (bool) $from => 'From ' . self::day($from),
            (bool) $to => 'Up to ' . self::day($to),
            default => 'All dates',
        };
    }

    /** A link to a report with these filters, leaving out the empty ones. */
    public static function link(string $route, array $filters): string
    {
        return route($route, array_filter($filters, fn ($value) => (string) $value !== ''));
    }
}
