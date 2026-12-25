<?php

declare(strict_types=1);

namespace Searcher;

final class Secret
{
    public const ENV = 'SEARCHER_SECRET';

    private const FILE = 'secret.key';
    private const BYTES = 32;

    private static ?string $key = null;

    public static function available(): bool
    {
        return self::key() !== '';
    }

    public static function derive(string $purpose): ?string
    {
        $key = self::key();

        return $key === '' ? null : hash_hmac('sha256', 'searcher:' . $purpose, $key, true);
    }

    public static function sign(string $value, int $length = 32): string
    {
        $key = self::key();

        return $key === '' ? '' : substr(hash_hmac('sha256', $value, $key), 0, $length);
    }

    private static function key(): string
    {
        return self::$key ??= self::load();
    }

    private static function load(): string
    {
        $configured = Env::get(self::ENV);
        if ($configured !== '') {
            return hash('sha256', 'searcher|' . $configured, true);
        }

        $cache = Cache::shared();
        if (!$cache->writable()) {
            return '';
        }
        $path = $cache->dir() . DIRECTORY_SEPARATOR . self::FILE;
        $handle = @fopen($path, 'c+b');
        if ($handle === false) {
            return '';
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return '';
            }
            $stored = (string) stream_get_contents($handle);
            if (strlen($stored) === self::BYTES) {
                return $stored;
            }
            $fresh = random_bytes(self::BYTES);
            ftruncate($handle, 0);
            rewind($handle);
            if (fwrite($handle, $fresh) !== self::BYTES || !fflush($handle)) {
                ftruncate($handle, 0);

                return '';
            }
            @chmod($path, 0600);

            return $fresh;
        } finally {
            fclose($handle);
        }
    }
}
