<?php

declare(strict_types=1);

namespace Searcher;

interface Engine
{
    public function id(): string;

    public function label(): string;

    public function buildRequest(string $query, int $page = 1): HttpRequest;

    public function fetch(HttpClient $http, string $query, int $page): HttpResponse;

    public function prepare(HttpClient $http, string $query, int $page): ?HttpRequest;

    public function finish(HttpClient $http, HttpRequest $request, HttpResponse $response): HttpResponse;

    public function parse(string $body): array;

    public function isBlocked(string $body): bool;

    public function pageSize(): int;

    public function visibleLastPage(string $body, int $page, int $resultCount): int;

    public function supportsTimeRange(): bool;
}
