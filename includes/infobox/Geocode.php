<?php

declare(strict_types=1);

namespace Searcher;

final class Geocode
{
    public static function request(string $place): HttpRequest
    {
        $params = [
            'name' => $place,
            'count' => '1',
            'language' => 'en',
            'format' => 'json',
        ];

        return new HttpRequest(
            'GET',
            'https://geocoding-api.open-meteo.com/v1/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986),
            ['Accept: application/json'],
        );
    }

    public static function parse(string $body): ?array
    {
        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data['results']) || !is_array($data['results']) || $data['results'] === []) {
            return null;
        }
        $hit = $data['results'][0];
        if (!is_array($hit)) {
            return null;
        }

        $name = HtmlDocument::plain((string) ($hit['name'] ?? ''));
        $timezone = HtmlDocument::plain((string) ($hit['timezone'] ?? ''));
        $lat = $hit['latitude'] ?? null;
        $lon = $hit['longitude'] ?? null;
        if ($name === '' || !is_numeric($lat) || !is_numeric($lon)) {
            return null;
        }

        return [
            'name' => $name,
            'latitude' => (float) $lat,
            'longitude' => (float) $lon,
            'timezone' => $timezone,
            'country' => HtmlDocument::plain((string) ($hit['country'] ?? '')),
            'admin1' => HtmlDocument::plain((string) ($hit['admin1'] ?? '')),
        ];
    }

    public static function lookup(HttpClient $http, string $place): ?array
    {
        try {
            $response = $http->send(self::request($place));
        } catch (\Throwable) {
            return null;
        }
        if (!$response->ok()) {
            return null;
        }

        return self::parse($response->body);
    }

    public static function label(array $place): string
    {
        $parts = [$place['name'] ?? ''];
        $admin = (string) ($place['admin1'] ?? '');
        $country = (string) ($place['country'] ?? '');
        if ($admin !== '' && strcasecmp($admin, (string) $place['name']) !== 0) {
            $parts[] = $admin;
        }
        if ($country !== '' && strcasecmp($country, $admin) !== 0 && strcasecmp($country, (string) $place['name']) !== 0) {
            $parts[] = $country;
        }

        return implode(', ', array_values(array_filter($parts, static fn ($part) => $part !== '')));
    }

    public static function cleanPlace(string $place): ?string
    {
        $place = HtmlDocument::plain($place);
        $place = trim($place, " \t\n\r\0\x0B.,?!");
        if ($place === '' || preg_match('/https?:/i', $place) === 1) {
            return null;
        }
        $len = function_exists('mb_strlen') ? mb_strlen($place, 'UTF-8') : strlen($place);
        if ($len > 80) {
            return null;
        }

        return $place;
    }
}
