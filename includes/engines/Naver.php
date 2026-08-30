<?php

declare(strict_types=1);

namespace Searcher;

final class NaverEngine extends AbstractEngine
{
    public function id(): string
    {
        return Engines::NAVER;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::NAVER];
    }

    public function pageSize(): int
    {
        return 15;
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = [
            'query' => $query,
            'where' => 'web',
            'start' => (string) ($this->offset($page, 15) + 1),
        ];

        return new HttpRequest(
            'GET',
            'https://search.naver.com/search.naver?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
        );
    }

    public function parse(string $body): array
    {
        $xpath = HtmlDocument::xpath($body);
        $nodes = $xpath->query("//div[contains(@class, 'fds-web-normal-doc-root')]");
        if ($nodes === false || $nodes->length === 0) {
            $nodes = $xpath->query("//div[contains(@class, 'total_wrap') or contains(@class, 'api_ani_send')]");
        }
        if ($nodes === false) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($nodes as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }

            $title = HtmlDocument::text(
                $xpath->query(".//span[contains(@class, 'sds-comps-text-type-headline1')]", $node)->item(0),
            );
            $href = $this->firstHttpHref($xpath, $node);
            if ($href === null) {
                $anchor = $xpath->query('.//a[@href]', $node)->item(0);
                if ($anchor instanceof \DOMElement) {
                    $href = $anchor->getAttribute('href');
                    if ($title === '') {
                        $title = HtmlDocument::text($anchor);
                    }
                }
            }

            $url = $href !== null ? Url::unwrap($href) : null;
            if ($url === null) {
                continue;
            }
            $key = Url::normalize($url);
            if (isset($seen[$key])) {
                continue;
            }

            if ($title === '') {
                continue;
            }

            $snippet = HtmlDocument::text(
                $xpath->query(".//span[contains(@class, 'sds-comps-text-type-body1')]", $node)->item(0),
            );
            $seen[$key] = true;
            $results[] = new SearchResult($title, $url, Url::display($url), $snippet);
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        $lower = strtolower($body);
        if (
            str_contains($lower, 'fds-web-normal-doc-root')
            || str_contains($lower, 'sds-comps-text-type-headline1')
        ) {
            return false;
        }

        return str_contains($lower, 'nhncaptcha')
            || str_contains($lower, 'id="challenge-form"')
            || str_contains($lower, 'unusual traffic');
    }

    private function firstHttpHref(\DOMXPath $xpath, \DOMElement $node): ?string
    {
        $anchors = $xpath->query(".//a[starts-with(@href, 'http') and not(contains(@href, 'keep.naver.com'))]", $node);
        if ($anchors === false) {
            return null;
        }

        foreach ($anchors as $anchor) {
            if ($anchor instanceof \DOMElement) {
                $href = $anchor->getAttribute('href');
                if ($href !== '') {
                    return $href;
                }
            }
        }

        return null;
    }
}
