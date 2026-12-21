<?php

declare(strict_types=1);

namespace Searcher;

final class GoogleNewsEngine extends AbstractEngine
{
    private int $page = 1;
    private const PER_PAGE = 10;

    public function id(): string
    {
        return Engines::GOOGLE_NEWS;
    }

    public function label(): string
    {
        return Engines::LABELS[Engines::GOOGLE_NEWS];
    }

    public function buildRequest(string $query, int $page = 1): HttpRequest
    {
        $this->page = max(1, $page);
        $when = match (SearchContext::timeRange()) {
            SearchContext::TIME_DAY => ' when:1d',
            SearchContext::TIME_WEEK => ' when:7d',
            SearchContext::TIME_MONTH => ' when:30d',
            SearchContext::TIME_YEAR => ' when:1y',
            default => '',
        };
        $lang = Region::language();
        $country = Region::country();
        $params = [
            'q' => $query . $when,
            'hl' => $lang === 'en' ? 'en-' . $country : $lang,
            'gl' => $country,
            'ceid' => $country . ':' . $lang,
        ];

        return new HttpRequest(
            'GET',
            'https://news.google.com/rss/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: application/rss+xml, application/xml, text/xml, */*;q=0.8'],
        );
    }

    public function supportsTimeRange(): bool
    {
        return true;
    }

    public function parse(string $body): array
    {
        $xml = @simplexml_load_string($body);
        if ($xml === false || !isset($xml->channel->item)) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($xml->channel->item as $item) {
            $title = HtmlDocument::plain((string) $item->title);
            $url = Url::unwrap((string) $item->link);
            if ($title === '' || $url === null) {
                continue;
            }
            $key = Url::normalize($url);
            if (isset($seen[$key])) {
                continue;
            }

            $snippet = HtmlDocument::plain((string) $item->description);
            $seen[$key] = true;
            $results[] = new SearchResult($title, $url, Url::display($url), $snippet);
        }

        $offset = ($this->page - 1) * self::PER_PAGE;

        return array_slice($results, $offset, self::PER_PAGE);
    }

    public function isBlocked(string $body): bool
    {
        $lower = strtolower($body);

        return !str_contains($body, '<item')
            && (str_contains($lower, 'captcha') || str_contains($lower, 'unusual traffic'));
    }
}
