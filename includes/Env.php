<?php

declare(strict_types=1);

namespace Searcher;

final class Env
{
    public static function get(string $name): string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            $fallback = $_ENV[$name] ?? $_SERVER[$name] ?? '';
            $value = is_string($fallback) ? $fallback : '';
        }

        return trim($value);
    }

    public static function int(string $name, int $default, int $min = 0, int $max = PHP_INT_MAX): int
    {
        $value = self::get($name);
        if ($value === '' || preg_match('/^-?\d+$/', $value) !== 1) {
            return $default;
        }

        return max($min, min($max, (int) $value));
    }

    public static function bool(string $name, bool $default): bool
    {
        $value = strtolower(self::get($name));
        if ($value === '') {
            return $default;
        }

        return in_array($value, ['1', 'true', 'yes', 'on', 'enabled'], true);
    }
}
