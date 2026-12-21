<?php

declare(strict_types=1);

namespace Searcher;

final class Secret
{
    public const ENV = 'SEARCHER_SECRET';

    private static ?string $key = null;

    public static function key(): string
    {
        if (self::$key !== null) {
            return self::$key;
        }

        $fromEnv = Env::get(self::ENV);
        if ($fromEnv !== '') {
            return self::$key = hash('sha256', 'searcher|' . $fromEnv, true);
        }

        $cache = Cache::shared();
        $path = $cache->dir() . DIRECTORY_SEPARATOR . 'secret.key';
        $stored = @file_get_contents($path);
        if (is_string($stored) && strlen($stored) === 32) {
            return self::$key = $stored;
        }

        if ($cache->writable()) {
            $fresh = random_bytes(32);
            $handle = @fopen($path, 'x');
            if ($handle !== false) {
                fwrite($handle, $fresh);
                fclose($handle);
                @chmod($path, 0600);

                return self::$key = $fresh;
            }
            $stored = @file_get_contents($path);
            if (is_string($stored) && strlen($stored) === 32) {
                return self::$key = $stored;
            }
        }

        return self::$key = hash('sha256', 'searcher-fallback|' . __DIR__ . '|' . php_uname('n'), true);
    }

    public static function sign(string $value, int $length = 32): string
    {
        return substr(hash_hmac('sha256', $value, self::key()), 0, $length);
    }

    public static function verify(string $value, string $signature, int $length = 32): bool
    {
        return strlen($signature) === $length && hash_equals(self::sign($value, $length), $signature);
    }
}
