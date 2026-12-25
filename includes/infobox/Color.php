<?php

declare(strict_types=1);

namespace Searcher;

final class ColorInfobox implements InfoboxSource
{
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
        $rgb = $this->parse($query);
        if ($rgb === null) {
            return null;
        }

        [$red, $green, $blue] = $rgb;
        $hex = sprintf('#%02x%02x%02x', $red, $green, $blue);
        [$hue, $saturation, $lightness] = self::toHsl($red, $green, $blue);

        return new Infobox(
            'Color ' . $hex,
            '',
            '',
            null,
            'Color',
            [
                ['label' => 'HEX', 'value' => $hex],
                ['label' => 'RGB', 'value' => "rgb({$red}, {$green}, {$blue})"],
                ['label' => 'HSL', 'value' => "hsl({$hue}, {$saturation}%, {$lightness}%)"],
            ],
            '',
            $hex,
        );
    }

    public function parse(string $query): ?array
    {
        $query = strtolower(trim($query));
        if (preg_match('/^(?:(?:colou?r|hex)\s+#?|#)([0-9a-f]{6}|[0-9a-f]{3})$/', $query, $match) === 1) {
            $hex = strlen($match[1]) === 3 ? preg_replace('/(.)/', '$1$1', $match[1]) : $match[1];

            return array_map('hexdec', str_split($hex, 2));
        }
        if (preg_match('/^(?:colou?r\s+)?rgb\(\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*\)$/', $query, $match) === 1) {
            $rgb = array_map('intval', array_slice($match, 1));

            return max($rgb) <= 255 ? $rgb : null;
        }
        if (preg_match('/^(?:colou?r\s+)?hsl\(\s*(\d{1,3})(?:deg)?\s*[,\s]\s*(\d{1,3})%?\s*[,\s]\s*(\d{1,3})%?\s*\)$/', $query, $match) === 1) {
            [$hue, $saturation, $lightness] = array_map('intval', array_slice($match, 1));

            return $hue <= 360 && $saturation <= 100 && $lightness <= 100
                ? self::fromHsl($hue, $saturation / 100, $lightness / 100)
                : null;
        }

        return null;
    }

    private static function toHsl(int $red, int $green, int $blue): array
    {
        [$r, $g, $b] = [$red / 255, $green / 255, $blue / 255];
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;
        $lightness = ($max + $min) / 2;
        if ($delta == 0) {
            return [0, 0, (int) round($lightness * 100)];
        }

        $hue = match (true) {
            $max === $r => fmod(($g - $b) / $delta + 6, 6),
            $max === $g => ($b - $r) / $delta + 2,
            default => ($r - $g) / $delta + 4,
        };

        return [
            (int) round($hue * 60) % 360,
            (int) round($delta / (1 - abs(2 * $lightness - 1)) * 100),
            (int) round($lightness * 100),
        ];
    }

    private static function fromHsl(int $hue, float $saturation, float $lightness): array
    {
        $spread = $saturation * min($lightness, 1 - $lightness);
        $channel = static function (int $offset) use ($hue, $lightness, $spread): int {
            $position = fmod($offset + $hue / 30, 12);

            return (int) round(255 * ($lightness - $spread * max(-1, min($position - 3, 9 - $position, 1))));
        };

        return [$channel(0), $channel(8), $channel(4)];
    }
}
