<?php

declare(strict_types=1);

namespace Searcher;

final class DuckDuckGoEngine extends AbstractEngine
{
    public function id(): string
    {
        return Engines::DUCKDUCKGO;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::DUCKDUCKGO];
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = [
            'q' => $query,
            'kl' => Region::duckDuckGo(),
            'kp' => $this->safeSearch(),
        ];
        $df = match (SearchContext::timeRange()) {
            SearchContext::TIME_DAY => 'd',
            SearchContext::TIME_WEEK => 'w',
            SearchContext::TIME_MONTH => 'm',
            SearchContext::TIME_YEAR => 'y',
            default => '',
        };
        if ($df !== '') {
            $params['df'] = $df;
        }
        if ($page > 1) {
            $params['s'] = (string) $this->offset($page);
        }

        return new HttpRequest(
            'GET',
            'https://lite.duckduckgo.com/lite/?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
        );
    }

    public function finish(HttpClient $http, HttpRequest $request, HttpResponse $response): HttpResponse
    {
        return $this->retry($http, $request, $response, fn (HttpResponse $r): bool => $this->isTransientFailure($r));
    }

    public function supportsTimeRange(): bool
    {
        return true;
    }

    private function isTransientFailure(HttpResponse $response): bool
    {
        return $response->status === 202
            || $response->status === 403
            || $response->status === 429
            || $response->status === 503
            || ($response->ok() && $this->isBlocked($response->body));
    }

    public function parse(string $body): array
    {
        $xpath = HtmlDocument::xpath($body);
        $nodes = $xpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " result-link ")]');
        if ($nodes === false) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($nodes as $anchor) {
            if (!$anchor instanceof \DOMElement) {
                continue;
            }

            $url = Url::unwrap($anchor->getAttribute('href'));
            if ($url === null) {
                continue;
            }
            $key = Url::normalize($url);
            if (isset($seen[$key])) {
                continue;
            }

            $title = HtmlDocument::text($anchor);
            if ($title === '') {
                continue;
            }

            $snippetNode = $xpath->query('(./following::td[contains(@class, "result-snippet")])[1]', $anchor)->item(0);
            $seen[$key] = true;
            $results[] = new SearchResult($title, $url, Url::display($url), HtmlDocument::text($snippetNode));
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        $lower = strtolower($body);

        return str_contains($lower, 'anomaly-modal')
            || str_contains($lower, 'unfortunately, bots')
            || str_contains($lower, 'if this persists, please')
            || (str_contains($lower, 'captcha') && !str_contains($body, 'result-link'));
    }

    private function safeSearch(): string
    {
        return match (Settings::safesearch()) {
            Settings::SAFESEARCH_STRICT, Settings::SAFESEARCH_MODERATE => '1',
            default => '-2',
        };
    }
}
