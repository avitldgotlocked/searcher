<?php

declare(strict_types=1);

namespace Searcher;

final class HackerNewsEngine extends AbstractEngine
{
    private const PAGE_SIZE = 10;

    public function id(): string
    {
        return Engines::HACKERNEWS;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::HACKERNEWS];
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = [
            'query' => $query,
            'tags' => 'story',
            'hitsPerPage' => (string) self::PAGE_SIZE,
            'page' => (string) max(0, $page - 1),
        ];
        $since = SearchContext::since();
        if ($since !== null) {
            $params['numericFilters'] = 'created_at_i>' . $since;
        }

        return new HttpRequest(
            'GET',
            'https://hn.algolia.com/api/v1/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: application/json'],
        );
    }

    public function parse(string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data['hits']) || !is_array($data['hits'])) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($data['hits'] as $hit) {
            if (!is_array($hit)) {
                continue;
            }

            $title = HtmlDocument::plain((string) ($hit['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $url = Url::unwrap((string) ($hit['url'] ?? ''));
            if ($url === null) {
                $objectId = trim((string) ($hit['objectID'] ?? ''));
                if ($objectId === '') {
                    continue;
                }
                $url = 'https://news.ycombinator.com/item?id=' . rawurlencode($objectId);
            }

            $key = Url::normalize($url);
            if (isset($seen[$key])) {
                continue;
            }

            $snippet = HtmlDocument::plain((string) ($hit['story_text'] ?? $hit['comment_text'] ?? ''));
            $seen[$key] = true;
            $results[] = new SearchResult($title, $url, Url::display($url), $snippet);
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        return false;
    }

    public function supportsTimeRange(): bool
    {
        return true;
    }
}
