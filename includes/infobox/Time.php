<?php

declare(strict_types=1);

namespace Searcher;

final class TimeInfobox implements InfoboxSource
{
    public function __construct(
        private readonly int $now = 0,
        private readonly string $language = 'en',
    ) {
    }

    public function matches(string $query): bool
    {
        return $this->placeMatch($query) !== null;
    }

    public function request(string $query): ?HttpRequest
    {
        $match = $this->placeMatch($query);

        return $match === null ? null : Geocode::request($match['place'], $this->language);
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        $match = $this->placeMatch($query);
        if ($match === null || $response === null || !$response->ok()) {
            return null;
        }
        $geo = Geocode::parse($response->body);
        if ($geo === null || ($match['loose'] && !Geocode::isNotable($geo))) {
            return null;
        }

        return $this->compose($geo);
    }

    public function parse(string $body): ?Infobox
    {
        $geo = Geocode::parse($body);

        return $geo === null ? null : $this->compose($geo);
    }

    public function place(string $query): ?string
    {
        return $this->placeMatch($query)['place'] ?? null;
    }

    public function placeMatch(string $query): ?array
    {
        $query = trim($query);
        if (preg_match('/^(?:what(?:\'s|s)?\s+)?(?:the\s+)?(?:current\s+)?(?:local\s+)?time\s+(?:in|for|at)\s+(.+?)\??$/iu', $query, $match) === 1
            || preg_match('/^what\s+time\s+is\s+it\s+(?:in|at)\s+(.+?)\??$/iu', $query, $match) === 1) {
            $place = Geocode::cleanPlace($match[1]);

            return $place === null ? null : ['place' => $place, 'loose' => false];
        }
        if (preg_match('/^(.+?)\s+(?:local\s+)?time\??$/iu', $query, $match) === 1) {
            $place = Geocode::cleanPlace($match[1]);
            if ($place === null || Geocode::isCommonWord($place)) {
                return null;
            }
            $words = preg_split('/\s+/u', $place) ?: [];
            if (count($words) > 4) {
                return null;
            }

            return ['place' => $place, 'loose' => true];
        }

        return null;
    }

    private function compose(array $geo): ?Infobox
    {
        $timezone = (string) ($geo['timezone'] ?? '');
        if ($timezone === '') {
            return null;
        }
        try {
            $zone = new \DateTimeZone($timezone);
        } catch (\Throwable) {
            return null;
        }

        $stamp = $this->now > 0 ? $this->now : time();
        $time = (new \DateTimeImmutable('@' . $stamp))->setTimezone($zone);
        $label = Geocode::label($geo);
        $offset = $time->format('P');

        return new Infobox(
            'Time in ' . $label,
            $time->format('l, j F Y'),
            'https://www.timeanddate.com/worldclock/',
            null,
            'Local time',
            [
                ['label' => 'Timezone', 'value' => $timezone],
                ['label' => 'UTC offset', 'value' => 'UTC' . $offset],
            ],
            $time->format('H:i'),
        );
    }
}
