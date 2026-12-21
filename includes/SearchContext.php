<?php

declare(strict_types=1);

namespace Searcher;

final class SearchContext
{
    public const TIME_ANY = '';
    public const TIME_DAY = 'day';
    public const TIME_WEEK = 'week';
    public const TIME_MONTH = 'month';
    public const TIME_YEAR = 'year';

    public const TIME_RANGES = [
        self::TIME_ANY,
        self::TIME_DAY,
        self::TIME_WEEK,
        self::TIME_MONTH,
        self::TIME_YEAR,
    ];

    public const TIME_LABELS = [
        self::TIME_ANY => 'Any time',
        self::TIME_DAY => 'Past day',
        self::TIME_WEEK => 'Past week',
        self::TIME_MONTH => 'Past month',
        self::TIME_YEAR => 'Past year',
    ];

    private const TIME_SECONDS = [
        self::TIME_DAY => 86400,
        self::TIME_WEEK => 604800,
        self::TIME_MONTH => 2592000,
        self::TIME_YEAR => 31536000,
    ];

    private static string $timeRange = self::TIME_ANY;

    public static function normalizeTimeRange(mixed $value): string
    {
        $value = is_string($value) ? strtolower(trim($value)) : '';

        return in_array($value, self::TIME_RANGES, true) ? $value : self::TIME_ANY;
    }

    public static function setTimeRange(string $range): void
    {
        self::$timeRange = self::normalizeTimeRange($range);
    }

    public static function timeRange(): string
    {
        return self::$timeRange;
    }

    public static function since(?int $now = null): ?int
    {
        $seconds = self::TIME_SECONDS[self::$timeRange] ?? null;

        return $seconds === null ? null : ($now ?? time()) - $seconds;
    }
}
