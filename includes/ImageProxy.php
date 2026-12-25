<?php

declare(strict_types=1);

namespace Searcher;

use Composer\CaBundle\CaBundle;

final class ImageProxy
{
    public const ENV_ENABLED = 'SEARCHER_IMAGE_PROXY';
    public const MAX_BYTES = 10485760;

    private const PATH = '/img.php';
    private const WINDOW_SECONDS = 21600;
    private const MAX_URL_LENGTH = 2048;
    private const MAX_REDIRECTS = 3;
    private const TOTAL_SECONDS = 12.0;
    private const CONNECT_SECONDS = 4;
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private const BLOCKED_NETWORKS = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '192.88.99.0/24',
        '192.168.0.0/16',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',
        '240.0.0.0/4',
    ];

    private const PUBLIC_IPV6 = '2000::/3';

    private const BLOCKED_IPV6 = [
        '2001::/23',
        '2001:db8::/32',
        '2002::/16',
        '3fff::/20',
    ];

    public function __construct(private readonly ProxyConfig $proxies)
    {
    }

    public static function enabled(): bool
    {
        return Env::bool(self::ENV_ENABLED, true);
    }

    public static function link(string $url, ?int $now = null): string
    {
        $key = Secret::derive('image-proxy');
        if ($key === null || strlen($url) > self::MAX_URL_LENGTH) {
            return '';
        }

        $expires = (intdiv($now ?? time(), self::WINDOW_SECONDS) + 2) * self::WINDOW_SECONDS;

        return self::PATH . '?' . http_build_query([
            'u' => self::encode($url),
            'e' => $expires,
            's' => self::signature($url, $expires, $key),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public static function verify(mixed $encoded, mixed $expires, mixed $signature, ?int $now = null): ?string
    {
        if (!is_string($encoded) || !is_string($expires) || !is_string($signature)) {
            return null;
        }
        if (strlen($encoded) > self::MAX_URL_LENGTH * 2 || strlen($expires) > 12 || !ctype_digit($expires)) {
            return null;
        }

        $url = base64_decode(strtr($encoded, '-_', '+/'), true);
        $key = Secret::derive('image-proxy');
        if (!is_string($url) || $url === '' || $key === null) {
            return null;
        }
        if (!hash_equals(self::signature($url, (int) $expires, $key), $signature)) {
            return null;
        }

        return (int) $expires > ($now ?? time()) ? $url : null;
    }

    public function fetch(string $url): ?array
    {
        $deadline = microtime(true) + self::TOTAL_SECONDS;
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $target = self::target($url);
            if ($target === null) {
                return null;
            }
            $response = $this->request($target, $deadline - microtime(true));
            if ($response === null) {
                return null;
            }
            if ($response['redirect'] !== '') {
                $url = $response['redirect'];
                continue;
            }

            $type = $response['status'] === 200 ? self::imageType($response['body']) : null;

            return $type === null ? null : ['type' => $type, 'body' => $response['body']];
        }

        return null;
    }

    public static function target(string $url): ?array
    {
        if (strlen($url) > self::MAX_URL_LENGTH || Url::safeHttp($url) !== $url) {
            return null;
        }
        $parts = parse_url($url);
        $host = trim((string) ($parts['host'] ?? ''), '[]');
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        if ($host === '' || $port !== ($scheme === 'https' ? 443 : 80)) {
            return null;
        }

        $addresses = self::resolve($host);
        if ($addresses === []) {
            return null;
        }
        foreach ($addresses as $address) {
            if (!self::isPublicAddress($address)) {
                return null;
            }
        }

        return ['url' => $url, 'port' => $port, 'address' => $addresses[0]];
    }

    public static function isPublicAddress(string $address): bool
    {
        $packed = @inet_pton($address);
        if ($packed === false) {
            return false;
        }
        if (strlen($packed) === 4) {
            return !self::inAny($packed, self::BLOCKED_NETWORKS);
        }

        return self::inAny($packed, [self::PUBLIC_IPV6]) && !self::inAny($packed, self::BLOCKED_IPV6);
    }

    public static function imageType(string $body): ?string
    {
        $brand = substr($body, 4, 4) === 'ftyp' ? substr($body, 8, 4) : '';

        return match (true) {
            str_starts_with($body, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($body, "\x89PNG\r\n\x1A\n") => 'image/png',
            str_starts_with($body, 'GIF87a'), str_starts_with($body, 'GIF89a') => 'image/gif',
            str_starts_with($body, 'RIFF') && substr($body, 8, 4) === 'WEBP' => 'image/webp',
            in_array($brand, ['avif', 'avis'], true) => 'image/avif',
            str_starts_with($body, "\x00\x00\x01\x00") => 'image/x-icon',
            str_starts_with($body, 'BM') && strlen($body) > 26 && substr($body, 6, 4) === "\0\0\0\0" => 'image/bmp',
            default => null,
        };
    }

    private function request(array $target, float $remaining): ?array
    {
        if ($remaining <= 0.1) {
            return null;
        }
        $handle = curl_init($target['url']);
        if ($handle === false) {
            return null;
        }

        $address = str_contains($target['address'], ':') ? '[' . $target['address'] . ']' : $target['address'];
        $body = '';
        $options = [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECT_TO => ['::' . $address . ':' . $target['port']],
            CURLOPT_TIMEOUT_MS => (int) ($remaining * 1000),
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_SECONDS,
            CURLOPT_LOW_SPEED_LIMIT => 1024,
            CURLOPT_LOW_SPEED_TIME => 5,
            CURLOPT_MAXFILESIZE => self::MAX_BYTES,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_PROXY => '',
            CURLOPT_CAINFO => CaBundle::getSystemCaRootBundlePath(),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => self::USER_AGENT,
            CURLOPT_HTTPHEADER => ['Accept: image/avif,image/webp,image/png,image/jpeg,image/gif,image/*;q=0.8'],
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                    return 0;
                }
                $body .= $chunk;

                return strlen($chunk);
            },
        ];

        curl_setopt_array($handle, $this->proxies->apply($options));
        $ok = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $redirect = $status >= 300 && $status < 400 ? (string) curl_getinfo($handle, CURLINFO_REDIRECT_URL) : '';
        if ($ok === false && $redirect === '') {
            return null;
        }

        return ['status' => $status, 'redirect' => $redirect, 'body' => $body];
    }

    private static function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }
        if (preg_match('/^(?=.{1,253}$)(?:[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9_])?\.)+[a-z][a-z0-9-]*\.?$/i', $host) !== 1) {
            return [];
        }

        $addresses = @gethostbynamel($host) ?: [];
        if ($addresses === []) {
            foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
                if (isset($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }

        return $addresses;
    }

    private static function inAny(string $packed, array $networks): bool
    {
        foreach ($networks as $network) {
            [$base, $bits] = explode('/', $network);
            $base = (string) inet_pton($base);
            $bits = (int) $bits;
            if (strlen($base) !== strlen($packed)) {
                continue;
            }
            $bytes = intdiv($bits, 8);
            $mask = 0xFF << (8 - $bits % 8) & 0xFF;
            if (
                substr($base, 0, $bytes) === substr($packed, 0, $bytes)
                && ($bits % 8 === 0 || (ord($base[$bytes]) & $mask) === (ord($packed[$bytes]) & $mask))
            ) {
                return true;
            }
        }

        return false;
    }

    private static function signature(string $url, int $expires, string $key): string
    {
        return self::encode(hash_hmac('sha256', $expires . '|' . $url, $key, true));
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
