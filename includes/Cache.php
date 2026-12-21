<?php

declare(strict_types=1);

namespace Searcher;

final class Cache
{
    public const ENV_DIR = 'SEARCHER_CACHE_DIR';
    public const ENV_TTL = 'SEARCHER_CACHE_TTL';
    public const DEFAULT_TTL = 300;

    private static ?self $shared = null;

    private ?bool $writable = null;

    public function __construct(private readonly string $dir)
    {
    }

    public static function shared(): self
    {
        if (self::$shared === null) {
            $dir = Env::get(self::ENV_DIR);
            if ($dir === '') {
                $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'searcher-cache';
            }
            self::$shared = new self($dir);
        }

        return self::$shared;
    }

    public static function queryTtl(): int
    {
        return Env::int(self::ENV_TTL, self::DEFAULT_TTL, 0, 86400);
    }

    public function dir(): string
    {
        return $this->dir;
    }

    public function writable(): bool
    {
        if ($this->writable === null) {
            if (!is_dir($this->dir)) {
                @mkdir($this->dir, 0700, true);
            }
            $this->writable = is_dir($this->dir) && is_writable($this->dir);
        }

        return $this->writable;
    }

    public function get(string $key, array $allowedClasses = []): mixed
    {
        $path = $this->path($key);
        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $newline = strpos($raw, "\n");
        if ($newline === false) {
            return null;
        }
        $expires = (int) substr($raw, 0, $newline);
        if ($expires < time()) {
            @unlink($path);

            return null;
        }

        $value = @unserialize(substr($raw, $newline + 1), ['allowed_classes' => $allowedClasses]);
        if ($value === false || $value instanceof \__PHP_Incomplete_Class) {
            return null;
        }

        return $value;
    }

    public function set(string $key, mixed $value, int $ttl): void
    {
        if ($ttl <= 0 || !$this->writable()) {
            return;
        }

        $path = $this->path($key);
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            return;
        }

        $tmp = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($tmp, (time() + $ttl) . "\n" . serialize($value)) === false) {
            return;
        }
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
        }

        if (random_int(1, 200) === 1) {
            $this->collectGarbage();
        }
    }

    public function delete(string $key): void
    {
        @unlink($this->path($key));
    }

    public function collectGarbage(int $limit = 500): void
    {
        $dirs = @glob($this->dir . DIRECTORY_SEPARATOR . 'c' . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [];
        $seen = 0;
        $now = time();
        foreach ($dirs as $dir) {
            foreach (@glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                if (++$seen > $limit) {
                    return;
                }
                if (str_ends_with($file, '.tmp')) {
                    if (@filemtime($file) < $now - 60) {
                        @unlink($file);
                    }
                    continue;
                }
                $handle = @fopen($file, 'rb');
                if ($handle === false) {
                    continue;
                }
                $line = fgets($handle, 32);
                fclose($handle);
                if ($line !== false && (int) $line < $now) {
                    @unlink($file);
                }
            }
        }
    }

    private function path(string $key): string
    {
        $hash = hash('sha256', $key);

        return $this->dir . DIRECTORY_SEPARATOR . 'c' . DIRECTORY_SEPARATOR . substr($hash, 0, 2) . DIRECTORY_SEPARATOR . $hash;
    }
}
