<?php

declare(strict_types=1);

namespace Searcher;

final class WikipediaInfobox implements InfoboxSource
{
    public function __construct(private readonly string $language = 'en')
    {
    }

    public function request(string $query): ?HttpRequest
    {
        $title = $this->titleFromQuery($query);
        $lang = preg_match('/^[a-z]{2,3}$/', $this->language) === 1 ? $this->language : 'en';

        return new HttpRequest(
            'GET',
            'https://' . $lang . '.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode(str_replace(' ', '_', $title)),
            ['Accept: application/json'],
        );
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        if ($response === null || !$response->ok()) {
            return null;
        }

        return $this->parse($response->body);
    }

    public function parse(string $body): ?Infobox
    {
        $data = json_decode($body, true);
        if (!is_array($data) || ($data['type'] ?? '') !== 'standard') {
            return null;
        }

        $title = HtmlDocument::plain((string) (($data['titles']['display'] ?? null) ?: ($data['title'] ?? '')));
        $extract = HtmlDocument::plain((string) ($data['extract'] ?? ''));
        $url = Url::unwrap((string) ($data['content_urls']['desktop']['page'] ?? ''));
        if ($title === '' || $url === null) {
            return null;
        }

        $image = null;
        foreach ([$data['thumbnail']['source'] ?? '', $data['originalimage']['source'] ?? ''] as $candidate) {
            $safe = Url::safeHttp((string) $candidate);
            if ($safe !== null && !preg_match('/\.svg(?:$|\?)/i', $safe)) {
                $image = $safe;
                break;
            }
        }

        return new Infobox($title, $extract, $url, $image, 'Wikipedia');
    }

    public function matches(string $query): bool
    {
        return trim($query) !== '';
    }

    public function titleFromQuery(string $query): string
    {
        $query = trim($query);
        if ($query !== '' && $query === strtolower($query)) {
            return function_exists('mb_convert_case') ? mb_convert_case($query, MB_CASE_TITLE, 'UTF-8') : ucwords($query);
        }

        return $query;
    }
}
