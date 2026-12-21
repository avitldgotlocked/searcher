<?php

declare(strict_types=1);

namespace Searcher;

final class Url
{
    private const TRACKING_PARAMS = [
        'fbclid', 'gclid', 'dclid', 'gbraid', 'wbraid', 'msclkid', 'yclid', 'igshid', 'mc_cid', 'mc_eid',
        '_ga', '_gl', 'ref_src', 'ref_url', 'spm', 'share_source', 'srsltid', 'si',
    ];

    public static function unwrap(string $href): ?string
    {
        $href = html_entity_decode(trim($href), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($href === '' || str_starts_with($href, '#') || str_starts_with(strtolower($href), 'javascript:')) {
            return null;
        }

        if (self::isRedirector($href)) {
            $href = self::unwrapRedirect($href);
        }

        $href = self::safeHttp($href);
        if ($href === null) {
            return null;
        }

        $host = parse_url($href, PHP_URL_HOST);
        if (!is_string($host) || self::isInternalHost($host)) {
            return null;
        }

        return $href;
    }

    private static function isRedirector(string $href): bool
    {
        if (str_starts_with($href, '/') && !str_starts_with($href, '//')) {
            return true;
        }
        $host = parse_url(str_starts_with($href, '//') ? 'https:' . $href : $href, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return false;
        }
        $host = strtolower($host);

        return preg_match('/(^|\.)google\.[a-z.]+$/', $host) === 1
            || self::hostIs($host, ['bing.com', 'duckduckgo.com', 'yahoo.com', 'yahoo.co.jp', 'baidu.com', 'naver.com']);
    }

    private static function hostIs(string $host, array $suffixes): bool
    {
        foreach ($suffixes as $suffix) {
            if ($host === $suffix || str_ends_with($host, '.' . $suffix)) {
                return true;
            }
        }

        return false;
    }

    private static function unwrapRedirect(string $href): string
    {
        if (str_contains($href, '/url?') || str_contains($href, 'url=') || str_contains($href, '/ck/a')) {
            $query = parse_url($href, PHP_URL_QUERY);
            if (is_string($query) && $query !== '') {
                parse_str($query, $params);
                $keys = str_contains($href, '/ck/a') ? ['u', 'url', 'r', 'q'] : ['q', 'url', 'u', 'r'];
                foreach ($keys as $key) {
                    $candidate = $params[$key] ?? null;
                    if (!is_string($candidate) || $candidate === '') {
                        continue;
                    }
                    $decoded = self::decodeBingBase64($candidate);
                    if ($decoded !== null) {
                        return $decoded;
                    }
                    if (preg_match('#^https?://#i', $candidate) === 1) {
                        return $candidate;
                    }
                }
            }
        }

        if (str_contains($href, 'uddg=')) {
            $query = parse_url(str_starts_with($href, '//') ? 'https:' . $href : $href, PHP_URL_QUERY);
            if (is_string($query) && $query !== '') {
                parse_str($query, $params);
                if (!empty($params['uddg']) && is_string($params['uddg'])) {
                    return $params['uddg'];
                }
            }
        }

        if (str_contains($href, '/RU=')) {
            $start = strpos($href, '/RU=');
            $rest = substr($href, $start + 4);
            $end = strlen($rest);
            foreach (['/RK=', '/RS='] as $ending) {
                $pos = strpos($rest, $ending);
                if ($pos !== false) {
                    $end = min($end, $pos);
                }
            }
            $decoded = urldecode(substr($rest, 0, $end));
            if (preg_match('#^https?://#i', $decoded) === 1) {
                return $decoded;
            }
        }

        return $href;
    }

    public static function safeHttp(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $url = preg_replace('/[\x00-\x1F\x7F]/u', '', $url) ?? '';
        $url = trim($url);
        if ($url === '' || preg_match('/\s/u', $url) === 1) {
            return null;
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        }

        $lower = strtolower($url);
        foreach (['javascript:', 'data:', 'vbscript:', 'file:', 'blob:', 'about:', 'mailto:'] as $scheme) {
            if (str_starts_with($lower, $scheme)) {
                return null;
            }
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return null;
        }

        $host = $parts['host'] ?? null;
        if (!is_string($host) || $host === '' || str_contains($host, '\\')) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $url;
    }

    public static function normalize(string $url): string
    {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return strtolower($url);
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }
        $path = rtrim((string) ($parts['path'] ?? ''), '/');

        $kept = [];
        foreach (explode('&', (string) ($parts['query'] ?? '')) as $pair) {
            if ($pair === '') {
                continue;
            }
            $name = strtolower(rawurldecode(explode('=', $pair, 2)[0]));
            if (str_starts_with($name, 'utm_') || in_array($name, self::TRACKING_PARAMS, true)) {
                continue;
            }
            $kept[] = $pair;
        }
        sort($kept, SORT_STRING);

        return $host . $path . ($kept !== [] ? '?' . implode('&', $kept) : '');
    }

    public static function display(string $url): string
    {
        $parts = parse_url($url);
        $host = (string) ($parts['host'] ?? '');
        $path = (string) ($parts['path'] ?? '');
        if ($path === '/') {
            $path = '';
        }
        $display = $host . $path;
        if (strlen($display) > 80) {
            return substr($display, 0, 77) . '...';
        }

        return $display;
    }

    public static function isInternalHost(string $host): bool
    {
        $host = strtolower($host);
        $suffixes = [
            'bing.com',
            'bingj.com',
            'yimg.com',
            'wiby.me',
            'wiby.org',
            'mc.baidu.com',
            'duckduckgo.com',
            'duck.com',
        ];

        foreach ($suffixes as $suffix) {
            if ($host === $suffix || str_ends_with($host, '.' . $suffix)) {
                return true;
            }
        }

        return false;
    }

    private static function decodeBingBase64(string $value): ?string
    {
        if (!str_starts_with($value, 'a1')) {
            return null;
        }

        $decoded = base64_decode(strtr(substr($value, 2), '-_', '+/'), true);
        if (!is_string($decoded) || preg_match('#^https?://#i', $decoded) !== 1) {
            return null;
        }

        return $decoded;
    }
}
