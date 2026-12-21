<?php

declare(strict_types=1);

namespace Searcher;

final class BaiduEngine extends AbstractEngine
{
    private const PAGE_SIZE = 10;

    public function id(): string
    {
        return Engines::BAIDU;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::BAIDU];
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = [
            'wd' => $query,
            'rn' => (string) self::PAGE_SIZE,
            'pn' => (string) $this->offset($page, self::PAGE_SIZE),
            'tn' => 'json',
        ];

        return new HttpRequest(
            'GET',
            'https://www.baidu.com/s?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: application/json,text/plain,*/*'],
        );
    }

    public function finish(HttpClient $http, HttpRequest $request, HttpResponse $response): HttpResponse
    {
        if (str_contains(strtolower($response->url), 'wappass.baidu.com')) {
            return new HttpResponse($response->body, $response->status, $response->url, 'Baidu captcha.');
        }

        return $response;
    }

    public function parse(string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return [];
        }

        $hits = $data['feed']['entry'] ?? null;
        if (!is_array($hits)) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($hits as $hit) {
            if (!is_array($hit)) {
                continue;
            }

            $title = html_entity_decode(trim((string) ($hit['title'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $href = (string) ($hit['url'] ?? '');
            if ($title === '' || $href === '') {
                continue;
            }

            $url = Url::unwrap($href);
            if ($url === null) {
                continue;
            }
            $key = Url::normalize($url);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $results[] = new SearchResult(
                $title,
                $url,
                Url::display($url),
                html_entity_decode((string) ($hit['abs'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            );
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        $data = json_decode($body, true);
        if (is_array($data) && isset($data['feed'])) {
            return false;
        }

        return str_contains(strtolower($body), 'wappass.baidu.com') || self::looksLikeChallenge($body);
    }
}
