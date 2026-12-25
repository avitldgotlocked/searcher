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
    public const ENV_DEFAULT_REGION = 'SEARCHER_DEFAULT_REGION';
    public const ENV_DEFAULT_EXTRA = 'SEARCHER_DEFAULT_EXTRA_ENGINES';
    public const CSRF_COOKIE = 'searcher_csrf';
    public const IMAGE_AUTO = 'auto';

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

    public static function imageChoice(?array $cookie = null): string
    {
        $prefs = self::prefs($cookie);
        if (!array_key_exists('image_engine', $prefs)) {
            return self::IMAGE_AUTO;
        }

        return self::normalizeImageChoice((string) $prefs['image_engine']);
    }

    public static function normalizeImageChoice(string $value): string
    {
        $value = strtolower(trim($value));

        return in_array($value, Engines::IMAGE_IDS, true) ? $value : self::IMAGE_AUTO;
    }

    public static function imageEngine(?array $cookie = null): string
    {
        $choice = self::imageChoice($cookie);
        if ($choice !== self::IMAGE_AUTO) {
            return $choice;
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

    public static function defaultRegion(): string
    {
        return Region::normalize(self::env(self::ENV_DEFAULT_REGION));
    }

    public static function region(?array $cookie = null): string
    {
        $prefs = self::prefs($cookie);
        if (!array_key_exists('region', $prefs)) {
            return self::defaultRegion();
        }

        return Region::normalize((string) $prefs['region']);
    }

    public static function defaultExtraEngines(): array
    {
        $raw = self::env(self::ENV_DEFAULT_EXTRA);

        return $raw === '' ? [] : self::normalizeEngineList($raw);
    }

    public static function combine(?array $cookie = null): bool
    {
        $extra = self::prefs($cookie)['extra_engines'] ?? self::defaultExtraEngines();

        return self::boolPref('combine', self::normalizeEngineList($extra) !== [], $cookie);
    }

    public static function combineEngines(?array $cookie = null): array
    {
        $prefs = self::prefs($cookie);
        $selected = self::normalizeEngineList($prefs['combine_engines'] ?? []);
        if ($selected !== []) {
            return $selected;
        }

        $extra = self::normalizeEngineList($prefs['extra_engines'] ?? self::defaultExtraEngines());

        return self::normalizeEngineList([
            self::primary($cookie),
            ...($extra !== [] ? $extra : [self::fallbackEngine($cookie)]),
        ]);
    }

    public static function normalizeEngineList(mixed $values): array
    {
        if (is_string($values)) {
            $values = preg_split('/[,\s]+/', $values) ?: [];
        }
        if (!is_array($values)) {
            return [];
        }
        $wanted = [];
        foreach ($values as $value) {
            if (is_string($value)) {
                $wanted[] = strtolower(trim($value));
            }
        }

        return array_values(array_intersect(Engines::IDS, $wanted));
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

        $lang = Region::language(self::region($cookie));

        return 'sB=v=1&vm=' . $vm . '&fl=1&vl=lang_' . $lang . '&pn=10&rw=new&userset=1';
    }

    public static function save(string $engine): void
    {
        $engine = self::normalize($engine);
        self::writeCookie(self::COOKIE, $engine);
    }

    public static function saveFromPost(array $post): void
    {
        [$primary, $prefs] = self::fromPost($post);
        self::save($primary);
        self::writeCookie(self::PREFS_COOKIE, json_encode($prefs, JSON_THROW_ON_ERROR));
    }

    public static function fromPost(array $post): array
    {
        $primary = self::normalize((string) ($post['primary'] ?? ''));
        $extra = self::normalizeEngineList($post['extra_engines'] ?? []);
        $combineEngines = self::normalizeEngineList($post['combine_engines'] ?? ($extra === [] ? [] : [$primary, ...$extra]));
        $prefs = [
            'infobox' => isset($post['infobox']) ? '1' : '0',
            'new_tab' => isset($post['new_tab']) ? '1' : '0',
            'snippets' => isset($post['snippets']) ? '1' : '0',
            'safesearch' => self::normalizeSafesearch((string) ($post['safesearch'] ?? '')),
            'fallback_engine' => self::normalizeFallback((string) ($post['fallback_engine'] ?? '')),
            'image_engine' => self::normalizeImageChoice((string) ($post['image_engine'] ?? '')),
            'news_engine' => self::normalizeNews((string) ($post['news_engine'] ?? '')),
            'forum_engines' => self::normalizeForumList($post['forum_engines'] ?? []),
            'theme' => self::normalizeTheme((string) ($post['theme'] ?? '')),
            'mode' => self::normalizeMode((string) ($post['mode'] ?? '')),
            'region' => Region::normalize((string) ($post['region'] ?? '')),
            'combine' => isset($post['combine']) || $extra !== [] ? '1' : '0',
            'combine_engines' => $combineEngines,
        ];

        return [$primary, $prefs];
    }

    public static function exportToken(?array $cookie = null): string
    {
        $post = [
            'primary' => self::primary($cookie),
            'safesearch' => self::safesearch($cookie),
            'fallback_engine' => self::fallbackEngine($cookie),
            'image_engine' => self::imageChoice($cookie),
            'news_engine' => self::newsEngine($cookie),
            'forum_engines' => self::forumEngines($cookie),
            'theme' => self::theme($cookie),
            'mode' => self::mode($cookie),
            'region' => self::region($cookie),
            'combine_engines' => self::combineEngines($cookie),
        ];
        foreach (['combine' => self::combine($cookie), 'infobox' => self::showInfobox($cookie), 'new_tab' => self::openInNewTab($cookie), 'snippets' => self::showSnippets($cookie)] as $key => $on) {
            if ($on) {
                $post[$key] = '1';
            }
        }

        return rtrim(strtr(base64_encode(json_encode($post, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }

    public static function cookieFromToken(string $token): ?array
    {
        if ($token === '' || strlen($token) > 4096 || preg_match('/^[A-Za-z0-9_-]+$/', $token) !== 1) {
            return null;
        }
        $json = base64_decode(strtr($token, '-_', '+/'), true);
        $post = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($post)) {
            return null;
        }
        [$primary, $prefs] = self::fromPost($post);

        return [
            self::COOKIE => $primary,
            self::PREFS_COOKIE => json_encode($prefs, JSON_THROW_ON_ERROR),
        ];
    }

    public static function csrfToken(): string
    {
        $existing = (string) ($_COOKIE[self::CSRF_COOKIE] ?? '');
        if (preg_match('/^[a-f0-9]{32}$/', $existing) === 1) {
            return $existing;
        }
        $token = bin2hex(random_bytes(16));
        setcookie(self::CSRF_COOKIE, $token, ['samesite' => 'Strict'] + self::cookieOptions());
        $_COOKIE[self::CSRF_COOKIE] = $token;

        return $token;
    }

    public static function validCsrf(array $post, ?array $cookie = null, ?array $server = null): bool
    {
        $cookie ??= $_COOKIE;
        $server ??= $_SERVER;
        $site = strtolower((string) ($server['HTTP_SEC_FETCH_SITE'] ?? ''));
        if ($site !== '' && $site !== 'same-origin' && $site !== 'none') {
            return false;
        }
        $expected = (string) ($cookie[self::CSRF_COOKIE] ?? '');
        $given = (string) ($post['csrf'] ?? '');

        return preg_match('/^[a-f0-9]{32}$/', $expected) === 1 && hash_equals($expected, $given);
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
        return Env::get($name);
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
