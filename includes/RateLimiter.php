<?php

declare(strict_types=1);

namespace Searcher;

final class RateLimiter
{
    public const SEARCH = 'search';
    public const SUGGEST = 'suggest';
    public const IMAGES = 'images';

    private const LIMITS = [
        self::SEARCH => ['SEARCHER_RATE_LIMIT_SEARCH', 30],
        self::SUGGEST => ['SEARCHER_RATE_LIMIT_SUGGEST', 120],
        self::IMAGES => ['SEARCHER_RATE_LIMIT_IMAGES', 600],
    ];

    public function __construct(
        private readonly Cache $cache,
        private readonly int $window = 60,
    ) {
    }

    public static function limitFor(string $bucket): int
    {
        [$env, $default] = self::LIMITS[$bucket] ?? ['', 0];

        return $env === '' ? 0 : Env::int($env, $default, 0, 1000000);
    }

    public function allow(string $bucket, string $ip, ?int $limit = null, ?int $now = null): bool
    {
        $limit ??= self::limitFor($bucket);
        $failOpen = $bucket !== self::IMAGES;
        if ($limit <= 0 || ($ip === '' && $failOpen)) {
            return true;
        }
        if (!$this->cache->writable() || !Secret::available()) {
            return $failOpen;
        }

        $now ??= time();
        $dir = $this->cache->dir() . DIRECTORY_SEPARATOR . 'rl';
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            return $failOpen;
        }

        $path = $dir . DIRECTORY_SEPARATOR . Secret::sign($bucket . '|' . self::network($ip), 40);
        $handle = @fopen($path, 'c+');
        if ($handle === false) {
            return $failOpen;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return $failOpen;
            }
            $raw = stream_get_contents($handle);
            [$start, $count] = array_map('intval', explode(' ', is_string($raw) && $raw !== '' ? $raw : '0 0') + [0, 0]);
            if ($now - $start >= $this->window) {
                $start = $now;
                $count = 0;
            }
            $count++;
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, $start . ' ' . $count);
            fflush($handle);
            flock($handle, LOCK_UN);

            if (random_int(1, 500) === 1) {
                $this->collectGarbage($dir, $now);
            }

            return $count <= $limit;
        } finally {
            fclose($handle);
        }
    }

    public function slot(string $bucket, int $slots, float $waitSeconds): mixed
    {
        $dir = $this->cache->dir() . DIRECTORY_SEPARATOR . 'slots';
        if (!$this->cache->writable() || (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir))) {
            return null;
        }

        $deadline = microtime(true) + $waitSeconds;
        do {
            for ($index = 0; $index < $slots; $index++) {
                $handle = @fopen($dir . DIRECTORY_SEPARATOR . $bucket . '-' . $index, 'c');
                if ($handle === false) {
                    continue;
                }
                if (flock($handle, LOCK_EX | LOCK_NB)) {
                    return $handle;
                }
                fclose($handle);
            }
            usleep(50000);
        } while (microtime(true) < $deadline);

        return null;
    }

    public static function network(string $ip): string
    {
        $packed = @inet_pton($ip);

        return $packed !== false && strlen($packed) === 16 ? bin2hex(substr($packed, 0, 8)) : $ip;
    }

    public static function reject(bool $json = false): never
    {
        http_response_code(429);
        header('Retry-After: 60');
        header('Cache-Control: no-store');
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo '[]';
        } else {
            header('Content-Type: text/plain; charset=utf-8');
            echo "Too many requests. Please wait a minute and try again.\n";
        }
        exit;
    }

    private function collectGarbage(string $dir, int $now): void
    {
        foreach (@glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (@filemtime($file) < $now - 2 * $this->window) {
                @unlink($file);
            }
        }
    }
}
