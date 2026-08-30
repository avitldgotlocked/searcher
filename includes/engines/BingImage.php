<?php

declare(strict_types=1);

namespace Searcher;

final class BingImageEngine extends AbstractEngine
{
    private const PAGE_SIZE = 35;

    public function id(): string
    {
        return Engines::BING;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::BING];
    }

    public function pageSize(): int
    {
        return self::PAGE_SIZE;
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $params = [
            'q' => $query,
            'async' => '1',
            'first' => (string) ($this->offset($page, self::PAGE_SIZE) + 1),
            'count' => (string) self::PAGE_SIZE,
            'adlt' => Settings::bingAdlt(),
        ];

        return new HttpRequest(
            'GET',
            'https://www.bing.com/images/async?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
            null,
            '_EDGE_S=mkt=en-US; _EDGE_CD=m=en-us&u=en-us',
        );
    }

    public function parse(string $body): array
    {
        $xpath = HtmlDocument::xpath($body);
        $nodes = $xpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " iusc ")]');
        if ($nodes === false || $nodes->length === 0) {
            $nodes = $xpath->query('//a[@class="iusc"]');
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

            $meta = $node->getAttribute('m');
            if ($meta === '') {
                continue;
            }
            $data = json_decode($meta, true);
            if (!is_array($data)) {
                continue;
            }

            $pageUrl = Url::unwrap((string) ($data['purl'] ?? ''));
            $img = (string) ($data['murl'] ?? '');
            $thumb = (string) ($data['turl'] ?? '');
            if ($pageUrl === null || ($img === '' && $thumb === '')) {
                continue;
            }
            $key = Url::normalize($pageUrl) . '|' . $img;
            if (isset($seen[$key])) {
                continue;
            }

            $title = HtmlDocument::text($xpath->query('.//div[contains(@class, "infnmpt")]//a', $node)->item(0));
            if ($title === '') {
                $title = HtmlDocument::plain((string) ($data['t'] ?? $data['desc'] ?? ''));
            }
            if ($title === '') {
                $title = Url::display($pageUrl);
            }

            $seen[$key] = true;
            $results[] = new SearchResult(
                $title,
                $pageUrl,
                Url::display($pageUrl),
                HtmlDocument::plain((string) ($data['desc'] ?? '')),
                [],
                $img !== '' ? $img : null,
                $thumb !== '' ? $thumb : ($img !== '' ? $img : null),
            );
        }

        return $results;
    }

    public function isBlocked(string $body): bool
    {
        $lower = strtolower($body);

        return str_contains($lower, 'captcha')
            || str_contains($lower, 'unusual traffic')
            || str_contains($lower, 'id="challenge-form"');
    }
}
