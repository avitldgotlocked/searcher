<?php

declare(strict_types=1);

namespace Searcher;

abstract class AbstractEngine implements Engine
{
    public function fetch(HttpClient $http, string $query, int $page): HttpResponse
    {
        return $http->send($this->buildRequest($query, $page));
    }

    public function pageSize(): int
    {
        return 10;
    }

    public function visibleLastPage(string $body, int $page, int $resultCount): int
    {
        return SearchService::visibleLastPage($page, $resultCount, $this->pageSize());
    }

    protected function offset(int $page, int $perPage = 10): int
    {
        return max(0, $page - 1) * $perPage;
    }
}
