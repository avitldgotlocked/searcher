<?php

declare(strict_types=1);

namespace Searcher;

final class ImageProxy
{
    public const ENV_ENABLED = 'SEARCHER_IMAGE_PROXY';
    public const ENDPOINT = '/img.php';
    public const MAX_BYTES = 8 * 1024 * 1024;
    public const MAX_REDIRECTS = 3;

    private const TYPES = [
        'image/jpeg',
        'image/jpg',
        'image/pjpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/avif',
        'image/bmp',
        'image/x-icon',
        'image/vnd.microsoft.icon',
    ];

    public static function enabled(): bool
    {
        return Env::bool(self::ENV_ENABLED, true);
    }

    public static function src(?string $url): string
    {
        $safe = Url::safeHttp($url);
        if ($safe === null) {
            return '';
        }
        if (!self::enabled()) {
            return View::e($safe);
        }

        return View::e(self::ENDPOINT . '?' . http_build_query(['u' => $safe, 's' => Secret::sign('img|' . $safe)], '', '&', PHP_QUERY_RFC3986));
    }

    public static function verify(string $url, string $signature): bool
    {
        return Secret::verify('img|' . $url, $signature);
    }

    public static function fetch(string $url): array
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $safe = Url::safeHttp($url);
            if ($safe === null) {
                return ['error' => 'Invalid image URL.', 'status' => 400];
            }

            $parts = parse_url($safe);
            $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
            $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
            $ip = self::resolvePublic($host);
            if ($ip === null) {
                return ['error' => 'Image host is not allowed.', 'status' => 403];
            }

            $result = self::request($safe, $host, $port, $ip);
            if (isset($result['redirect'])) {
                $url = self::absolute($safe, $result['redirect']);
                continue;
            }

            return $result;
        }

        return ['error' => 'Too many redirects.', 'status' => 502];
    }

    public static function isPublicIp(string $ip): bool
    {
        $flags = defined('FILTER_FLAG_GLOBAL_RANGE')
            ? FILTER_FLAG_GLOBAL_RANGE
            : FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (filter_var($ip, FILTER_VALIDATE_IP, $flags) === false) {
            return false;
        }

        $lower = strtolower($ip);
        if (str_starts_with($lower, '::ffff:') || str_starts_with($lower, '64:ff9b:') || str_starts_with($lower, '2002:')) {
            return false;
        }

        return true;
    }

    public static function resolvePublic(string $host): ?string
    {
        if ($host === '') {
            return null;
        }
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPublicIp($host) ? $host : null;
        }
        if (str_ends_with($host, '.localhost') || $host === 'localhost' || !str_contains($host, '.')) {
            return null;
        }

        $ips = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        foreach (is_array($records) ? $records : [] as $record) {
            if (isset($record['ip'])) {
                $ips[] = (string) $record['ip'];
            } elseif (isset($record['ipv6'])) {
                $ips[] = (string) $record['ipv6'];
            }
        }
        if ($ips === []) {
            $ips = @gethostbynamel($host) ?: [];
        }
        if ($ips === []) {
            return null;
        }

        foreach ($ips as $ip) {
            if (!self::isPublicIp($ip)) {
                return null;
            }
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                return $ip;
            }
        }

        return $ips[0];
    }

    private static function request(string $url, string $host, int $port, string $ip): array
    {
        $handle = curl_init($url);
        if ($handle === false) {
            return ['error' => 'Image request failed.', 'status' => 502];
        }

        $pinned = str_contains($ip, ':') ? '[' . $ip . ']' : $ip;
        $type = '';
        $location = null;
        $tooLarge = false;
        $body = '';

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_RESOLVE => [$host . ':' . $port . ':' . $pinned],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CAINFO => \Composer\CaBundle\CaBundle::getSystemCaRootBundlePath(),
            CURLOPT_HTTPHEADER => [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                'Accept: image/avif,image/webp,image/png,image/*;q=0.8,*/*;q=0.5',
                'Accept-Language: en-US,en;q=0.9',
            ],
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$type, &$location): int {
                $pos = strpos($line, ':');
                if ($pos !== false) {
                    $name = strtolower(trim(substr($line, 0, $pos)));
                    $value = trim(substr($line, $pos + 1));
                    if ($name === 'content-type') {
                        $type = strtolower(trim(explode(';', $value)[0]));
                    } elseif ($name === 'location') {
                        $location = $value;
                    }
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body, &$tooLarge): int {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                    $tooLarge = true;

                    return 0;
                }
                $body .= $chunk;

                return strlen($chunk);
            },
        ]);

        curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $errno = curl_errno($handle);

        if ($tooLarge) {
            return ['error' => 'Image is too large.', 'status' => 413];
        }
        if ($status >= 300 && $status < 400 && is_string($location) && $location !== '') {
            return ['redirect' => $location];
        }
        if ($errno !== 0 || $status !== 200) {
            return ['error' => 'Image could not be loaded.', 'status' => 502];
        }
        if (!in_array($type, self::TYPES, true)) {
            $sniffed = self::sniff($body);
            if ($sniffed === null) {
                return ['error' => 'Not an image.', 'status' => 415];
            }
            $type = $sniffed;
        }

        return ['type' => $type === 'image/jpg' || $type === 'image/pjpeg' ? 'image/jpeg' : $type, 'body' => $body];
    }

    private static function sniff(string $body): ?string
    {
        return match (true) {
            str_starts_with($body, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($body, "\x89PNG\r\n\x1A\n") => 'image/png',
            str_starts_with($body, 'GIF87a'), str_starts_with($body, 'GIF89a') => 'image/gif',
            str_starts_with($body, 'RIFF') && substr($body, 8, 4) === 'WEBP' => 'image/webp',
            substr($body, 4, 8) === 'ftypavif' => 'image/avif',
            default => null,
        };
    }

    private static function absolute(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location) === 1) {
            return $location;
        }
        $parts = parse_url($base);
        $origin = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if (str_starts_with($location, '//')) {
            return ($parts['scheme'] ?? 'https') . ':' . $location;
        }
        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }
        $path = (string) ($parts['path'] ?? '/');
        $dir = substr($path, 0, (int) strrpos($path, '/') + 1);

        return $origin . ($dir !== '' ? $dir : '/') . $location;
    }
}
