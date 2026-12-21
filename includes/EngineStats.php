<?php

declare(strict_types=1);

namespace Searcher;

final class EngineStats
{
    private const FILE = 'engine-stats.json';

    public function __construct(private readonly Cache $cache)
    {
    }

    public static function shared(): self
    {
        return new self(Cache::shared());
    }

    public function record(string $engineId, bool $ok, ?string $error = null, int $millis = 0): void
    {
        $this->update(static function (array $stats) use ($engineId, $ok, $error, $millis): array {
            $row = $stats[$engineId] ?? ['ok' => 0, 'failed' => 0, 'last_ok' => null, 'last_failure' => null, 'last_error' => null, 'last_ms' => null];
            if ($ok) {
                $row['ok']++;
                $row['last_ok'] = time();
            } else {
                $row['failed']++;
                $row['last_failure'] = time();
                $row['last_error'] = $error !== null ? substr($error, 0, 200) : null;
            }
            $row['last_ms'] = $millis;
            $stats[$engineId] = $row;

            return $stats;
        });
    }

    public function all(): array
    {
        $raw = @file_get_contents($this->path());
        $data = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($data) ? $data : [];
    }

    private function update(callable $change): void
    {
        if (!$this->cache->writable()) {
            return;
        }
        $handle = @fopen($this->path(), 'c+');
        if ($handle === false) {
            return;
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                return;
            }
            $raw = stream_get_contents($handle);
            $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
            $data = $change(is_array($data) ? $data : []);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }

    private function path(): string
    {
        return $this->cache->dir() . DIRECTORY_SEPARATOR . self::FILE;
    }
}
