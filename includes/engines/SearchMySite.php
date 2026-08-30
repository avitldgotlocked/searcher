<?php

declare(strict_types=1);

namespace Searcher;

final class SearchMySiteEngine extends AbstractEngine
{
    public function id(): string
    {
        return Engines::SEARCHMYSITE;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::SEARCHMYSITE];
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = [
            'q' => $query,
            'page' => (string) $page,
        ];

        return new HttpRequest(
            'GET',
            'https://searchmysite.net/search/?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
        );
    }

    public function parse(string $body): array
    {
        $xpath = HtmlDocument::xpath($body);
        $nodes = $xpath->query("//div[contains(@class,'search-result')]");
        if ($nodes === false) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($nodes as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }

            $anchor = $xpath->query(".//a[contains(@class,'result-link')]", $node)->item(0);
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

            $titleNode = $xpath->query(".//span[contains(@class,'result-title-txt')]", $node)->item(0);
            $title = HtmlDocument::text($titleNode);
            if ($title === '') {
                $title = HtmlDocument::text($anchor);
            }
            if ($title === '') {
                continue;
            }

            $snippetNode = $xpath->query("./p[@id='result-hightlight'] | .//p[contains(@class,'result-highlight')]", $node)->item(0);
            $seen[$key] = true;
            $results[] = new SearchResult($title, $url, Url::display($url), HtmlDocument::text($snippetNode));
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        $lower = strtolower($body);

        return str_contains($lower, 'captcha')
            || str_contains($lower, 'id="challenge-form"')
            || str_contains($lower, 'unusual traffic');
    }
}
