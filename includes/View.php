<?php

declare(strict_types=1);

namespace Searcher;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $pageTitle = $pageTitle ?? 'Searcher';
        $theme = Settings::theme();
        $mode = Settings::mode();
        $bodyClass = $bodyClass ?? '';
        $scripts = $scripts ?? [];
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $template)) {
            throw new \InvalidArgumentException('Invalid template.');
        }
        $templateFile = dirname(__DIR__) . '/templates/' . $template . '.php';
        if (!is_file($templateFile)) {
            throw new \InvalidArgumentException('Template not found.');
        }

        ob_start();
        require $templateFile;
        $content = ob_get_clean();

        require dirname(__DIR__) . '/templates/layout.php';
    }

    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    public static function url(string $value): string
    {
        $safe = Url::safeHttp($value);

        return $safe === null ? '' : self::e($safe);
    }

    public static function image(?string $value): string
    {
        $safe = Url::safeHttp($value);
        if ($safe === null) {
            return '';
        }

        return self::e(ImageProxy::enabled() ? ImageProxy::link($safe) : $safe);
    }

    public static function scriptSrc(string $src): ?string
    {
        $allowed = [
            '/static/js/autocomplete.js',
            '/static/js/images.js',
        ];

        return in_array($src, $allowed, true) ? $src : null;
    }

    public static function icon(string $name): string
    {
        $inner = match ($name) {
            'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
            'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h5v-6h4v6h5V9.5"/>',
            'general' => '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
            'image' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>',
            'news' => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>',
            'forums' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'settings' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
            'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
            'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
            'monitor' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
            'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
            'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
            'archive' => '<rect x="2" y="3" width="20" height="5" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
            'alert' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
            'close' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
            'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
            'sliders' => '<path d="M4 21v-7"/><path d="M4 10V3"/><path d="M12 21v-9"/><path d="M12 8V3"/><path d="M20 21v-5"/><path d="M20 12V3"/><path d="M2 14h4"/><path d="M10 8h4"/><path d="M18 16h4"/>',
            'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
            'check' => '<path d="M20 6 9 17l-5-5"/>',
            'heart' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78z"/>',
            'search-x' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/><path d="m8.5 8.5 5 5"/><path d="m13.5 8.5-5 5"/>',
            'github' => '<path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.403 5.403 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4"/><path d="M9 18c-4.51 2-5-2-7-2"/>',
            default => '',
        };

        if ($inner === '') {
            return '';
        }

        return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
    }

    public static function origin(): string
    {
        $configured = Env::get('SEARCHER_HOST');
        if ($configured !== '') {
            return OpenSearch::origin($configured);
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (preg_match('/^[a-z0-9.-]+(?::\d{1,5})?$|^\[[0-9a-f:]+\](?::\d{1,5})?$/i', $host) !== 1) {
            $host = 'localhost';
        }
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

        return ($https ? 'https://' : 'http://') . $host;
    }

    public static function host(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return '';
        }
        $host = strtolower($host);

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    public static function initial(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '?';
        }
        $first = function_exists('mb_substr') ? mb_substr($value, 0, 1, 'UTF-8') : substr($value, 0, 1);

        return function_exists('mb_strtoupper') ? mb_strtoupper($first, 'UTF-8') : strtoupper($first);
    }

    public static function breadcrumb(string $url): array
    {
        $path = (string) (parse_url($url, PHP_URL_PATH) ?? '');
        $parts = array_values(array_filter(explode('/', $path), static fn (string $p): bool => $p !== ''));
        $crumbs = [];
        foreach (array_slice($parts, 0, 3) as $part) {
            $part = rawurldecode($part);
            if (strlen($part) > 32) {
                $part = (function_exists('mb_substr') ? mb_substr($part, 0, 30, 'UTF-8') : substr($part, 0, 30)) . '…';
            }
            $crumbs[] = $part;
        }
        if (count($parts) > 3) {
            $crumbs[] = '…';
        }

        return $crumbs;
    }

    public static function archiveUrl(string $url): string
    {
        $safe = Url::safeHttp($url);
        if ($safe === null) {
            return '';
        }
        if (str_starts_with($safe, 'https://web.archive.org/')) {
            return $safe;
        }

        return 'https://web.archive.org/web/' . $safe;
    }

    public static function categoryLabel(string $category): string
    {
        return match ($category) {
            SearchService::CATEGORY_IMAGES => 'images',
            SearchService::CATEGORY_NEWS => 'news',
            SearchService::CATEGORY_FORUMS => 'forums',
            default => 'general',
        };
    }

    public static function externalLinkAttrs(): string
    {
        if (!Settings::openInNewTab()) {
            return ' rel="noopener noreferrer" referrerpolicy="no-referrer"';
        }

        return ' target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer"';
    }
}
