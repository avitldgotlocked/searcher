<?php

declare(strict_types=1);

namespace Searcher;

final class Settings
{
    public const COOKIE = 'searcher_primary';
    public const PREFS_COOKIE = 'searcher_prefs';
    public const DEFAULT_PRIMARY = Engines::GOOGLE_CSE;
    public const ENV_DEFAULT_PRIMARY = 'SEARCHER_DEFAULT_PRIMARY';
    public const ENV_DEFAULT_IMAGE = 'SEARCHER_DEFAULT_IMAGE_ENGINE';
    public const ENV_DEFAULT_NEWS = 'SEARCHER_DEFAULT_NEWS_ENGINE';
    public const ENV_DEFAULT_FORUMS = 'SEARCHER_DEFAULT_FORUM_ENGINES';
    public const ENV_DEFAULT_FALLBACK = 'SEARCHER_DEFAULT_FALLBACK';
    public const DEFAULT_FALLBACK = Engines::DUCKDUCKGO;

    public const SAFESEARCH_OFF = 'off';
    public const SAFESEARCH_MODERATE = 'moderate';
    public const SAFESEARCH_STRICT = 'strict';

    public const SAFESEARCH = [
        self::SAFESEARCH_OFF,
        self::SAFESEARCH_MODERATE,
        self::SAFESEARCH_STRICT,
    ];

    public const THEME_BLUE = 'blue';
    public const THEME_PURPLE = 'purple';
    public const THEME_GREEN = 'green';
    public const DEFAULT_THEME = self::THEME_BLUE;

    public const THEMES = [
        self::THEME_BLUE,
        self::THEME_PURPLE,
        self::THEME_GREEN,
    ];

    public const THEME_LABELS = [
        self::THEME_BLUE => 'Blue',
        self::THEME_PURPLE => 'Purple',
        self::THEME_GREEN => 'Green',
    ];

    public const MODE_DARK = 'dark';
    public const MODE_LIGHT = 'light';
    public const MODE_SYSTEM = 'system';
    public const DEFAULT_MODE = self::MODE_DARK;

    public const MODES = [
        self::MODE_DARK,
        self::MODE_LIGHT,
        self::MODE_SYSTEM,
    ];

    public const MODE_LABELS = [
        self::MODE_DARK => 'Dark',
        self::MODE_LIGHT => 'Light',
        self::MODE_SYSTEM => 'System',
    ];

    public static function defaultPrimary(): string
    {
        return self::envEngine(self::ENV_DEFAULT_PRIMARY, Engines::IDS) ?? self::DEFAULT_PRIMARY;
    }

    public static function defaultImageEngine(): string
    {
        return self::envEngine(self::ENV_DEFAULT_IMAGE, Engines::IMAGE_IDS) ?? Engines::BING;
    }

    public static function defaultNewsEngine(): string
    {
        return self::envEngine(self::ENV_DEFAULT_NEWS, Engines::NEWS_IDS) ?? Engines::BING;
    }

    public static function defaultForumEngines(): array
    {
        $raw = self::env(self::ENV_DEFAULT_FORUMS);
        if ($raw === '') {
            return Engines::FORUM_IDS;
        }

        return self::normalizeForumList($raw);
    }

    public static function defaultFallback(): string
    {
        return self::envEngine(self::ENV_DEFAULT_FALLBACK, Engines::IDS) ?? self::DEFAULT_FALLBACK;
    }

    public static function primary(?array $cookie = null): string
    {
        $cookie ??= $_COOKIE;
        $value = strtolower(trim((string) ($cookie[self::COOKIE] ?? '')));
        if ($value === '') {
            return self::defaultPrimary();
        }

        return self::normalize($value);
    }

    public static function fallbackEngine(?array $cookie = null): string
    {
        $prefs = self::prefs($cookie);
        if (array_key_exists('fallback_engine', $prefs)) {
            return self::normalizeFallback((string) $prefs['fallback_engine']);
        }

        return self::defaultFallback();
    }

    public static function normalizeFallback(string $engine): string
    {
        $engine = strtolower(trim($engine));

        return in_array($engine, Engines::IDS, true) ? $engine : self::defaultFallback();
    }

    public static function normalize(string $engine): string
    {
        $engine = strtolower(trim($engine));

        return in_array($engine, Engines::IDS, true) ? $engine : self::defaultPrimary();
    }

    public static function showInfobox(?array $cookie = null): bool
    {
        return self::boolPref('infobox', true, $cookie);
    }

    public static function openInNewTab(?array $cookie = null): bool
    {
        return self::boolPref('new_tab', false, $cookie);
    }

    public static function showSnippets(?array $cookie = null): bool
    {
        return self::boolPref('snippets', true, $cookie);
    }

    public static function safesearch(?array $cookie = null): string
    {
        $value = strtolower(trim((string) (self::prefs($cookie)['safesearch'] ?? self::SAFESEARCH_OFF)));

        return in_array($value, self::SAFESEARCH, true) ? $value : self::SAFESEARCH_OFF;
    }

    public static function theme(?array $cookie = null): string
    {
        $value = strtolower(trim((string) (self::prefs($cookie)['theme'] ?? self::DEFAULT_THEME)));

        return self::normalizeTheme($value);
    }

    public static function mode(?array $cookie = null): string
    {
        return self::normalizeMode((string) (self::prefs($cookie)['mode'] ?? self::DEFAULT_MODE));
    }

    public static function normalizeMode(string $value): string
    {
        $value = strtolower(trim($value));

        return in_array($value, self::MODES, true) ? $value : self::DEFAULT_MODE;
    }

    public static function themeStylesheet(?array $cookie = null): string
    {
        return '/static/css/themes/' . self::theme($cookie) . '.css';
    }

    public static function normalizeImage(string $engine): string
    {
        $engine = strtolower(trim($engine));

        return in_array($engine, Engines::IMAGE_IDS, true) ? $engine : self::defaultImageEngine();
    }

    public static function normalizeNews(string $engine): string
    {
        $engine = strtolower(trim($engine));

        return in_array($engine, Engines::NEWS_IDS, true) ? $engine : self::defaultNewsEngine();
    }

    public static function normalizeForumList(mixed $values): array
    {
        if (is_string($values) && $values !== '') {
            $values = preg_split('/[,\s]+/', $values) ?: [];
        }
        if (!is_array($values)) {
            return Engines::FORUM_IDS;
        }

        $selected = [];
        foreach ($values as $value) {
            if (!is_string($value) && !is_int($value)) {
                continue;
            }
            $id = strtolower(trim((string) $value));
            if (in_array($id, Engines::FORUM_IDS, true) && !in_array($id, $selected, true)) {
                $selected[] = $id;
            }
        }

        return $selected !== [] ? $selected : Engines::FORUM_IDS;
    }

    public static function imageEngine(?array $cookie = null): string
    {
        $prefs = self::prefs($cookie);
        if (array_key_exists('image_engine', $prefs)) {
            return self::normalizeImage((string) $prefs['image_engine']);
        }

        $fromEnv = self::envEngine(self::ENV_DEFAULT_IMAGE, Engines::IMAGE_IDS);
        if ($fromEnv !== null) {
            return $fromEnv;
        }

        $web = self::primary($cookie);

        return Engines::hasImageIndex($web) ? $web : Engines::BING;
    }

    public static function newsEngine(?array $cookie = null): string
    {
        $prefs = self::prefs($cookie);
        if (array_key_exists('news_engine', $prefs)) {
            return self::normalizeNews((string) $prefs['news_engine']);
        }

        return self::defaultNewsEngine();
    }

    public static function forumEngines(?array $cookie = null): array
    {
        $prefs = self::prefs($cookie);
        if (!array_key_exists('forum_engines', $prefs)) {
            return self::defaultForumEngines();
        }

        return self::normalizeForumList($prefs['forum_engines']);
    }

    public static function bingAdlt(?array $cookie = null): string
    {
        return self::safesearch($cookie);
    }

    public static function googleSafe(?array $cookie = null): string
    {
        return match (self::safesearch($cookie)) {
            self::SAFESEARCH_STRICT => 'active',
            self::SAFESEARCH_MODERATE => 'medium',
            default => 'off',
        };
    }

    public static function yahooFamilyCookie(?array $cookie = null): string
    {
        $vm = match (self::safesearch($cookie)) {
            self::SAFESEARCH_STRICT => 'r',
            self::SAFESEARCH_MODERATE => 'i',
            default => 'p',
        };

        return 'sB=v=1&vm=' . $vm . '&fl=1&vl=lang_en&pn=10&rw=new&userset=1';
    }

    public static function save(string $engine): void
    {
        $engine = self::normalize($engine);
        self::writeCookie(self::COOKIE, $engine);
    }

    public static function saveFromPost(array $post): void
    {
        self::save((string) ($post['primary'] ?? ''));
        $prefs = [
            'infobox' => isset($post['infobox']) ? '1' : '0',
            'new_tab' => isset($post['new_tab']) ? '1' : '0',
            'snippets' => isset($post['snippets']) ? '1' : '0',
            'safesearch' => self::normalizeSafesearch((string) ($post['safesearch'] ?? '')),
            'fallback_engine' => self::normalizeFallback((string) ($post['fallback_engine'] ?? '')),
            'image_engine' => self::normalizeImage((string) ($post['image_engine'] ?? '')),
            'news_engine' => self::normalizeNews((string) ($post['news_engine'] ?? '')),
            'forum_engines' => self::normalizeForumList($post['forum_engines'] ?? []),
            'theme' => self::normalizeTheme((string) ($post['theme'] ?? '')),
            'mode' => self::normalizeMode((string) ($post['mode'] ?? '')),
        ];
        self::writeCookie(self::PREFS_COOKIE, json_encode($prefs, JSON_THROW_ON_ERROR));
    }

    private static function prefs(?array $cookie = null): array
    {
        $cookie ??= $_COOKIE;
        $raw = (string) ($cookie[self::PREFS_COOKIE] ?? '');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function boolPref(string $key, bool $default, ?array $cookie): bool
    {
        $prefs = self::prefs($cookie);
        if (!array_key_exists($key, $prefs)) {
            return $default;
        }

        $value = $prefs[$key];
        if (is_bool($value)) {
            return $value;
        }

        return !in_array(strtolower((string) $value), ['0', 'false', 'off', ''], true);
    }

    private static function normalizeSafesearch(string $value): string
    {
        $value = strtolower(trim($value));

        return in_array($value, self::SAFESEARCH, true) ? $value : self::SAFESEARCH_OFF;
    }

    public static function normalizeTheme(string $value): string
    {
        $value = strtolower(trim($value));
        if ($value === 'dark' || $value === 'light') {
            return self::DEFAULT_THEME;
        }

        return in_array($value, self::THEMES, true) ? $value : self::DEFAULT_THEME;
    }

    private static function cookieOptions(): array
    {
        return [
            'expires' => time() + 365 * 24 * 60 * 60,
            'path' => '/',
            'samesite' => 'Lax',
            'httponly' => true,
            'secure' => self::cookieSecure(),
        ];
    }

    private static function cookieSecure(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        if ($https !== '' && strtolower((string) $https) !== 'off') {
            return true;
        }
        $forwarded = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));

        return $forwarded === 'https';
    }

    private static function writeCookie(string $name, string $value): void
    {
        setcookie($name, $value, self::cookieOptions());
        $_COOKIE[$name] = $value;
    }

    private static function env(string $name): string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            $fallback = $_ENV[$name] ?? $_SERVER[$name] ?? '';
            $value = is_string($fallback) ? $fallback : '';
        }

        return trim($value);
    }

    private static function envEngine(string $name, array $allowed): ?string
    {
        $value = strtolower(self::env($name));
        if ($value === '' || !in_array($value, $allowed, true)) {
            return null;
        }

        return $value;
    }
}
