<?php

declare(strict_types=1);

namespace Searcher;

final class BingNewsEngine extends AbstractEngine
{
    public function id(): string
    {
        return Engines::BING;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::BING];
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = [
            'q' => $query,
            'setlang' => Region::language(),
            'mkt' => Region::bingMarket(),
            'first' => (string) ($this->offset($page) + 1),
        ];
        $interval = match (SearchContext::timeRange()) {
            SearchContext::TIME_DAY => '7',
            SearchContext::TIME_WEEK => '8',
            SearchContext::TIME_MONTH => '9',
            default => '',
        };
        if ($interval !== '') {
            $params['qft'] = 'interval="' . $interval . '"';
        }

        return new HttpRequest(
            'GET',
            'https://www.bing.com/news/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
            null,
            Region::bingCookie(),
        );
    }

    public function parse(string $body): array
    {
        $xpath = HtmlDocument::xpath($body);
        $nodes = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " news-card ")]');
        if ($nodes === false) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($nodes as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }

            $url = Url::unwrap((string) $node->getAttribute('data-url'));
            if ($url === null) {
                $anchor = $xpath->query('.//a[contains(concat(" ", normalize-space(@class), " "), " title ")][@href]', $node)->item(0);
                if ($anchor instanceof \DOMElement) {
                    $url = Url::unwrap($anchor->getAttribute('href'));
                }
            }
            if ($url === null) {
                continue;
            }
            $key = Url::normalize($url);
            if (isset($seen[$key])) {
                continue;
            }

            $title = HtmlDocument::plain((string) $node->getAttribute('data-title'));
            if ($title === '') {
                $heading = $xpath->query('.//h2', $node)->item(0);
                $title = HtmlDocument::text($heading);
            }
            if ($title === '') {
                continue;
            }

            $snippetNode = $xpath->query('.//div[contains(@class, "snippet")]', $node)->item(0);
            $seen[$key] = true;
            $results[] = new SearchResult($title, $url, Url::display($url), HtmlDocument::text($snippetNode));
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        if (str_contains($body, 'news-card')) {
            return false;
        }

        return self::looksLikeChallenge($body)
            || str_contains(strtolower($body), 'please enable cookies');
    }

    public function supportsTimeRange(): bool
    {
        return SearchContext::timeRange() !== SearchContext::TIME_YEAR;
    }
}
