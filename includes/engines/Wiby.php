<?php

declare(strict_types=1);

namespace Searcher;

final class WibyEngine extends AbstractEngine
{
    public function id(): string
    {
        return Engines::WIBY;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::WIBY];
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = ['q' => $query];
        if ($page > 1) {
            $params['p'] = (string) $page;
        }

        return new HttpRequest(
            'GET',
            'https://wiby.me/?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
        );
    }

    public function parse(string $body): array
    {
        $xpath = HtmlDocument::xpath($body);
        $nodes = $xpath->query('//blockquote[.//a[contains(@class, "tlink")]]');
        if ($nodes === false) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($nodes as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }

            $anchor = $xpath->query('.//a[contains(@class, "tlink")]', $node)->item(0);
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
                $title = Url::display($url);
            }

            $snippetNode = $xpath->query('.//p[not(contains(@class, "url"))]', $node)->item(0);
            $seen[$key] = true;
            $results[] = new SearchResult($title, $url, Url::display($url), HtmlDocument::text($snippetNode));
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        return str_contains(strtolower($body), 'captcha');
    }
}
