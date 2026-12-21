<?php

declare(strict_types=1);

namespace Searcher;

final class CalculatorInfobox implements InfoboxSource
{
    public function matches(string $query): bool
    {
        $query = trim($query);
        if ($query === '' || strlen($query) > 80) {
            return false;
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*%\s*of\s*(\d+(?:\.\d+)?)$/i', $query) === 1) {
            return true;
        }
        if (preg_match('/\d/', $query) !== 1 || preg_match('/[+\-*\/^]/', $query) !== 1) {
            return false;
        }
        if (self::looksLikeIdentifier($query)) {
            return false;
        }

        return preg_match('/^[0-9+\-*\/().\s^]+$/', $query) === 1;
    }

    public function request(string $query): ?HttpRequest
    {
        return null;
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        return $this->box($query);
    }

    private static function looksLikeIdentifier(string $query): bool
    {
        $query = trim($query);

        return preg_match('/^\d+(?:-\d+){2,}$/', $query) === 1
            || preg_match('/^\d{3}-\d{4}$/', $query) === 1
            || preg_match('/^\(\d{3}\)\s*\d{3}-\d{4}$/', $query) === 1
            || preg_match('/^\+?\d{1,3}[\s-]\d{2,4}[\s-]\d{3,4}(?:[\s-]\d{3,4})?$/', $query) === 1
            || preg_match('/^\d{1,2}\/\d{1,2}\/\d{2,4}$/', $query) === 1
            || preg_match('/^\d{4}-\d{2}$/', $query) === 1;
    }

    public function evaluate(string $query): ?string
    {
        $query = trim($query);
        if (preg_match('/^(\d+(?:\.\d+)?)\s*%\s*of\s*(\d+(?:\.\d+)?)$/i', $query, $match) === 1) {
            return self::format(((float) $match[1] / 100.0) * (float) $match[2]);
        }
        $tokens = $this->tokenize($query);
        if ($tokens === null) {
            return null;
        }
        $rpn = $this->toRpn($tokens);
        if ($rpn === null) {
            return null;
        }
        $value = $this->evalRpn($rpn);
        if ($value === null || !is_finite($value)) {
            return null;
        }

        return self::format($value);
    }

    private function box(string $query): ?Infobox
    {
        $result = $this->evaluate($query);
        if ($result === null) {
            return null;
        }
        $expr = HtmlDocument::plain(trim($query));
        $link = 'https://www.wolframalpha.com/input?i=' . rawurlencode($expr);

        return new Infobox(
            $expr,
            $expr . ' = ' . $result,
            $link,
            null,
            'Calculator',
            [],
            $result,
        );
    }

    private function tokenize(string $expr): ?array
    {
        $tokens = [];
        $length = strlen($expr);
        $i = 0;
        $prev = '';
        while ($i < $length) {
            $char = $expr[$i];
            if ($char === ' ' || $char === "\t") {
                $i++;
                continue;
            }
            if (ctype_digit($char) || ($char === '.' && $i + 1 < $length && ctype_digit($expr[$i + 1]))) {
                $start = $i;
                $dot = 0;
                while ($i < $length && (ctype_digit($expr[$i]) || $expr[$i] === '.')) {
                    if ($expr[$i] === '.') {
                        $dot++;
                        if ($dot > 1) {
                            return null;
                        }
                    }
                    $i++;
                }
                $tokens[] = substr($expr, $start, $i - $start);
                $prev = 'n';
                continue;
            }
            if ($char === '-' && ($prev === '' || $prev === 'o' || $prev === '(')) {
                $tokens[] = 'u-';
                $prev = 'o';
                $i++;
                continue;
            }
            if (str_contains('+-*/^()', $char)) {
                $tokens[] = $char;
                $prev = $char === '(' || $char === ')' ? $char : 'o';
                $i++;
                continue;
            }

            return null;
        }

        return $tokens === [] ? null : $tokens;
    }

    private function toRpn(array $tokens): ?array
    {
        $output = [];
        $ops = [];
        $precedence = ['u-' => 4, '^' => 3, '*' => 2, '/' => 2, '+' => 1, '-' => 1];
        $right = ['u-' => true, '^' => true];

        foreach ($tokens as $token) {
            if (is_numeric($token)) {
                $output[] = $token;
                continue;
            }
            if ($token === '(') {
                $ops[] = $token;
                continue;
            }
            if ($token === ')') {
                while ($ops !== [] && end($ops) !== '(') {
                    $output[] = array_pop($ops);
                }
                if ($ops === [] || array_pop($ops) !== '(') {
                    return null;
                }
                continue;
            }
            while ($ops !== []) {
                $top = end($ops);
                if ($top === '(' || !isset($precedence[$top], $precedence[$token])) {
                    break;
                }
                $take = ($right[$token] ?? false)
                    ? $precedence[$top] > $precedence[$token]
                    : $precedence[$top] >= $precedence[$token];
                if (!$take) {
                    break;
                }
                $output[] = array_pop($ops);
            }
            $ops[] = $token;
        }
        while ($ops !== []) {
            $op = array_pop($ops);
            if ($op === '(' || $op === ')') {
                return null;
            }
            $output[] = $op;
        }

        return $output;
    }

    private function evalRpn(array $rpn): ?float
    {
        $stack = [];
        foreach ($rpn as $token) {
            if (is_numeric($token)) {
                $stack[] = (float) $token;
                continue;
            }
            if ($token === 'u-') {
                if ($stack === []) {
                    return null;
                }
                $stack[] = -1 * array_pop($stack);
                continue;
            }
            if (count($stack) < 2) {
                return null;
            }
            $b = array_pop($stack);
            $a = array_pop($stack);
            $stack[] = match ($token) {
                '+' => $a + $b,
                '-' => $a - $b,
                '*' => $a * $b,
                '/' => $b == 0.0 ? null : $a / $b,
                '^' => $a ** $b,
                default => null,
            };
            if (end($stack) === null) {
                return null;
            }
        }

        return count($stack) === 1 ? $stack[0] : null;
    }

    public static function format(float $value): string
    {
        if (abs($value) < 1e15 && abs($value - round($value)) < 1e-10) {
            return (string) (int) round($value);
        }
        if (abs($value) >= 1e15) {
            return str_replace('+', '', sprintf('%.12g', $value));
        }

        $text = rtrim(rtrim(sprintf('%.10f', $value), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
