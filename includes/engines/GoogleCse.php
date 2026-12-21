<?php

declare(strict_types=1);

namespace Searcher;

final class GoogleCseEngine extends AbstractEngine
{
    public const DEFAULT_CX = 'partner-pub-8993703457585266:4862972284';
    public const ENV_CX = 'SEARCHER_GOOGLE_CSE_CX';
    private const TOKEN_TTL = 600;

    private const PAGE_SIZE = 10;

    public function __construct(private readonly bool $images = false)
    {
    }

    public function id(): string
    {
        return Engines::GOOGLE_CSE;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::GOOGLE_CSE];
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        return $this->searchRequest($query, $page, [
            'cse_tok' => '',
            'cselibv' => '',
            'exp' => '',
        ]);
    }

    public static function cx(): string
    {
        $cx = Env::get(self::ENV_CX);

        return $cx !== '' && preg_match('/^[A-Za-z0-9:_-]{5,100}$/', $cx) === 1 ? $cx : self::DEFAULT_CX;
    }

    public function fetch(HttpClient $http, string $query, int $page): HttpResponse
    {
        $request = $this->prepare($http, $query, $page);
        if ($request !== null) {
            return $this->finish($http, $request, $http->send($request));
        }

        $tokenResponse = $http->send($this->tokenRequest());
        if (!$tokenResponse->ok()) {
            return $tokenResponse;
        }

        return new HttpResponse(
            $tokenResponse->body,
            $tokenResponse->status,
            $tokenResponse->url,
            'Failed to obtain CSE token.',
        );
    }

    public function prepare(HttpClient $http, string $query, int $page): ?HttpRequest
    {
        $token = $this->token($http);

        return $token === null ? null : $this->searchRequest($query, $page, $token);
    }

    public function finish(HttpClient $http, HttpRequest $request, HttpResponse $response): HttpResponse
    {
        if (!$response->ok() || $this->isBlocked($response->body) || !str_contains($response->body, '"results"')) {
            Cache::shared()->delete($this->tokenCacheKey());
        }

        return $response;
    }

    private function token(HttpClient $http): ?array
    {
        $cache = Cache::shared();
        $cached = $cache->get($this->tokenCacheKey());
        if (is_array($cached) && isset($cached['cse_tok'], $cached['cselibv'], $cached['exp'])) {
            return $cached;
        }

        try {
            $response = $http->send($this->tokenRequest());
        } catch (\Throwable) {
            return null;
        }
        if (!$response->ok()) {
            return null;
        }
        $token = $this->parseToken($response->body);
        if ($token !== null) {
            $cache->set($this->tokenCacheKey(), $token, self::TOKEN_TTL);
        }

        return $token;
    }

    private function tokenCacheKey(): string
    {
        return 'cse-token|' . self::cx();
    }

    public function parse(string $body): array
    {
        $json = $this->jsonpPayload($body);
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }

        $hits = $data['results'] ?? null;
        if (!is_array($hits)) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($hits as $hit) {
            if (!is_array($hit)) {
                continue;
            }

            $url = $this->images
                ? Url::unwrap((string) ($hit['originalContextUrl'] ?? $hit['url'] ?? ''))
                : Url::unwrap((string) ($hit['unescapedUrl'] ?? $hit['url'] ?? ''));
            if ($url === null) {
                continue;
            }
            $key = Url::normalize($url);
            if (isset($seen[$key])) {
                continue;
            }

            $title = HtmlDocument::plain((string) ($hit['titleNoFormatting'] ?? $hit['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $seen[$key] = true;
            if ($this->images) {
                $img = (string) ($hit['unescapedUrl'] ?? '');
                $thumb = (string) ($hit['tbUrl'] ?? '');
                $results[] = new SearchResult(
                    $title,
                    $url,
                    Url::display($url),
                    HtmlDocument::plain((string) ($hit['contentNoFormatting'] ?? '')),
                    [],
                    $img !== '' ? $img : null,
                    $thumb !== '' ? $thumb : ($img !== '' ? $img : null),
                );
                continue;
            }

            $results[] = new SearchResult(
                $title,
                $url,
                Url::display($url),
                HtmlDocument::plain((string) ($hit['contentNoFormatting'] ?? $hit['content'] ?? '')),
            );
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        $data = json_decode($this->jsonpPayload($body), true);
        if (!is_array($data)) {
            return self::looksLikeChallenge($body);
        }
        if (!isset($data['error']) || !is_array($data['error'])) {
            return false;
        }

        return (int) ($data['error']['code'] ?? 0) === 429
            || str_contains(strtolower((string) ($data['error']['message'] ?? '')), 'quota');
    }

    private function searchRequest(string $query, int $page, array $token): HttpRequest
    {
        $params = [
            'rsz' => 'filtered_cse',
            'num' => (string) self::PAGE_SIZE,
            'hl' => Region::language(),
            'cselibv' => $token['cselibv'],
            'cx' => self::cx(),
            'q' => $query,
            'safe' => Settings::googleSafe(),
            'cse_tok' => $token['cse_tok'],
            'callback' => '_',
            'rurl' => '',
            'searchtype' => $this->images ? 'image' : '',
        ];
        if (!Region::isWorldwide()) {
            $params['gl'] = strtolower(Region::country());
        }
        if ($token['exp'] !== '') {
            $params['exp'] = $token['exp'];
        }
        $start = $this->offset($page, self::PAGE_SIZE);
        if ($start > 0) {
            $params['start'] = (string) $start;
        }

        return new HttpRequest(
            'GET',
            'https://cse.google.com/cse/element/v1?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            [
                'Accept: application/javascript, application/json',
                'Referer: https://cse.google.com/',
            ],
        );
    }

    private function tokenRequest(): HttpRequest
    {
        return new HttpRequest(
            'GET',
            'https://www.google.com/cse/cse.js?cx=' . rawurlencode(self::cx()),
            ['Accept: */*'],
        );
    }

    private function parseToken(string $body): ?array
    {
        $end = strrpos($body, '});');
        $start = strrpos($body, '({');
        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $json = substr($body, $start + 1, $end - $start);
        $opts = json_decode($json, true);
        if (!is_array($opts)) {
            return null;
        }

        $token = (string) ($opts['cse_token'] ?? '');
        if ($token === '') {
            return null;
        }

        $exp = $opts['exp'] ?? '';
        if (is_array($exp)) {
            $exp = implode(',', array_map('strval', $exp));
        }

        return [
            'cse_tok' => $token,
            'cselibv' => (string) ($opts['cselibVersion'] ?? ''),
            'exp' => (string) $exp,
        ];
    }

    private function jsonpPayload(string $body): string
    {
        $start = strpos($body, '{');
        $end = strrpos($body, '}');
        if ($start === false || $end === false || $end < $start) {
            return $body;
        }

        return substr($body, $start, $end - $start + 1);
    }
}
