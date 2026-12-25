<?php

declare(strict_types=1);

namespace Searcher;

final class Cache
{
    public const ENV_DIR = 'SEARCHER_CACHE_DIR';
    public const ENV_TTL = 'SEARCHER_CACHE_TTL';
    public const DEFAULT_TTL = 600;

    private const VERSION = '2';
    private const CIPHER = 'aes-256-gcm';
    private const IV_BYTES = 12;
    private const TAG_BYTES = 16;
    private const MAX_ENTRY_BYTES = 1048576;
    private const MAX_ENTRIES = 4000;
    private const CLEANUP_ODDS = 100;

    private static ?self $shared = null;

    private ?bool $writable = null;

    public function __construct(private readonly string $dir)
    {
    }

    public static function shared(): self
    {
        if (self::$shared === null) {
            $dir = rtrim(Env::get(self::ENV_DIR), '/\\');
            if ($dir === '') {
                $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR
                    . 'searcher-' . substr(hash('sha256', dirname(__DIR__)), 0, 12);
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
        return $this->writable ??= $this->prepare();
    }

    public function get(string $key, array $allowedClasses = []): mixed
    {
        $slot = $this->slot($key);
        if ($slot === null || !is_file($slot['path'])) {
            return null;
        }
        $raw = @file_get_contents($slot['path'], false, null, 0, self::MAX_ENTRY_BYTES + 1);
        $newline = is_string($raw) ? strpos($raw, "\n") : false;
        if ($newline === false || strlen($raw) <= $newline + 1 + self::IV_BYTES + self::TAG_BYTES) {
            return null;
        }

        $expires = substr($raw, 0, $newline);
        if ((int) $expires <= time()) {
            @unlink($slot['path']);

            return null;
        }

        $plain = openssl_decrypt(
            substr($raw, $newline + 1 + self::IV_BYTES + self::TAG_BYTES),
            self::CIPHER,
            $slot['key'],
            OPENSSL_RAW_DATA,
            substr($raw, $newline + 1, self::IV_BYTES),
            substr($raw, $newline + 1 + self::IV_BYTES, self::TAG_BYTES),
            $expires,
        );
        if (!is_string($plain)) {
            return null;
        }

        $value = @unserialize($plain, ['allowed_classes' => $allowedClasses]);

        return $value === false || $value instanceof \__PHP_Incomplete_Class ? null : $value;
    }

    public function set(string $key, mixed $value, int $ttl): void
    {
        $slot = $ttl > 0 ? $this->slot($key) : null;
        if ($slot === null) {
            return;
        }
        $dir = dirname($slot['path']);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            return;
        }

        $expires = (string) (time() + $ttl);
        $iv = random_bytes(self::IV_BYTES);
        $tag = '';
        $body = openssl_encrypt(serialize($value), self::CIPHER, $slot['key'], OPENSSL_RAW_DATA, $iv, $tag, $expires, self::TAG_BYTES);
        if (!is_string($body)) {
            return;
        }
        $entry = $expires . "\n" . $iv . $tag . $body;
        if (strlen($entry) > self::MAX_ENTRY_BYTES) {
            return;
        }

        $temporary = $slot['path'] . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (@file_put_contents($temporary, $entry) !== strlen($entry) || !@rename($temporary, $slot['path'])) {
            @unlink($temporary);
        }

        if (random_int(1, self::CLEANUP_ODDS) === 1) {
            $this->collectGarbage();
        }
    }

    public function delete(string $key): void
    {
        $slot = $this->slot($key);
        if ($slot !== null) {
            @unlink($slot['path']);
        }
    }

    public function collectGarbage(int $maxEntries = self::MAX_ENTRIES): void
    {
        $now = time();
        $alive = [];
        foreach (@glob($this->dir . DIRECTORY_SEPARATOR . 'c' . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [] as $dir) {
            foreach (@glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                $modified = (int) @filemtime($file);
                if (str_ends_with($file, '.tmp')) {
                    if ($modified < $now - 60) {
                        @unlink($file);
                    }
                    continue;
                }
                $handle = @fopen($file, 'rb');
                if ($handle === false) {
                    continue;
                }
                $expires = (int) fgets($handle, 32);
                fclose($handle);
                if ($expires <= $now) {
                    @unlink($file);
                    continue;
                }
                $alive[$file] = $modified;
            }
        }

        if (count($alive) > $maxEntries) {
            asort($alive);
            foreach (array_slice(array_keys($alive), 0, count($alive) - $maxEntries) as $file) {
                @unlink($file);
            }
        }
    }

    private function prepare(): bool
    {
        if (!is_dir($this->dir) && !@mkdir($this->dir, 0700, true) && !is_dir($this->dir)) {
            error_log('Searcher: cannot create cache directory ' . $this->dir);

            return false;
        }
        $foreign = function_exists('posix_geteuid') && @fileowner($this->dir) !== posix_geteuid();
        if (is_link($this->dir) || !is_writable($this->dir) || ($foreign && Env::get(self::ENV_DIR) === '')) {
            error_log('Searcher: cache directory is not usable: ' . $this->dir);

            return false;
        }

        return true;
    }

    private function slot(string $key): ?array
    {
        if (!function_exists('openssl_encrypt') || !$this->writable()) {
            return null;
        }
        $nameKey = Secret::derive('cache-name');
        $dataKey = Secret::derive('cache-data');
        if ($nameKey === null || $dataKey === null) {
            return null;
        }

        $id = self::VERSION . '|' . $key;
        $name = hash_hmac('sha256', $id, $nameKey);

        return [
            'path' => $this->dir . DIRECTORY_SEPARATOR . 'c' . DIRECTORY_SEPARATOR . substr($name, 0, 2) . DIRECTORY_SEPARATOR . $name,
            'key' => hash_hmac('sha256', $id, $dataKey, true),
        ];
    }
}
