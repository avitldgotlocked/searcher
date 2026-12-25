<?php

declare(strict_types=1);

namespace Searcher;

final class InfoboxResolver
{
    private const NONE = '__none__';

    private const CACHEABLE = [
        TranslateInfobox::class,
        DictionaryInfobox::class,
        WeatherInfobox::class,
        WikipediaInfobox::class,
    ];

    public function __construct(
        private readonly array $sources,
        private readonly ?Cache $cache = null,
        private readonly int $ttl = 0,
        private readonly string $language = 'en',
    ) {
    }

    public static function create(string $clientIp = '', ?int $now = null, ?string $language = null): self
    {
        $language ??= Region::language();

        return new self([
            new IpInfobox($clientIp),
            new ColorInfobox(),
            new GeneratorInfobox(),
            new CalculatorInfobox(),
            new ConvertInfobox(),
            TranslateInfobox::fromEnvironment(),
            new DictionaryInfobox(),
            new WeatherInfobox($language),
            new TimeInfobox($now ?? 0, $language),
            new WikipediaInfobox($language),
        ], Cache::shared(), Cache::queryTtl(), $language);
    }

    public function fetch(HttpClient $http, string $query): ?Infobox
    {
        foreach ($this->sources as $source) {
            if (!$source->matches($query)) {
                continue;
            }

            $cache = $this->ttl > 0 && in_array($source::class, self::CACHEABLE, true) ? $this->cache : null;
            $key = 'infobox|' . $source::class . '|' . $this->language . '|' . $query;
            $cached = $cache?->get($key, [Infobox::class]);
            if ($cached instanceof Infobox) {
                return $cached;
            }
            if ($cached === self::NONE) {
                continue;
            }

            $response = null;
            try {
                $request = $source->request($query);
                $response = $request === null ? null : $http->send($request);
                $box = $source->resolve($http, $query, $response);
            } catch (\Throwable) {
                continue;
            }
            if ($box instanceof Infobox) {
                $cache?->set($key, $box, $this->ttl);

                return $box;
            }
            if ($response !== null && ($response->ok() || $response->status === 404)) {
                $cache?->set($key, self::NONE, $this->ttl);
            }
        }

        return null;
    }
}
