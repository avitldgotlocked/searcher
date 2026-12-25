<?php

declare(strict_types=1);

namespace Searcher;

final class TranslateInfobox implements InfoboxSource
{
    public const ENV_ENABLED = 'SEARCHER_TRANSLATE';
    public const ENV_URL = 'SEARCHER_LIBRETRANSLATE_URL';
    public const ENV_KEY = 'SEARCHER_LIBRETRANSLATE_KEY';

    private const LANGUAGES = [
        'ar' => ['Arabic'],
        'bg' => ['Bulgarian'],
        'bn' => ['Bengali'],
        'ca' => ['Catalan'],
        'cs' => ['Czech'],
        'da' => ['Danish'],
        'de' => ['German', 'deutsch'],
        'el' => ['Greek'],
        'en' => ['English'],
        'eo' => ['Esperanto'],
        'es' => ['Spanish', 'español', 'espanol'],
        'et' => ['Estonian'],
        'fa' => ['Persian', 'farsi'],
        'fi' => ['Finnish'],
        'fr' => ['French', 'français', 'francais'],
        'ga' => ['Irish'],
        'he' => ['Hebrew'],
        'hi' => ['Hindi'],
        'hu' => ['Hungarian'],
        'id' => ['Indonesian'],
        'it' => ['Italian', 'italiano'],
        'ja' => ['Japanese'],
        'ko' => ['Korean'],
        'lt' => ['Lithuanian'],
        'lv' => ['Latvian'],
        'ms' => ['Malay'],
        'nb' => ['Norwegian'],
        'nl' => ['Dutch'],
        'pl' => ['Polish'],
        'pt' => ['Portuguese'],
        'ro' => ['Romanian'],
        'ru' => ['Russian'],
        'sk' => ['Slovak'],
        'sl' => ['Slovenian'],
        'sq' => ['Albanian'],
        'sv' => ['Swedish'],
        'th' => ['Thai'],
        'tl' => ['Tagalog', 'filipino'],
        'tr' => ['Turkish'],
        'uk' => ['Ukrainian'],
        'ur' => ['Urdu'],
        'vi' => ['Vietnamese'],
        'zh' => ['Chinese', 'mandarin'],
    ];

    public function __construct(
        private readonly bool $enabled = true,
        private readonly string $endpoint = '',
        private readonly string $apiKey = '',
    ) {
    }

    public static function fromEnvironment(): self
    {
        return new self(
            Env::bool(self::ENV_ENABLED, true),
            rtrim(Env::get(self::ENV_URL), '/'),
            Env::get(self::ENV_KEY),
        );
    }

    public function matches(string $query): bool
    {
        return $this->enabled && $this->parse($query) !== null;
    }

    public function parse(string $query): ?array
    {
        $query = trim($query);
        $source = null;
        if (preg_match('/^translate\s+(.+)\s+from\s+(\p{L}+)\s+(?:to|into|in)\s+(\p{L}+)$/iu', $query, $match) === 1) {
            $source = self::languageCode($match[2]);
            $target = $source === null ? null : self::languageCode($match[3]);
        } elseif (preg_match('/^translate\s+(.+)\s+(?:to|into|in)\s+(\p{L}+)$/iu', $query, $match) === 1) {
            $target = self::languageCode($match[2]);
        } elseif (preg_match('/^how\s+(?:to|do\s+(?:you|i))\s+say\s+(.+)\s+in\s+(\p{L}+)\??$/iu', $query, $match) === 1) {
            $target = self::languageCode($match[2]);
        } else {
            return null;
        }

        $text = trim($match[1], " \t\"“”");
        if ($target === null || $target === $source || preg_match('/\p{L}/u', $text) !== 1) {
            return null;
        }

        return ['text' => $text, 'source' => $source, 'target' => $target];
    }

    public function request(string $query): ?HttpRequest
    {
        return null;
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        $request = $this->enabled ? $this->parse($query) : null;
        if ($request === null) {
            return null;
        }

        $libre = $this->endpoint !== '';
        $response = $http->send($libre ? $this->libreRequest($request) : $this->memoryRequest($request));
        if (!$response->ok()) {
            return null;
        }
        $data = json_decode($response->body, true);
        if (!is_array($data)) {
            return null;
        }

        if ($libre) {
            $translated = $data['translatedText'] ?? null;
            $detected = $data['detectedLanguage']['language'] ?? null;
        } else {
            $translated = (int) ($data['responseStatus'] ?? 0) === 200 && empty($data['quotaFinished'])
                ? ($data['responseData']['translatedText'] ?? null)
                : null;
            $detected = $data['responseData']['detectedLanguage'] ?? null;
        }
        if (!is_string($translated) || trim($translated) === '') {
            return null;
        }

        $source = $request['source'] ?? (is_string($detected) ? strtolower(explode('-', $detected)[0]) : '');
        $facts = isset(self::LANGUAGES[$source])
            ? [['label' => $request['source'] === null ? 'Detected' : 'From', 'value' => self::LANGUAGES[$source][0]]]
            : [];
        $facts[] = ['label' => 'To', 'value' => self::LANGUAGES[$request['target']][0]];

        return new Infobox(
            $request['text'],
            '',
            $libre ? '' : 'https://mymemory.translated.net/',
            null,
            $libre ? 'Translation · LibreTranslate' : 'Translation · MyMemory',
            $facts,
            $translated,
        );
    }

    private function libreRequest(array $request): HttpRequest
    {
        $payload = [
            'q' => $request['text'],
            'source' => $request['source'] ?? 'auto',
            'target' => $request['target'],
            'format' => 'text',
        ];
        if ($this->apiKey !== '') {
            $payload['api_key'] = $this->apiKey;
        }

        return new HttpRequest(
            'POST',
            $this->endpoint . '/translate',
            ['Accept: application/json', 'Content-Type: application/json'],
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            null,
            self::isLocal($this->endpoint),
        );
    }

    private function memoryRequest(array $request): HttpRequest
    {
        $code = static fn (string $language): string => $language === 'zh' ? 'zh-CN' : $language;
        $source = $request['source'] === null ? 'autodetect' : $code($request['source']);

        return new HttpRequest(
            'GET',
            'https://api.mymemory.translated.net/get?' . http_build_query([
                'q' => $request['text'],
                'langpair' => $source . '|' . $code($request['target']),
            ], '', '&', PHP_QUERY_RFC3986),
            ['Accept: application/json'],
        );
    }

    private static function isLocal(string $endpoint): bool
    {
        $host = trim((string) parse_url($endpoint, PHP_URL_HOST), '[]');
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return !ImageProxy::isPublicAddress($host);
        }

        return !str_contains($host, '.');
    }

    private static function languageCode(string $name): ?string
    {
        $name = mb_strtolower($name, 'UTF-8');
        foreach (self::LANGUAGES as $code => $aliases) {
            foreach ($aliases as $alias) {
                if ($name === mb_strtolower($alias, 'UTF-8')) {
                    return $code;
                }
            }
        }

        return null;
    }
}
