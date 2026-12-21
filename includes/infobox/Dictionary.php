<?php

declare(strict_types=1);

namespace Searcher;

final class DictionaryInfobox implements InfoboxSource
{
    public function matches(string $query): bool
    {
        return $this->word($query) !== null;
    }

    public function word(string $query): ?string
    {
        $query = trim($query);
        $patterns = [
            '/^define[:\s]+([\p{L}][\p{L}\'-]{0,40})$/iu',
            '/^definition\s+of\s+([\p{L}][\p{L}\'-]{0,40})\??$/iu',
            '/^meaning\s+of\s+([\p{L}][\p{L}\'-]{0,40})\??$/iu',
            '/^([\p{L}][\p{L}\'-]{0,40})\s+(?:meaning|definition|define)\??$/iu',
            '/^what\s+does\s+([\p{L}][\p{L}\'-]{0,40})\s+mean\??$/iu',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $query, $match) === 1) {
                return function_exists('mb_strtolower') ? mb_strtolower($match[1], 'UTF-8') : strtolower($match[1]);
            }
        }

        return null;
    }

    public function request(string $query): ?HttpRequest
    {
        $word = $this->word($query);

        return $word === null ? null : new HttpRequest(
            'GET',
            'https://api.dictionaryapi.dev/api/v2/entries/en/' . rawurlencode($word),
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
        if (!is_array($data) || !isset($data[0]) || !is_array($data[0])) {
            return null;
        }
        $entry = $data[0];
        $word = HtmlDocument::plain((string) ($entry['word'] ?? ''));
        if ($word === '') {
            return null;
        }

        $phonetic = HtmlDocument::plain((string) ($entry['phonetic'] ?? ''));
        if ($phonetic === '') {
            foreach ((array) ($entry['phonetics'] ?? []) as $item) {
                if (is_array($item) && !empty($item['text']) && is_string($item['text'])) {
                    $phonetic = HtmlDocument::plain($item['text']);
                    break;
                }
            }
        }

        $facts = [];
        $first = '';
        foreach ((array) ($entry['meanings'] ?? []) as $meaning) {
            if (!is_array($meaning)) {
                continue;
            }
            $part = HtmlDocument::plain((string) ($meaning['partOfSpeech'] ?? ''));
            $definition = $meaning['definitions'][0]['definition'] ?? null;
            if (!is_string($definition) || $definition === '') {
                continue;
            }
            if ($first === '') {
                $first = $definition;
            }
            if (count($facts) < 4) {
                $facts[] = ['label' => $part !== '' ? ucfirst($part) : 'Meaning', 'value' => $definition];
            }
        }
        if ($first === '') {
            return null;
        }

        return new Infobox(
            $word,
            count($facts) > 1 ? '' : $first,
            'https://en.wiktionary.org/wiki/' . rawurlencode($word),
            null,
            'Dictionary',
            count($facts) > 1 ? $facts : [],
            $phonetic,
        );
    }
}
