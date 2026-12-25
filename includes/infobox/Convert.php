<?php

declare(strict_types=1);

namespace Searcher;

final class ConvertInfobox implements InfoboxSource
{
    private const RATES_TTL = 3600;

    private const UNITS = [
        'length' => [
            'nm' => [1e-9, 'nanometre', 'nanometer'],
            'mm' => [0.001, 'millimetre', 'millimeter'],
            'cm' => [0.01, 'centimetre', 'centimeter'],
            'm' => [1.0, 'metre', 'meter'],
            'km' => [1000.0, 'kilometre', 'kilometer', 'kms'],
            'in' => [0.0254, 'inch', 'inches', '"'],
            'ft' => [0.3048, 'foot', 'feet', "'"],
            'yd' => [0.9144, 'yard'],
            'mi' => [1609.344, 'mile'],
            'nmi' => [1852.0, 'nautical mile'],
        ],
        'mass' => [
            'mg' => [1e-6, 'milligram'],
            'g' => [0.001, 'gram'],
            'kg' => [1.0, 'kilogram', 'kilo', 'kgs'],
            't' => [1000.0, 'tonne', 'metric ton'],
            'oz' => [0.028349523125, 'ounce'],
            'lb' => [0.45359237, 'pound', 'lbs'],
            'st' => [6.35029318, 'stone'],
        ],
        'volume' => [
            'ml' => [0.001, 'millilitre', 'milliliter'],
            'l' => [1.0, 'litre', 'liter'],
            'tsp' => [0.00492892159375, 'teaspoon'],
            'tbsp' => [0.01478676478125, 'tablespoon'],
            'fl oz' => [0.0295735295625, 'fluid ounce', 'floz'],
            'cup' => [0.2365882365, 'cups'],
            'pt' => [0.473176473, 'pint'],
            'qt' => [0.946352946, 'quart'],
            'gal' => [3.785411784, 'gallon'],
            'm³' => [1000.0, 'm3', 'cubic metre', 'cubic meter'],
        ],
        'area' => [
            'm²' => [1.0, 'm2', 'sqm', 'sq m', 'square metre', 'square meter'],
            'km²' => [1e6, 'km2', 'sq km', 'square kilometre', 'square kilometer'],
            'ft²' => [0.09290304, 'ft2', 'sqft', 'sq ft', 'square foot', 'square feet'],
            'mi²' => [2589988.110336, 'mi2', 'sq mi', 'square mile'],
            'acre' => [4046.8564224, 'acres'],
            'ha' => [10000.0, 'hectare'],
        ],
        'speed' => [
            'm/s' => [1.0, 'mps', 'metres per second', 'meters per second'],
            'km/h' => [0.2777777777777778, 'kph', 'kmh', 'kmph', 'kilometres per hour', 'kilometers per hour'],
            'mph' => [0.44704, 'miles per hour'],
            'kn' => [0.5144444444444445, 'knot', 'kt'],
        ],
        'time' => [
            'ms' => [0.001, 'millisecond'],
            's' => [1.0, 'sec', 'second', 'secs'],
            'min' => [60.0, 'minute', 'mins'],
            'h' => [3600.0, 'hour', 'hr', 'hrs'],
            'd' => [86400.0, 'day'],
            'wk' => [604800.0, 'week'],
            'yr' => [31557600.0, 'year'],
        ],
        'data' => [
            'bit' => [0.125],
            'B' => [1.0, 'byte'],
            'KB' => [1e3, 'kilobyte'],
            'MB' => [1e6, 'megabyte'],
            'GB' => [1e9, 'gigabyte'],
            'TB' => [1e12, 'terabyte'],
            'KiB' => [1024.0, 'kibibyte'],
            'MiB' => [1048576.0, 'mebibyte'],
            'GiB' => [1073741824.0, 'gibibyte'],
            'TiB' => [1099511627776.0, 'tebibyte'],
        ],
        'energy' => [
            'J' => [1.0, 'joule'],
            'kJ' => [1000.0, 'kilojoule'],
            'cal' => [4.184, 'calorie'],
            'kcal' => [4184.0, 'kilocalorie'],
            'Wh' => [3600.0, 'watt hour'],
            'kWh' => [3.6e6, 'kilowatt hour'],
        ],
        'pressure' => [
            'Pa' => [1.0, 'pascal'],
            'kPa' => [1000.0, 'kilopascal'],
            'bar' => [100000.0, 'bars'],
            'psi' => [6894.757293168],
            'atm' => [101325.0, 'atmosphere'],
        ],
        'temperature' => [
            '°C' => [1.0, 'c', 'celsius', 'centigrade', 'degrees celsius', 'degrees c'],
            '°F' => [1.0, 'f', 'fahrenheit', 'degrees fahrenheit', 'degrees f'],
            'K' => [1.0, 'kelvin'],
        ],
    ];

    private const CURRENCIES = [
        'AUD' => ['australian dollar', 'a$'],
        'BRL' => ['brazilian real', 'real', 'reais'],
        'CAD' => ['canadian dollar', 'c$'],
        'CHF' => ['swiss franc', 'franc'],
        'CNY' => ['yuan', 'renminbi', 'rmb'],
        'CZK' => ['czech koruna'],
        'DKK' => ['danish krone'],
        'EUR' => ['euro', '€'],
        'GBP' => ['pound', 'british pound', 'pound sterling', 'quid', '£'],
        'HKD' => ['hong kong dollar'],
        'HUF' => ['hungarian forint', 'forint'],
        'IDR' => ['indonesian rupiah', 'rupiah'],
        'ILS' => ['shekel', 'israeli shekel', '₪'],
        'INR' => ['indian rupee', 'rupee', '₹'],
        'ISK' => ['icelandic krona'],
        'JPY' => ['yen', 'japanese yen', '¥'],
        'KRW' => ['won', 'korean won', '₩'],
        'MXN' => ['mexican peso'],
        'MYR' => ['ringgit', 'malaysian ringgit'],
        'NOK' => ['norwegian krone', 'krone', 'kroner'],
        'NZD' => ['new zealand dollar'],
        'PHP' => ['philippine peso'],
        'PLN' => ['zloty', 'złoty', 'polish zloty'],
        'RON' => ['romanian leu'],
        'SEK' => ['swedish krona', 'krona', 'kronor', 'kr'],
        'SGD' => ['singapore dollar'],
        'THB' => ['baht', 'thai baht'],
        'TRY' => ['turkish lira', 'lira'],
        'USD' => ['dollar', 'us dollar', 'buck', 'us$', '$'],
        'ZAR' => ['rand', 'south african rand'],
    ];

    public function matches(string $query): bool
    {
        return $this->parse($query) !== null;
    }

    public function request(string $query): ?HttpRequest
    {
        return null;
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        $request = $this->parse($query);
        if ($request === null) {
            return null;
        }

        return $request['kind'] === 'currency'
            ? $this->currency($http, $request)
            : $this->unit($request);
    }

    public function parse(string $query): ?array
    {
        $query = trim($query);
        if (strlen($query) > 80) {
            return null;
        }
        if (preg_match('/^(?:convert\s+|how\s+much\s+is\s+)?([€£$¥₹₪₩])\s*(\d[\d,]*(?:\.\d+)?)(.*)$/iu', $query, $match) === 1) {
            $query = $match[2] . ' ' . $match[1] . $match[3];
        }
        $pattern = '/^(?:convert\s+|how\s+much\s+is\s+)?(-?\d[\d,]*(?:\.\d+)?|-?\.\d+)?\s*(\D.*?)\s+(?:to|in|into|as)\s+(\D+?)\s*\??$/iu';
        if (preg_match($pattern, $query, $match) !== 1) {
            return null;
        }

        $hasAmount = $match[1] !== '';
        $amount = $hasAmount ? self::amount($match[1]) : 1.0;
        if (!is_finite($amount) || abs($amount) > 1e15) {
            return null;
        }

        $from = self::currencyCode($match[2]);
        $to = self::currencyCode($match[3]);
        $unit = $hasAmount ? self::unitPair($match[2], $match[3]) : null;
        if ($unit !== null) {
            return ['kind' => 'unit', 'amount' => $amount, ...$unit];
        }
        if ($from !== null && $to !== null && $from !== $to && $amount >= 0) {
            return ['kind' => 'currency', 'amount' => $amount, 'from' => $from, 'to' => $to];
        }

        return null;
    }

    private static function amount(string $text): float
    {
        $decimalComma = preg_match('/^-?\d+,(?:\d{1,2}|\d{4,})$/', $text) === 1 || preg_match('/^-?0,\d+$/', $text) === 1;

        return (float) str_replace(',', $decimalComma ? '.' : '', $text);
    }

    public static function format(float $value): string
    {
        if ($value == 0.0) {
            return '0';
        }
        $size = abs($value);
        if ($size >= 1e15 || $size < 1e-6) {
            return sprintf('%.6g', $value);
        }
        $decimals = max(0, min(10, 5 - (int) floor(log10($size))));
        $text = number_format($value, $decimals, '.', ',');

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    private function unit(array $request): Infobox
    {
        $result = $request['category'] === 'temperature'
            ? self::temperature($request['amount'], $request['from'], $request['to'])
            : $request['amount'] * $request['fromFactor'] / $request['toFactor'];
        $left = self::format($request['amount']) . ' ' . $request['from'];
        $right = self::format($result) . ' ' . $request['to'];

        return new Infobox($left, $left . ' = ' . $right, '', null, 'Unit converter', [], $right);
    }

    private function currency(HttpClient $http, array $request): ?Infobox
    {
        $key = 'fx|' . $request['from'] . '|' . $request['to'];
        $data = Cache::shared()->get($key);
        $cached = is_array($data);
        if (!$cached) {
            $response = $http->send(new HttpRequest(
                'GET',
                'https://api.frankfurter.dev/v1/latest?' . http_build_query(['base' => $request['from'], 'symbols' => $request['to']]),
                ['Accept: application/json'],
            ));
            $data = $response->ok() ? json_decode($response->body, true) : null;
        }
        $rate = is_array($data) ? ($data['rates'][$request['to']] ?? null) : null;
        if (!is_numeric($rate) || $rate <= 0) {
            return null;
        }
        if (!$cached) {
            Cache::shared()->set($key, $data, self::RATES_TTL);
        }

        $value = $request['amount'] * (float) $rate;
        $right = ($value >= 0.01 ? number_format($value, 2) : self::format($value)) . ' ' . $request['to'];

        return new Infobox(
            self::format($request['amount']) . ' ' . $request['from'],
            'Reference rate, so banks and card providers may charge a different one.',
            'https://frankfurter.dev/',
            null,
            'Currency converter',
            [
                ['label' => 'Rate', 'value' => '1 ' . $request['from'] . ' = ' . self::format((float) $rate) . ' ' . $request['to']],
                ['label' => 'Updated', 'value' => (string) ($data['date'] ?? '')],
                ['label' => 'Source', 'value' => 'European Central Bank'],
            ],
            $right,
        );
    }

    private static function unitPair(string $from, string $to): ?array
    {
        foreach (self::UNITS as $category => $units) {
            $left = self::findUnit($units, $from);
            $right = self::findUnit($units, $to);
            if ($left !== null && $right !== null) {
                return [
                    'category' => $category,
                    'from' => $left,
                    'to' => $right,
                    'fromFactor' => $units[$left][0],
                    'toFactor' => $units[$right][0],
                ];
            }
        }

        return null;
    }

    private static function findUnit(array $units, string $name): ?string
    {
        $name = self::normalizeName($name);
        foreach ($units as $symbol => $definition) {
            foreach ([$symbol, ...array_slice($definition, 1)] as $alias) {
                $alias = self::normalizeName((string) $alias);
                if ($name === $alias || (strlen($alias) > 2 && $name === $alias . 's')) {
                    return (string) $symbol;
                }
            }
        }

        return null;
    }

    private static function currencyCode(string $name): ?string
    {
        $name = self::normalizeName($name);
        foreach (self::CURRENCIES as $code => $aliases) {
            if ($name === strtolower($code)) {
                return $code;
            }
            foreach ($aliases as $alias) {
                if ($name === $alias || $name === $alias . 's') {
                    return $code;
                }
            }
        }

        return null;
    }

    private static function normalizeName(string $name): string
    {
        $name = mb_strtolower(trim($name), 'UTF-8');

        return preg_replace('/\s+/u', ' ', $name) ?? $name;
    }

    private static function temperature(float $value, string $from, string $to): float
    {
        $celsius = match ($from) {
            '°F' => ($value - 32) * 5 / 9,
            'K' => $value - 273.15,
            default => $value,
        };

        return match ($to) {
            '°F' => $celsius * 9 / 5 + 32,
            'K' => $celsius + 273.15,
            default => $celsius,
        };
    }
}
