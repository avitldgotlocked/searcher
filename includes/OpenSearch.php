<?php

declare(strict_types=1);

namespace Searcher;

final class OpenSearch
{
    public const PLACEHOLDER = 'https://example.org';

    public static function origin(string $host): string
    {
        $host = trim($host);
        if ($host === '') {
            return self::PLACEHOLDER;
        }
        if (!preg_match('#^https?://#i', $host)) {
            $host = 'https://' . $host;
        }

        return rtrim($host, '/');
    }

    public static function document(string $host, string $template): string
    {
        return str_replace(self::PLACEHOLDER, self::origin($host), $template);
    }
}
