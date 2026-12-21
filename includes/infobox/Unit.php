<?php

declare(strict_types=1);

namespace Searcher;

final class UnitInfobox implements InfoboxSource
{
    private const UNITS = [
        'length' => [
            'mm' => [0.001, 'millimetres'],
            'cm' => [0.01, 'centimetres'],
            'm' => [1.0, 'metres'],
            'km' => [1000.0, 'kilometres'],
            'in' => [0.0254, 'inches'],
            'ft' => [0.3048, 'feet'],
            'yd' => [0.9144, 'yards'],
            'mi' => [1609.344, 'miles'],
            'nmi' => [1852.0, 'nautical miles'],
        ],
        'mass' => [
            'mg' => [0.000001, 'milligrams'],
            'g' => [0.001, 'grams'],
            'kg' => [1.0, 'kilograms'],
            't' => [1000.0, 'tonnes'],
            'oz' => [0.028349523125, 'ounces'],
            'lb' => [0.45359237, 'pounds'],
            'st' => [6.35029318, 'stone'],
        ],
        'volume' => [
            'ml' => [0.001, 'millilitres'],
            'l' => [1.0, 'litres'],
            'tsp' => [0.00492892159375, 'teaspoons'],
            'tbsp' => [0.01478676478125, 'tablespoons'],
            'floz' => [0.0295735295625, 'US fluid ounces'],
            'cup' => [0.2365882365, 'US cups'],
            'pt' => [0.473176473, 'US pints'],
            'qt' => [0.946352946, 'US quarts'],
            'gal' => [3.785411784, 'US gallons'],
            'm3' => [1000.0, 'cubic metres'],
        ],
        'speed' => [
            'kmh' => [0.277777777778, 'km/h'],
            'mph' => [0.44704, 'mph'],
            'ms' => [1.0, 'm/s'],
            'kn' => [0.514444444444, 'knots'],
        ],
        'data' => [
            'bit' => [0.125, 'bits'],
            'b' => [1.0, 'bytes'],
            'kb' => [1000.0, 'kilobytes'],
            'mb' => [1000000.0, 'megabytes'],
            'gb' => [1000000000.0, 'gigabytes'],
            'tb' => [1000000000000.0, 'terabytes'],
            'kib' => [1024.0, 'kibibytes'],
            'mib' => [1048576.0, 'mebibytes'],
            'gib' => [1073741824.0, 'gibibytes'],
            'tib' => [1099511627776.0, 'tebibytes'],
        ],
        'time' => [
            'ms_time' => [0.001, 'milliseconds'],
            's' => [1.0, 'seconds'],
            'min' => [60.0, 'minutes'],
            'h' => [3600.0, 'hours'],
            'day' => [86400.0, 'days'],
            'week' => [604800.0, 'weeks'],
            'year' => [31557600.0, 'years'],
        ],
        'area' => [
            'm2' => [1.0, 'square metres'],
            'km2' => [1000000.0, 'square kilometres'],
            'ft2' => [0.09290304, 'square feet'],
            'mi2' => [2589988.110336, 'square miles'],
            'ha' => [10000.0, 'hectares'],
            'acre' => [4046.8564224, 'acres'],
        ],
        'temperature' => [
            'c' => [0.0, 'degrees Celsius'],
            'f' => [0.0, 'degrees Fahrenheit'],
            'k' => [0.0, 'kelvin'],
        ],
    ];

    private const ALIASES = [
        'millimeter' => 'mm', 'millimeters' => 'mm', 'millimetre' => 'mm', 'millimetres' => 'mm',
        'centimeter' => 'cm', 'centimeters' => 'cm', 'centimetre' => 'cm', 'centimetres' => 'cm',
        'meter' => 'm', 'meters' => 'm', 'metre' => 'm', 'metres' => 'm',
        'kilometer' => 'km', 'kilometers' => 'km', 'kilometre' => 'km', 'kilometres' => 'km',
        'inch' => 'in', 'inches' => 'in', '"' => 'in',
        'foot' => 'ft', 'feet' => 'ft', "'" => 'ft',
        'yard' => 'yd', 'yards' => 'yd',
        'mile' => 'mi', 'miles' => 'mi',
        'nautical mile' => 'nmi', 'nautical miles' => 'nmi',
        'milligram' => 'mg', 'milligrams' => 'mg',
        'gram' => 'g', 'grams' => 'g',
        'kilogram' => 'kg', 'kilograms' => 'kg', 'kilo' => 'kg', 'kilos' => 'kg', 'kgs' => 'kg',
        'tonne' => 't', 'tonnes' => 't', 'metric ton' => 't', 'metric tons' => 't',
        'ounce' => 'oz', 'ounces' => 'oz',
        'pound' => 'lb', 'pounds' => 'lb', 'lbs' => 'lb',
        'stone' => 'st', 'stones' => 'st',
        'milliliter' => 'ml', 'milliliters' => 'ml', 'millilitre' => 'ml', 'millilitres' => 'ml',
        'liter' => 'l', 'liters' => 'l', 'litre' => 'l', 'litres' => 'l',
        'teaspoon' => 'tsp', 'teaspoons' => 'tsp',
        'tablespoon' => 'tbsp', 'tablespoons' => 'tbsp',
        'fl oz' => 'floz', 'fluid ounce' => 'floz', 'fluid ounces' => 'floz',
        'cups' => 'cup',
        'pint' => 'pt', 'pints' => 'pt',
        'quart' => 'qt', 'quarts' => 'qt',
        'gallon' => 'gal', 'gallons' => 'gal',
        'cubic meter' => 'm3', 'cubic meters' => 'm3', 'cubic metre' => 'm3', 'cubic metres' => 'm3', 'm³' => 'm3',
        'km/h' => 'kmh', 'kph' => 'kmh', 'kmph' => 'kmh', 'kilometers per hour' => 'kmh', 'kilometres per hour' => 'kmh',
        'miles per hour' => 'mph',
        'm/s' => 'ms', 'meters per second' => 'ms', 'metres per second' => 'ms',
        'knot' => 'kn', 'knots' => 'kn', 'kt' => 'kn',
        'bits' => 'bit',
        'byte' => 'b', 'bytes' => 'b',
        'kilobyte' => 'kb', 'kilobytes' => 'kb',
        'megabyte' => 'mb', 'megabytes' => 'mb',
        'gigabyte' => 'gb', 'gigabytes' => 'gb',
        'terabyte' => 'tb', 'terabytes' => 'tb',
        'kibibyte' => 'kib', 'kibibytes' => 'kib',
        'mebibyte' => 'mib', 'mebibytes' => 'mib',
        'gibibyte' => 'gib', 'gibibytes' => 'gib',
        'tebibyte' => 'tib', 'tebibytes' => 'tib',
        'millisecond' => 'ms_time', 'milliseconds' => 'ms_time',
        'sec' => 's', 'secs' => 's', 'second' => 's', 'seconds' => 's',
        'mins' => 'min', 'minute' => 'min', 'minutes' => 'min',
        'hr' => 'h', 'hrs' => 'h', 'hour' => 'h', 'hours' => 'h',
        'days' => 'day', 'd' => 'day',
        'weeks' => 'week', 'wk' => 'week',
        'years' => 'year', 'yr' => 'year', 'yrs' => 'year',
        'sq m' => 'm2', 'square meter' => 'm2', 'square meters' => 'm2', 'square metre' => 'm2', 'square metres' => 'm2', 'm²' => 'm2',
        'sq km' => 'km2', 'square kilometer' => 'km2', 'square kilometers' => 'km2', 'square kilometre' => 'km2', 'square kilometres' => 'km2', 'km²' => 'km2',
        'sq ft' => 'ft2', 'square foot' => 'ft2', 'square feet' => 'ft2', 'ft²' => 'ft2',
        'sq mi' => 'mi2', 'square mile' => 'mi2', 'square miles' => 'mi2', 'mi²' => 'mi2',
        'hectare' => 'ha', 'hectares' => 'ha',
        'acres' => 'acre',
        '°c' => 'c', 'celsius' => 'c', 'degrees celsius' => 'c', 'centigrade' => 'c',
        '°f' => 'f', 'fahrenheit' => 'f', 'degrees fahrenheit' => 'f',
        'kelvin' => 'k', 'kelvins' => 'k',
    ];

    public function matches(string $query): bool
    {
        return $this->parseQuery($query) !== null;
    }

    public function request(string $query): ?HttpRequest
    {
        return null;
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        $parsed = $this->parseQuery($query);
        if ($parsed === null) {
            return null;
        }
        [$amount, $from, $to, $dimension] = $parsed;
        $value = $this->convert($amount, $from, $to, $dimension);
        if ($value === null || !is_finite($value)) {
            return null;
        }

        $fromLabel = self::UNITS[$dimension][$from][1];
        $toLabel = self::UNITS[$dimension][$to][1];
        $amountText = self::format($amount);
        $valueText = self::format($value);

        return new Infobox(
            $amountText . ' ' . $fromLabel . ' in ' . $toLabel,
            $amountText . ' ' . $fromLabel . ' = ' . $valueText . ' ' . $toLabel,
            'https://www.wolframalpha.com/input?i=' . rawurlencode(trim($query)),
            null,
            'Unit converter',
            [['label' => 'Quantity', 'value' => ucfirst($dimension)]],
            $valueText . ' ' . $toLabel,
        );
    }

    public function convert(float $amount, string $from, string $to, string $dimension): ?float
    {
        if ($dimension === 'temperature') {
            $kelvin = match ($from) {
                'c' => $amount + 273.15,
                'f' => ($amount - 32) * 5 / 9 + 273.15,
                'k' => $amount,
                default => null,
            };
            if ($kelvin === null) {
                return null;
            }

            return match ($to) {
                'c' => $kelvin - 273.15,
                'f' => ($kelvin - 273.15) * 9 / 5 + 32,
                'k' => $kelvin,
                default => null,
            };
        }

        $fromFactor = self::UNITS[$dimension][$from][0] ?? null;
        $toFactor = self::UNITS[$dimension][$to][0] ?? null;
        if ($fromFactor === null || $toFactor === null || $toFactor == 0.0) {
            return null;
        }

        return $amount * $fromFactor / $toFactor;
    }

    public function parseQuery(string $query): ?array
    {
        $query = strtolower(trim($query));
        if ($query === '' || strlen($query) > 80) {
            return null;
        }
        if (preg_match('/^(?:convert\s+)?(-?\d+(?:[.,]\d+)?)\s*([a-z°²³"\'\/][a-z°²³\/ ]*?)\s+(?:to|in|into|as)\s+([a-z°²³"\'\/][a-z°²³\/ ]*?)\??$/u', $query, $match) !== 1) {
            return null;
        }
        $from = self::canonical($match[2]);
        $to = self::canonical($match[3]);
        if ($from === null || $to === null || $from === $to) {
            return null;
        }
        $fromDim = self::dimensionOf($from);
        $toDim = self::dimensionOf($to);
        if ($fromDim === null || $fromDim !== $toDim) {
            return null;
        }

        return [(float) str_replace(',', '.', $match[1]), $from, $to, $fromDim];
    }

    private static function canonical(string $unit): ?string
    {
        $unit = trim(preg_replace('/\s+/u', ' ', $unit) ?? $unit);
        $unit = preg_replace('/^degrees? (?=[cfk]$)/', '', $unit) ?? $unit;
        if ($unit === 'ms') {
            return 'ms';
        }
        if (isset(self::ALIASES[$unit])) {
            return self::ALIASES[$unit];
        }
        foreach (self::UNITS as $units) {
            if (isset($units[$unit]) && $unit !== 'ms_time') {
                return $unit;
            }
        }

        return null;
    }

    private static function dimensionOf(string $unit): ?string
    {
        foreach (self::UNITS as $dimension => $units) {
            if (isset($units[$unit])) {
                return $dimension;
            }
        }

        return null;
    }

    private static function format(float $value): string
    {
        if (abs($value) >= 1e15 || (abs($value) < 1e-6 && $value != 0.0)) {
            return str_replace('+', '', sprintf('%.6g', $value));
        }
        $decimals = abs($value) >= 100 ? 2 : (abs($value) >= 1 ? 4 : 6);
        $text = number_format($value, $decimals, '.', ',');
        if (str_contains($text, '.')) {
            $text = rtrim(rtrim($text, '0'), '.');
        }

        return $text === '-0' ? '0' : $text;
    }
}
