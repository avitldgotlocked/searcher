<?php

declare(strict_types=1);

namespace Searcher;

final class ProxyConfig
{
    public const ENV_ENABLED = 'SEARCHER_PROXY_ENABLED';
    public const ENV_PROXIES = 'SEARCHER_PROXIES';
    public const ENV_FILE = 'SEARCHER_PROXY_FILE';
    public const DEFAULT_FILE = 'config/proxies.txt';

    private const SCHEMES = ['http', 'https', 'socks4', 'socks4a', 'socks5', 'socks5h'];

    private array $urls;

    private array $secrets;

    private bool $enabled;

    private int $next = 0;

    public function __construct(bool $enabled, array $urls)
    {
        $normalized = [];
        $secrets = [];
        foreach ($urls as $url) {
            if (!is_string($url)) {
                continue;
            }
            $parsed = self::normalize($url);
            if ($parsed === null) {
                continue;
            }
            if (!in_array($parsed['url'], $normalized, true)) {
                $normalized[] = $parsed['url'];
            }
            if ($parsed['secret'] !== null && !in_array($parsed['secret'], $secrets, true)) {
                $secrets[] = $parsed['secret'];
            }
        }

        $this->urls = $normalized;
        $this->secrets = $secrets;
        $this->enabled = $enabled && $normalized !== [];
    }

    public static function disabled(): self
    {
        return new self(false, []);
    }

    public static function fromEnvironment(?string $root = null): self
    {
        $root ??= dirname(__DIR__);
        $envEnabled = self::env(self::ENV_ENABLED);
        $file = self::readFile(self::resolveFile(self::env(self::ENV_FILE), $root));
        if ($envEnabled !== '') {
            $enabled = self::isTruthy($envEnabled);
        } elseif ($file['enabled'] !== null) {
            $enabled = $file['enabled'];
        } else {
            $enabled = false;
        }

        return new self($enabled, array_merge(self::splitList(self::env(self::ENV_PROXIES)), $file['urls']));
    }

    public function active(): bool
    {
        return $this->enabled;
    }

    public function urls(): array
    {
        return $this->urls;
    }

    public function pick(): ?string
    {
        if (!$this->enabled || $this->urls === []) {
            return null;
        }

        $url = $this->urls[$this->next % count($this->urls)];
        $this->next++;

        return $url;
    }

    public function apply(array $options): array
    {
        $url = $this->pick();
        if ($url === null) {
            return $options;
        }

        $scheme = strtolower((string) (parse_url($url, PHP_URL_SCHEME) ?: 'http'));
        $options[CURLOPT_PROXY] = $url;
        $type = self::curlType($scheme);
        if ($type !== null) {
            $options[CURLOPT_PROXYTYPE] = $type;
        }
        if ($scheme === 'http' || $scheme === 'https') {
            $options[CURLOPT_HTTPPROXYTUNNEL] = true;
        }

        return $options;
    }

    public function redact(string $text): string
    {
        foreach ($this->secrets as $secret) {
            $text = str_replace($secret, '***', $text);
        }

        return $text;
    }

    public static function normalize(string $raw): ?array
    {
        $raw = trim($raw);
        if ($raw === '' || str_starts_with($raw, '#') || strlen($raw) > 512) {
            return null;
        }

        $parts = parse_url($raw);
        if (!is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        if (!in_array($scheme, self::SCHEMES, true) || $host === '') {
            return null;
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : self::defaultPort($scheme);
        if ($port < 1 || $port > 65535) {
            return null;
        }

        $user = isset($parts['user']) ? (string) $parts['user'] : '';
        $pass = isset($parts['pass']) ? (string) $parts['pass'] : '';
        $auth = '';
        $secret = null;
        if ($user !== '') {
            $auth = rawurlencode(rawurldecode($user));
            $secret = rawurldecode($user);
            if ($pass !== '') {
                $auth .= ':' . rawurlencode(rawurldecode($pass));
                $secret .= ':' . rawurldecode($pass);
            }
            $auth .= '@';
        }

        return [
            'url' => $scheme . '://' . $auth . $host . ':' . $port,
            'secret' => $secret,
        ];
    }

    public static function parseFileContents(string $contents): array
    {
        $enabled = null;
        $urls = [];
        foreach (preg_split('/\R/', $contents) ?: [] as $line) {
            $line = trim((string) $line);
            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, '//')) {
                continue;
            }
            if (preg_match('/^enabled\s*[:=]\s*(.+)$/i', $line, $match) === 1) {
                $enabled = self::isTruthy($match[1]);
                continue;
            }
            if (strcasecmp($line, 'enabled') === 0) {
                $enabled = true;
                continue;
            }
            $urls[] = $line;
        }

        return ['enabled' => $enabled, 'urls' => $urls];
    }

    private static function curlType(string $scheme): ?int
    {
        return match ($scheme) {
            'http' => CURLPROXY_HTTP,
            'https' => defined('CURLPROXY_HTTPS') ? CURLPROXY_HTTPS : CURLPROXY_HTTP,
            'socks4' => CURLPROXY_SOCKS4,
            'socks4a' => defined('CURLPROXY_SOCKS4A') ? CURLPROXY_SOCKS4A : CURLPROXY_SOCKS4,
            'socks5' => CURLPROXY_SOCKS5,
            'socks5h' => defined('CURLPROXY_SOCKS5_HOSTNAME') ? CURLPROXY_SOCKS5_HOSTNAME : CURLPROXY_SOCKS5,
            default => null,
        };
    }

    private static function defaultPort(string $scheme): int
    {
        return match ($scheme) {
            'https' => 443,
            'socks4', 'socks4a', 'socks5', 'socks5h' => 1080,
            default => 8080,
        };
    }

    private static function readFile(?string $path): array
    {
        $empty = ['enabled' => null, 'urls' => []];
        if ($path === null || !is_readable($path) || is_dir($path)) {
            return $empty;
        }

        $size = filesize($path);
        if ($size === false || $size > 65536) {
            return $empty;
        }

        $contents = file_get_contents($path);
        if (!is_string($contents)) {
            return $empty;
        }

        return self::parseFileContents($contents);
    }

    private static function resolveFile(string $path, string $root): ?string
    {
        $candidates = [];
        if ($path !== '') {
            $candidates[] = $path;
            if (!self::isAbsolutePath($path)) {
                $candidates[] = $root . DIRECTORY_SEPARATOR . $path;
            }
        } else {
            $candidates[] = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::DEFAULT_FILE);
        }

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private static function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1;
    }

    private static function splitList(string $raw): array
    {
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[\s,;]+/', $raw) ?: [];

        return array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));
    }

    private static function isTruthy(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on', 'enabled'], true);
    }

    private static function env(string $name): string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            $fallback = $_ENV[$name] ?? $_SERVER[$name] ?? '';
            $value = is_string($fallback) ? $fallback : '';
        }

        return trim($value);
    }
}
