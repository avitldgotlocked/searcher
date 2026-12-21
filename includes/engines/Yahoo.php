<?php

declare(strict_types=1);

namespace Searcher;

final class YahooEngine extends AbstractEngine
{
    public function id(): string
    {
        return Engines::YAHOO;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::YAHOO];
    }

    public function pageSize(): int
    {
        return 7;
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = ['p' => $query];
        if ($page === 1) {
            $params['iscqry'] = '';
        } else {
            $params['b'] = (string) ($this->offset($page, 7) + 1);
            $params['pz'] = '7';
            $params['bct'] = '0';
            $params['xargs'] = '0';
        }

        $btf = match (SearchContext::timeRange()) {
            SearchContext::TIME_DAY => 'd',
            SearchContext::TIME_WEEK => 'w',
            SearchContext::TIME_MONTH => 'm',
            default => '',
        };
        if ($btf !== '') {
            $params['btf'] = $btf;
        }

        return new HttpRequest(
            'GET',
            'https://search.yahoo.com/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            [
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Referer: https://search.yahoo.com/',
            ],
            null,
            Settings::yahooFamilyCookie(),
        );
    }

    public function finish(HttpClient $http, HttpRequest $request, HttpResponse $response): HttpResponse
    {
        return $this->retry($http, $request, $response, fn (HttpResponse $r): bool => $this->isTransientFailure($r));
    }

    public function supportsTimeRange(): bool
    {
        return SearchContext::timeRange() !== SearchContext::TIME_YEAR;
    }

    private function isTransientFailure(HttpResponse $response): bool
    {
        return $response->status === 500 || $response->status === 503;
    }

    public function parse(string $body): array
    {
        $xpath = HtmlDocument::xpath($body);
        $nodes = $xpath->query('//div[contains(@class, "algo-sr")]');
        if ($nodes === false) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($nodes as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }

            $anchor = $xpath->query('.//div[contains(@class, "compTitle")]//a[@href]', $node)->item(0);
            if (!$anchor instanceof \DOMElement) {
                $anchor = $xpath->query('.//h3//a[@href]', $node)->item(0);
            }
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

            $titleNode = $xpath->query('.//h3', $anchor)->item(0) ?? $anchor;
            $title = HtmlDocument::text($titleNode);
            if ($title === '') {
                $title = (string) $anchor->getAttribute('aria-label');
            }
            if ($title === '') {
                continue;
            }

            $snippetNode = $xpath->query('.//div[contains(@class, "compText")]', $node)->item(0);
            $seen[$key] = true;
            $results[] = new SearchResult($title, $url, Url::display($url), HtmlDocument::text($snippetNode));
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        return self::looksLikeChallenge($body, 'algo-sr');
    }
}
