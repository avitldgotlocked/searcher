<?php

declare(strict_types=1);

namespace Searcher;

final class CseSiteEngine extends AbstractEngine
{
    private readonly GoogleCseEngine $inner;

    public function __construct(
        private readonly string $engineId,
        private readonly string $engineLabel,
        private readonly string $site,
    ) {
        $this->inner = new GoogleCseEngine();
    }

    public function id(): string
    {
        return $this->engineId;
    }

    public function label(): string
    {
        return $this->engineLabel;
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        return $this->inner->buildRequest($this->scopedQuery($query), $page);
    }

    public function fetch(HttpClient $http, string $query, int $page): HttpResponse
    {
        return $this->inner->fetch($http, $this->scopedQuery($query), $page);
    }

    public function prepare(HttpClient $http, string $query, int $page): ?HttpRequest
    {
        return $this->inner->prepare($http, $this->scopedQuery($query), $page);
    }

    public function finish(HttpClient $http, HttpRequest $request, HttpResponse $response): HttpResponse
    {
        return $this->inner->finish($http, $request, $response);
    }

    public function parse(string $body): array
    {
        return $this->inner->parse($body);
    }

    public function isBlocked(string $body): bool
    {
        return $this->inner->isBlocked($body);
    }

    private function scopedQuery(string $query): string
    {
        return 'site:' . $this->site . ' ' . $query;
    }
}
