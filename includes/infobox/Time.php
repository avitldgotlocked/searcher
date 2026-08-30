<?php

declare(strict_types=1);

namespace Searcher;

final class TimeInfobox
{
    public function __construct(private readonly int $now = 0)
    {
    }

    public function matches(string $query): bool
    {
        return $this->place($query) !== null;
    }

    public function fetch(HttpClient $http, string $query): ?Infobox
    {
        $place = $this->place($query);
        if ($place === null) {
            return null;
        }
        $geo = Geocode::lookup($http, $place);
        if ($geo === null) {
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
        $query = trim($query);
        if (preg_match('/^(?:what(?:\'s|s)?\s+)?(?:the\s+)?(?:current\s+)?time\s+(?:in|for|at)\s+(.+?)\??$/iu', $query, $match) === 1) {
            return Geocode::cleanPlace($match[1]);
        }
        if (preg_match('/^what\s+time\s+is\s+it\s+(?:in|at)\s+(.+?)\??$/iu', $query, $match) === 1) {
            return Geocode::cleanPlace($match[1]);
        }
        if (preg_match('/^(.+?)\s+time\??$/iu', $query, $match) === 1) {
            $place = Geocode::cleanPlace($match[1]);
            if ($place === null) {
                return null;
            }
            $words = preg_split('/\s+/u', $place) ?: [];
            if (count($words) > 5) {
                return null;
            }

            return $place;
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
