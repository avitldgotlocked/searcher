<?php

declare(strict_types=1);

namespace Searcher;

final class IpInfobox implements InfoboxSource
{
    public function __construct(private readonly string $ip = '')
    {
    }

    public function matches(string $query): bool
    {
        $normalized = strtolower(trim($query));
        $normalized = preg_replace("/['’]/u", '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;
        $normalized = rtrim($normalized, ' ?');

        return in_array($normalized, [
            'what is my ip',
            'whats my ip',
            'what is my ip address',
            'whats my ip address',
            'what is my ipv4',
            'whats my ipv4',
            'what is my ipv6',
            'whats my ipv6',
            'my ip',
            'my ip address',
            'my ipv4',
            'my ipv6',
            'show my ip',
        ], true);
    }

    public function request(string $query): ?HttpRequest
    {
        return null;
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        return $this->box();
    }

    private function box(): ?Infobox
    {
        $ip = trim($this->ip);
        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $type = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? 'IPv6' : 'IPv4';

        return new Infobox(
            'Your IP address',
            'The address this site sees for your connection.',
            'https://www.whatismyip.com/',
            null,
            'This request',
            [
                ['label' => 'Type', 'value' => $type],
            ],
            $ip,
        );
    }
}
