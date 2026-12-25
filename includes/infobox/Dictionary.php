<?php

declare(strict_types=1);

namespace Searcher;

final class DictionaryInfobox implements InfoboxSource
{
    private const MAX_MEANINGS = 4;

    public function matches(string $query): bool
    {
        return $this->word($query) !== null;
    }

    public function request(string $query): ?HttpRequest
    {
        return null;
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        $word = $this->word($query);
        if ($word === null) {
            return null;
        }
        $title = str_replace(' ', '_', $word);
        $response = $http->send(new HttpRequest(
            'GET',
            'https://en.wiktionary.org/api/rest_v1/page/definition/' . rawurlencode($title),
            ['Accept: application/json'],
        ));

        return $response->ok() ? $this->parse($response->body, $word) : null;
    }

    public function word(string $query): ?string
    {
        $patterns = [
            '/^(?:define|definition\s+of|meaning\s+of|(?:what\s+is\s+)?the\s+(?:meaning|definition)\s+of)\s*:?\s+(.+?)\??$/iu',
            '/^what\s+does\s+(?:the\s+word\s+)?(.+?)\s+mean\??$/iu',
            '/^(.+?)\s+(?:definition|meaning)$/iu',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, trim($query), $match) !== 1) {
                continue;
            }
            $word = mb_strtolower(trim($match[1], " \t\"'“”"), 'UTF-8');
            if (preg_match("/^[\\p{L}\\p{M}][\\p{L}\\p{M}'’\\-]*(?: [\\p{L}\\p{M}'’\\-]+){0,3}$/u", $word) === 1 && mb_strlen($word, 'UTF-8') <= 50) {
                return $word;
            }
        }

        return null;
    }

    public function parse(string $body, string $word): ?Infobox
    {
        $data = json_decode($body, true);
        if (!is_array($data) || !is_array($data['en'] ?? null)) {
            return null;
        }

        $facts = [];
        foreach ($data['en'] as $entry) {
            foreach (is_array($entry['definitions'] ?? null) ? $entry['definitions'] : [] as $definition) {
                $html = preg_replace('~<(style|script)\b[^>]*>.*?</\1>~is', '', (string) ($definition['definition'] ?? '')) ?? '';
                $text = HtmlDocument::plain($html);
                if ($text === '') {
                    continue;
                }
                $facts[] = [
                    'label' => (string) ($entry['partOfSpeech'] ?? 'Meaning'),
                    'value' => mb_strlen($text, 'UTF-8') > 260 ? mb_substr($text, 0, 257, 'UTF-8') . '…' : $text,
                ];
                break;
            }
            if (count($facts) >= self::MAX_MEANINGS) {
                break;
            }
        }

        return $facts === [] ? null : new Infobox(
            $word,
            '',
            'https://en.wiktionary.org/wiki/' . rawurlencode(str_replace(' ', '_', $word)),
            null,
            'Wiktionary',
            $facts,
        );
    }
}
