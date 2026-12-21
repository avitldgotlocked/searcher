<?php

declare(strict_types=1);

namespace Searcher;

final class StackOverflowEngine extends AbstractEngine
{
    public const ENV_KEY = 'SEARCHER_STACKEXCHANGE_KEY';
    private const PAGE_SIZE = 10;

    public function id(): string
    {
        return Engines::STACKOVERFLOW;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::STACKOVERFLOW];
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = [
            'order' => 'desc',
            'sort' => 'relevance',
            'q' => $query,
            'site' => 'stackoverflow',
            'pagesize' => (string) self::PAGE_SIZE,
            'page' => (string) max(1, $page),
            'filter' => 'default',
        ];
        $since = SearchContext::since();
        if ($since !== null) {
            $params['fromdate'] = (string) $since;
        }
        $key = Env::get(self::ENV_KEY);
        if ($key !== '' && preg_match('/^[A-Za-z0-9()*._-]{1,64}$/', $key) === 1) {
            $params['key'] = $key;
        }

        return new HttpRequest(
            'GET',
            'https://api.stackexchange.com/2.3/search/advanced?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: application/json'],
        );
    }

    public function parse(string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($data['items'] as $item) {
            if (!is_array($item)) {
                continue;
            }

            $url = Url::unwrap((string) ($item['link'] ?? ''));
            if ($url === null) {
                continue;
            }
            $key = Url::normalize($url);
            if (isset($seen[$key])) {
                continue;
            }

            $title = HtmlDocument::plain((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $tags = $item['tags'] ?? [];
            $snippet = is_array($tags) ? implode(', ', array_map('strval', $tags)) : '';
            $seen[$key] = true;
            $results[] = new SearchResult($title, $url, Url::display($url), $snippet);
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        $data = json_decode($body, true);

        return is_array($data) && isset($data['error_id']);
    }

    public function supportsTimeRange(): bool
    {
        return true;
    }
}
