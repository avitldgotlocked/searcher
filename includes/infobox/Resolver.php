<?php

declare(strict_types=1);

namespace Searcher;

final class InfoboxResolver
{
    private const NONE = '__none__';

    private const UNCACHED = [TimeInfobox::class, IpInfobox::class];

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
            new CalculatorInfobox(),
            new UnitInfobox(),
            new CurrencyInfobox(),
            new DictionaryInfobox(),
            new WeatherInfobox($language),
            new TimeInfobox($now ?? 0, $language),
            new WikipediaInfobox($language),
        ], Cache::shared(), Cache::queryTtl(), $language);
    }

    public function plan(string $query): array
    {
        $pending = [];
        foreach ($this->sources as $source) {
            if (!$source->matches($query)) {
                continue;
            }

            $request = $source->request($query);
            if ($request === null && $pending === []) {
                $box = $source->resolve(new HttpClient(), $query, null);
                if ($box instanceof Infobox) {
                    return ['box' => $box, 'pending' => []];
                }
                continue;
            }

            $cached = $this->cached($source, $query);
            if ($cached === self::NONE) {
                continue;
            }
            if ($cached instanceof Infobox) {
                if ($pending === []) {
                    return ['box' => $cached, 'pending' => []];
                }
                $pending[] = ['source' => $source, 'request' => null, 'box' => $cached];
                break;
            }

            $pending[] = ['source' => $source, 'request' => $request];
        }

        return ['box' => null, 'pending' => $pending];
    }

    public function complete(HttpClient $http, string $query, array $plan, array $responses): ?Infobox
    {
        if ($plan['box'] instanceof Infobox) {
            return $plan['box'];
        }

        foreach ($plan['pending'] as $index => $item) {
            if (isset($item['box']) && $item['box'] instanceof Infobox) {
                return $item['box'];
            }
            $source = $item['source'];
            try {
                $box = $source->resolve($http, $query, $responses[$index] ?? null);
            } catch (\Throwable) {
                $box = null;
            }
            $this->remember($source, $query, $box);
            if ($box instanceof Infobox) {
                return $box;
            }
        }

        return null;
    }

    public function fetch(HttpClient $http, string $query): ?Infobox
    {
        $plan = $this->plan($query);
        $responses = [];
        foreach ($plan['pending'] as $index => $item) {
            if (($item['request'] ?? null) instanceof HttpRequest) {
                try {
                    $responses[$index] = $http->send($item['request']);
                } catch (\Throwable) {
                }
            }
        }

        return $this->complete($http, $query, $plan, $responses);
    }

    private function cached(InfoboxSource $source, string $query): mixed
    {
        if ($this->cache === null || $this->ttl <= 0 || in_array($source::class, self::UNCACHED, true)) {
            return null;
        }

        return $this->cache->get($this->key($source, $query), [Infobox::class]);
    }

    private function remember(InfoboxSource $source, string $query, ?Infobox $box): void
    {
        if ($this->cache === null || $this->ttl <= 0 || in_array($source::class, self::UNCACHED, true)) {
            return;
        }
        $this->cache->set($this->key($source, $query), $box ?? self::NONE, $this->ttl);
    }

    private function key(InfoboxSource $source, string $query): string
    {
        return 'infobox|' . $source::class . '|' . $this->language . '|' . strtolower(trim($query));
    }
}
