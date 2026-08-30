<?php

declare(strict_types=1);

namespace Searcher;

final class InfoboxResolver
{
    public function __construct(private readonly array $sources)
    {
    }

    public static function create(string $clientIp = '', ?int $now = null): self
    {
        return new self([
            new IpInfobox($clientIp),
            new CalculatorInfobox(),
            new WeatherInfobox(),
            new TimeInfobox($now ?? time()),
            new WikipediaInfobox(),
        ]);
    }

    public function fetch(HttpClient $http, string $query): ?Infobox
    {
        foreach ($this->sources as $source) {
            if (!$source->matches($query)) {
                continue;
            }
            $box = $source->fetch($http, $query);
            if ($box instanceof Infobox) {
                return $box;
            }
        }

        return null;
    }
}
