<?php

declare(strict_types=1);

namespace Searcher;

abstract class AbstractEngine implements Engine
{
    public function fetch(HttpClient $http, string $query, int $page): HttpResponse
    {
        $request = $this->prepare($http, $query, $page) ?? $this->buildRequest($query, $page);

        return $this->finish($http, $request, $http->send($request));
    }

    public function prepare(HttpClient $http, string $query, int $page): ?HttpRequest
    {
        return $this->buildRequest($query, $page);
    }

    public function finish(HttpClient $http, HttpRequest $request, HttpResponse $response): HttpResponse
    {
        return $response;
    }

    public function pageSize(): int
    {
        return 10;
    }

    public function visibleLastPage(string $body, int $page, int $resultCount): int
    {
        return SearchService::visibleLastPage($page, $resultCount, $this->pageSize());
    }

    public function supportsTimeRange(): bool
    {
        return false;
    }

    protected function offset(int $page, int $perPage = 10): int
    {
        return max(0, $page - 1) * $perPage;
    }

    protected function retry(HttpClient $http, HttpRequest $request, HttpResponse $response, callable $isTransient, int $attempts = 3): HttpResponse
    {
        for ($attempt = 1; $attempt <= $attempts && $isTransient($response); $attempt++) {
            $http->pause(250000 * $attempt);
            $response = $http->send($request);
        }

        return $response;
    }

    protected static function looksLikeChallenge(string $body, string ...$resultMarkers): bool
    {
        foreach ($resultMarkers as $marker) {
            if ($marker !== '' && str_contains($body, $marker)) {
                return false;
            }
        }
        $lower = strtolower($body);

        return str_contains($lower, 'captcha')
            || str_contains($lower, 'unusual traffic')
            || str_contains($lower, 'id="challenge-form"');
    }
}
