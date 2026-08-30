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
            default => '',
        };

        if ($inner === '') {
            return '';
        }

        return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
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
