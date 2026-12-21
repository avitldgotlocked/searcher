<?php

declare(strict_types=1);

namespace Searcher;

final class Autocomplete
{
    public const MAX_ITEMS = 8;

    public function __construct(
        private readonly ?Cache $cache = null,
        private readonly int $ttl = 0,
    ) {
    }

    public function suggest(HttpClient $http, string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $key = 'suggest|' . Region::current() . '|' . strtolower($query);
        if ($this->cache !== null && $this->ttl > 0) {
            $cached = $this->cache->get($key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $suggestions = $this->fetch($http, $query);
        if ($suggestions !== [] && $this->cache !== null && $this->ttl > 0) {
            $this->cache->set($key, $suggestions, max($this->ttl, 3600));
        }

        return $suggestions;
    }

    private function fetch(HttpClient $http, string $query): array
    {

        foreach ($this->requests($query) as $request) {
            try {
                $response = $http->send($request);
            } catch (\Throwable) {
                continue;
            }
            if (!$response->ok()) {
                continue;
            }
            $suggestions = $this->parse($response->body);
            if ($suggestions !== []) {
                return $suggestions;
            }
        }

        return [];
    }

    public function parse(string $body): array
    {
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return [];
        }

        $raw = [];
        if (isset($decoded[0], $decoded[1]) && is_string($decoded[0]) && is_array($decoded[1])) {
            $raw = $decoded[1];
        } else {
            foreach ($decoded as $item) {
                if (is_array($item) && isset($item['phrase']) && is_string($item['phrase'])) {
                    $raw[] = $item['phrase'];
                }
            }
        }

        $suggestions = [];
        $seen = [];
        foreach ($raw as $item) {
            if (!is_string($item)) {
                continue;
            }
            $value = HtmlDocument::plain(trim($item));
            if ($value === '') {
                continue;
            }
            $key = strtolower($value);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $suggestions[] = $value;
            if (count($suggestions) >= self::MAX_ITEMS) {
                break;
            }
        }

        return $suggestions;
    }

    private function requests(string $query): array
    {
        $accept = ['Accept: application/json, text/javascript, */*;q=0.8'];
        $ddg = http_build_query(['q' => $query, 'type' => 'list', 'kl' => Region::duckDuckGo()], '', '&', PHP_QUERY_RFC3986);
        $google = http_build_query(['client' => 'firefox', 'q' => $query, 'hl' => Region::language()], '', '&', PHP_QUERY_RFC3986);

        return [
            new HttpRequest('GET', 'https://duckduckgo.com/ac/?' . $ddg, $accept),
            new HttpRequest('GET', 'https://suggestqueries.google.com/complete/search?' . $google, $accept),
        ];
    }
}
