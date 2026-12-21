<?php

declare(strict_types=1);

namespace Searcher;

final class CurrencyInfobox implements InfoboxSource
{
    private const RATES_TTL = 3600;

    public const CODES = [
        'AUD', 'BGN', 'BRL', 'CAD', 'CHF', 'CNY', 'CZK', 'DKK', 'EUR', 'GBP', 'HKD', 'HUF', 'IDR', 'ILS', 'INR',
        'ISK', 'JPY', 'KRW', 'MXN', 'MYR', 'NOK', 'NZD', 'PHP', 'PLN', 'RON', 'SEK', 'SGD', 'THB', 'TRY', 'USD', 'ZAR',
    ];

    private const ALIASES = [
        '$' => 'USD', 'us$' => 'USD', 'dollar' => 'USD', 'dollars' => 'USD', 'us dollar' => 'USD', 'us dollars' => 'USD',
        '€' => 'EUR', 'euro' => 'EUR', 'euros' => 'EUR',
        '£' => 'GBP', 'pound sterling' => 'GBP', 'pounds sterling' => 'GBP', 'british pound' => 'GBP', 'british pounds' => 'GBP',
        '¥' => 'JPY', 'yen' => 'JPY', 'japanese yen' => 'JPY',
        'yuan' => 'CNY', 'renminbi' => 'CNY', 'rmb' => 'CNY',
        '₹' => 'INR', 'rupee' => 'INR', 'rupees' => 'INR', 'indian rupee' => 'INR', 'indian rupees' => 'INR',
        '₩' => 'KRW', 'won' => 'KRW',
        'swiss franc' => 'CHF', 'swiss francs' => 'CHF', 'franc' => 'CHF', 'francs' => 'CHF',
        'canadian dollar' => 'CAD', 'canadian dollars' => 'CAD', 'c$' => 'CAD',
        'australian dollar' => 'AUD', 'australian dollars' => 'AUD', 'a$' => 'AUD',
        'zloty' => 'PLN', 'złoty' => 'PLN', 'lira' => 'TRY', 'real' => 'BRL', 'reais' => 'BRL', 'rand' => 'ZAR',
        'kr' => 'SEK', 'krona' => 'SEK', 'kronor' => 'SEK', 'krone' => 'NOK', 'kroner' => 'NOK',
    ];

    public function matches(string $query): bool
    {
        return $this->parseQuery($query) !== null;
    }

    public function request(string $query): ?HttpRequest
    {
        $parsed = $this->parseQuery($query);
        if ($parsed === null || self::cachedRate($parsed[1], $parsed[2]) !== null) {
            return null;
        }

        return self::ratesRequest($parsed[1], $parsed[2]);
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        $parsed = $this->parseQuery($query);
        if ($parsed === null) {
            return null;
        }
        [$amount, $from, $to] = $parsed;

        $rate = self::cachedRate($from, $to);
        if ($rate === null) {
            if ($response === null) {
                try {
                    $response = $http->send(self::ratesRequest($from, $to));
                } catch (\Throwable) {
                    return null;
                }
            }
            if (!$response->ok()) {
                return null;
            }
            $rate = self::parseRate($response->body, $to);
            if ($rate === null) {
                return null;
            }
            Cache::shared()->set(self::cacheKey($from, $to), $rate, self::RATES_TTL);
        }

        $value = $amount * $rate['rate'];

        return new Infobox(
            self::money($amount) . ' ' . $from . ' to ' . $to,
            self::money($amount) . ' ' . $from . ' = ' . self::money($value) . ' ' . $to,
            'https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/html/index.en.html',
            null,
            'Currency',
            [
                ['label' => 'Rate', 'value' => '1 ' . $from . ' = ' . rtrim(rtrim(number_format($rate['rate'], 6, '.', ''), '0'), '.') . ' ' . $to],
                ['label' => 'Rate date', 'value' => $rate['date']],
                ['label' => 'Source', 'value' => 'European Central Bank reference rates'],
            ],
            self::money($value) . ' ' . $to,
        );
    }

    public function parseQuery(string $query): ?array
    {
        $query = trim(preg_replace('/\s+/u', ' ', strtolower($query)) ?? '');
        if ($query === '' || strlen($query) > 60) {
            return null;
        }
        $unit = '([a-z$€£¥₹₩.]{1,3}\$?|[a-zł ]{3,20}?)';
        $patterns = [
            '/^(?:convert\s+)?(\d+(?:[.,]\d+)?)\s*' . $unit . '\s+(?:to|in|into)\s+' . $unit . '\??$/u',
            '/^(?:convert\s+)?([$€£¥₹₩])\s*(\d+(?:[.,]\d+)?)\s+(?:to|in|into)\s+' . $unit . '\??$/u',
        ];
        if (preg_match($patterns[0], $query, $match) === 1) {
            [$amount, $from, $to] = [$match[1], $match[2], $match[3]];
        } elseif (preg_match($patterns[1], $query, $match) === 1) {
            [$from, $amount, $to] = [$match[1], $match[2], $match[3]];
        } else {
            return null;
        }

        $from = self::code($from);
        $to = self::code($to);
        if ($from === null || $to === null || $from === $to) {
            return null;
        }

        return [(float) str_replace(',', '.', $amount), $from, $to];
    }

    private static function code(string $value): ?string
    {
        $value = trim($value);
        if (isset(self::ALIASES[$value])) {
            return self::ALIASES[$value];
        }
        $upper = strtoupper($value);

        return in_array($upper, self::CODES, true) ? $upper : null;
    }

    private static function ratesRequest(string $from, string $to): HttpRequest
    {
        return new HttpRequest(
            'GET',
            'https://api.frankfurter.dev/v1/latest?' . http_build_query(['base' => $from, 'symbols' => $to], '', '&', PHP_QUERY_RFC3986),
            ['Accept: application/json'],
        );
    }

    private static function parseRate(string $body, string $to): ?array
    {
        $data = json_decode($body, true);
        $rate = is_array($data) ? ($data['rates'][$to] ?? null) : null;
        if (!is_numeric($rate)) {
            return null;
        }
        $date = (string) ($data['date'] ?? '');

        return ['rate' => (float) $rate, 'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : 'latest'];
    }

    private static function cachedRate(string $from, string $to): ?array
    {
        $cached = Cache::shared()->get(self::cacheKey($from, $to));

        return is_array($cached) && isset($cached['rate'], $cached['date']) ? $cached : null;
    }

    private static function cacheKey(string $from, string $to): string
    {
        return 'fx|' . $from . '|' . $to;
    }

    private static function money(float $value): string
    {
        return number_format($value, abs($value) >= 1 || $value == 0.0 ? 2 : 6, '.', ',');
    }
}
