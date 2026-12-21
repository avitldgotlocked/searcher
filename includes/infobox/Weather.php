<?php

declare(strict_types=1);

namespace Searcher;

final class WeatherInfobox implements InfoboxSource
{
    public function __construct(private readonly string $language = 'en')
    {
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
        try {
            $forecast = $http->send($this->forecastRequest($geo));
        } catch (\Throwable) {
            return null;
        }
        if (!$forecast->ok()) {
            return null;
        }

        return $this->compose($geo, $forecast->body);
    }

    public function parseBundle(string $body): ?Infobox
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return null;
        }
        $geoBody = json_encode($data['geo'] ?? [], JSON_UNESCAPED_UNICODE);
        $forecast = $data['forecast'] ?? null;
        if (!is_string($geoBody) || !is_array($forecast)) {
            return null;
        }
        $geo = Geocode::parse($geoBody);

        return $geo === null ? null : $this->compose($geo, json_encode($forecast, JSON_UNESCAPED_UNICODE) ?: '');
    }

    public function place(string $query): ?string
    {
        return $this->placeMatch($query)['place'] ?? null;
    }

    public function placeMatch(string $query): ?array
    {
        $query = trim($query);
        if (preg_match('/^(?:what(?:\'s|s)?\s+(?:is\s+)?the\s+)?(?:current\s+)?(?:weather|forecast|temperature)\s+(?:in|for|at)\s+(.+?)\??$/iu', $query, $match) === 1) {
            $place = Geocode::cleanPlace($match[1]);

            return $place === null ? null : ['place' => $place, 'loose' => false];
        }
        if (preg_match('/^(.+?)\s+(?:weather|forecast|temperature)\??$/iu', $query, $match) === 1
            || preg_match('/^(?:weather|forecast|temperature)\s+(.+?)\??$/iu', $query, $match) === 1) {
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

    private function forecastRequest(array $geo): HttpRequest
    {
        $params = [
            'latitude' => (string) $geo['latitude'],
            'longitude' => (string) $geo['longitude'],
            'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m',
            'timezone' => $geo['timezone'] !== '' ? $geo['timezone'] : 'auto',
        ];

        return new HttpRequest(
            'GET',
            'https://api.open-meteo.com/v1/forecast?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: application/json'],
        );
    }

    private function compose(array $geo, string $forecastBody): ?Infobox
    {
        $data = json_decode($forecastBody, true);
        if (!is_array($data) || !isset($data['current']) || !is_array($data['current'])) {
            return null;
        }
        $current = $data['current'];
        if (!isset($current['temperature_2m']) || !is_numeric($current['temperature_2m'])) {
            return null;
        }

        $label = Geocode::label($geo);
        $temp = self::formatTemp((float) $current['temperature_2m']);
        $condition = self::condition((int) ($current['weather_code'] ?? 0));
        $facts = [
            ['label' => 'Condition', 'value' => $condition],
        ];
        if (isset($current['apparent_temperature']) && is_numeric($current['apparent_temperature'])) {
            $facts[] = ['label' => 'Feels like', 'value' => self::formatTemp((float) $current['apparent_temperature'])];
        }
        if (isset($current['wind_speed_10m']) && is_numeric($current['wind_speed_10m'])) {
            $facts[] = ['label' => 'Wind', 'value' => round((float) $current['wind_speed_10m']) . ' km/h'];
        }
        if (isset($current['relative_humidity_2m']) && is_numeric($current['relative_humidity_2m'])) {
            $facts[] = ['label' => 'Humidity', 'value' => (int) $current['relative_humidity_2m'] . '%'];
        }

        return new Infobox(
            'Weather in ' . $label,
            $condition . ' in ' . $label . '.',
            'https://open-meteo.com/',
            null,
            'Open-Meteo',
            $facts,
            $temp,
        );
    }

    private static function formatTemp(float $celsius): string
    {
        $rounded = round($celsius);

        return ((string) (int) $rounded) . '°C';
    }

    private static function condition(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear',
            $code <= 3 => 'Partly cloudy',
            $code <= 48 => 'Fog',
            $code <= 57 => 'Drizzle',
            $code <= 67 => 'Rain',
            $code <= 77 => 'Snow',
            $code <= 82 => 'Rain showers',
            $code <= 86 => 'Snow showers',
            default => 'Thunderstorm',
        };
    }
}
