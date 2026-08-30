<?php

declare(strict_types=1);

namespace Searcher;

final class WikipediaInfobox
{
    public function buildRequest(string $query): HttpRequest
    {
        $title = $this->titleFromQuery($query);

        return new HttpRequest(
            'GET',
            'https://en.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode($title),
            ['Accept: application/json'],
        );
    }

    public function fetch(HttpClient $http, string $query): ?Infobox
    {
        try {
            $response = $http->send($this->buildRequest($query));
        } catch (\Throwable) {
            return null;
        }

        if ($response->status === 404) {
            return null;
        }
        if (!$response->ok()) {
            return null;
        }

        return $this->parse($response->body);
    }

    public function parse(string $body): ?Infobox
    {
        $data = json_decode($body, true);
        if (!is_array($data) || ($data['type'] ?? '') !== 'standard') {
            return null;
        }

        $title = HtmlDocument::plain((string) (($data['titles']['display'] ?? null) ?: ($data['title'] ?? '')));
        $extract = HtmlDocument::plain((string) ($data['extract'] ?? ''));
        $url = Url::unwrap((string) ($data['content_urls']['desktop']['page'] ?? ''));
        if ($title === '' || $url === null) {
            return null;
        }

        $image = Url::safeHttp((string) ($data['originalimage']['source'] ?? ''))
            ?? Url::safeHttp((string) ($data['thumbnail']['source'] ?? ''));

        return new Infobox($title, $extract, $url, $image, 'Wikipedia');
    }

    public function matches(string $query): bool
    {
        return trim($query) !== '';
    }

    public function titleFromQuery(string $query): string
    {
        $query = trim($query);
        if ($query !== '' && $query === strtolower($query)) {
            return ucwords($query);
        }

        return $query;
    }
}
