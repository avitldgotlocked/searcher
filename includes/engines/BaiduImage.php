<?php

declare(strict_types=1);

namespace Searcher;

final class BaiduImageEngine extends AbstractEngine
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
            'word' => $query,
            'rn' => (string) self::PAGE_SIZE,
            'pn' => (string) $this->offset($page, self::PAGE_SIZE),
            'tn' => 'resultjson_com',
        ];

        return new HttpRequest(
            'GET',
            'https://image.baidu.com/search/acjson?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            [
                'Accept: application/json,text/plain,*/*',
                'Referer: https://image.baidu.com/',
            ],
        );
    }

    public function prepare(HttpClient $http, string $query, int $page): ?HttpRequest
    {
        return null;
    }

    public function fetch(HttpClient $http, string $query, int $page): HttpResponse
    {
        $warmup = $http->send(new HttpRequest(
            'GET',
            'https://image.baidu.com/',
            ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
        ));
        $request = $this->buildRequest($query, $page);
        $withCookie = new HttpRequest(
            $request->method,
            $request->url,
            $request->headers,
            $request->body,
            $warmup->cookie,
        );
        $response = $http->send($withCookie);
        if (str_contains(strtolower($response->url), 'wappass.baidu.com')) {
            return new HttpResponse($response->body, $response->status, $response->url, 'Baidu captcha.', $response->cookie);
        }

        return $response;
    }

    public function parse(string $body): array
    {
        $text = str_replace(['\\/', "\\'"], ['/', "'"], $body);
        $data = json_decode($text, true, 512, JSON_INVALID_UTF8_IGNORE);
        if (!is_array($data)) {
            $data = json_decode($body, true);
        }
        if (!is_array($data) || (int) ($data['antiFlag'] ?? 0) === 1) {
            return [];
        }

        $hits = $data['data'] ?? null;
        if (!is_array($hits)) {
            return [];
        }

        $results = [];
        $seen = [];
        foreach ($hits as $item) {
            if (!is_array($item) || $item === []) {
                continue;
            }
            $replace = $item['replaceUrl'][0] ?? [];
            $pageUrl = Url::unwrap((string) ($replace['FromURL'] ?? $item['fromURL'] ?? ''));
            $img = (string) ($replace['ObjURL'] ?? $item['hoverURL'] ?? '');
            $thumb = (string) ($item['thumbURL'] ?? '');
            if ($pageUrl === null || ($img === '' && $thumb === '')) {
                continue;
            }
            $key = Url::normalize($pageUrl);
            if (isset($seen[$key])) {
                continue;
            }
            $title = HtmlDocument::plain((string) ($item['fromPageTitle'] ?? $item['title'] ?? ''));
            if ($title === '') {
                $title = Url::display($pageUrl);
            }
            $seen[$key] = true;
            $results[] = new SearchResult(
                $title,
                $pageUrl,
                Url::display($pageUrl),
                '',
                [],
                $img !== '' ? $img : null,
                $thumb !== '' ? $thumb : ($img !== '' ? $img : null),
            );
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        $data = json_decode($body, true);
        if (is_array($data) && (int) ($data['antiFlag'] ?? 0) === 1) {
            return true;
        }

        if (is_array($data) && isset($data['data'])) {
            return false;
        }

        return str_contains(strtolower($body), 'wappass.baidu.com') || self::looksLikeChallenge($body);
    }
}
