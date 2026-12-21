<?php

declare(strict_types=1);

namespace Searcher;

interface InfoboxSource
{
    public function matches(string $query): bool;

    public function request(string $query): ?HttpRequest;

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox;
}
