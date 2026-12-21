<?php

declare(strict_types=1);

namespace Searcher;

final class Bangs
{
    public const EXTERNAL = [
        'w' => ['Wikipedia', 'https://{lang}.wikipedia.org/w/index.php?search={q}', 'https://{lang}.wikipedia.org/'],
        'wt' => ['Wiktionary', 'https://en.wiktionary.org/w/index.php?search={q}', 'https://en.wiktionary.org/'],
        'gh' => ['GitHub', 'https://github.com/search?type=repositories&q={q}', 'https://github.com/'],
        'yt' => ['YouTube', 'https://www.youtube.com/results?search_query={q}', 'https://www.youtube.com/'],
        'r' => ['Reddit', 'https://www.reddit.com/search/?q={q}', 'https://www.reddit.com/'],
        'hn' => ['Hacker News', 'https://hn.algolia.com/?q={q}', 'https://news.ycombinator.com/'],
        'so' => ['Stack Overflow', 'https://stackoverflow.com/search?q={q}', 'https://stackoverflow.com/'],
        'mdn' => ['MDN Web Docs', 'https://developer.mozilla.org/en-US/search?q={q}', 'https://developer.mozilla.org/'],
        'php' => ['PHP manual', 'https://www.php.net/search.php?pattern={q}', 'https://www.php.net/manual/'],
        'py' => ['Python docs', 'https://docs.python.org/3/search.html?q={q}', 'https://docs.python.org/3/'],
        'npm' => ['npm', 'https://www.npmjs.com/search?q={q}', 'https://www.npmjs.com/'],
        'pypi' => ['PyPI', 'https://pypi.org/search/?q={q}', 'https://pypi.org/'],
        'crates' => ['crates.io', 'https://crates.io/search?q={q}', 'https://crates.io/'],
        'aw' => ['ArchWiki', 'https://wiki.archlinux.org/index.php?search={q}', 'https://wiki.archlinux.org/'],
        'osm' => ['OpenStreetMap', 'https://www.openstreetmap.org/search?query={q}', 'https://www.openstreetmap.org/'],
        'imdb' => ['IMDb', 'https://www.imdb.com/find/?q={q}', 'https://www.imdb.com/'],
        'wa' => ['Wolfram|Alpha', 'https://www.wolframalpha.com/input?i={q}', 'https://www.wolframalpha.com/'],
        'ia' => ['Wayback Machine', 'https://web.archive.org/web/*/{q}', 'https://web.archive.org/'],
        'a' => ['Amazon', 'https://www.amazon.com/s?k={q}', 'https://www.amazon.com/'],
        'ddg' => ['DuckDuckGo', 'https://duckduckgo.com/?q={q}', 'https://duckduckgo.com/'],
        'g' => ['Google', 'https://www.google.com/search?q={q}', 'https://www.google.com/'],
        'b' => ['Bing', 'https://www.bing.com/search?q={q}', 'https://www.bing.com/'],
        'sp' => ['Startpage', 'https://www.startpage.com/do/search?q={q}', 'https://www.startpage.com/'],
        'brave' => ['Brave Search', 'https://search.brave.com/search?q={q}', 'https://search.brave.com/'],
    ];

    public const CATEGORY = [
        'i' => SearchService::CATEGORY_IMAGES,
        'img' => SearchService::CATEGORY_IMAGES,
        'images' => SearchService::CATEGORY_IMAGES,
        'n' => SearchService::CATEGORY_NEWS,
        'news' => SearchService::CATEGORY_NEWS,
        'f' => SearchService::CATEGORY_FORUMS,
        'forums' => SearchService::CATEGORY_FORUMS,
        'web' => SearchService::CATEGORY_GENERAL,
    ];

    public static function parse(string $query, ?string $language = null): ?array
    {
        $query = trim($query);
        if (!str_contains($query, '!')) {
            return null;
        }

        $words = preg_split('/\s+/u', $query) ?: [];
        if ($words === []) {
            return null;
        }

        $bang = null;
        $first = $words[0];
        $last = $words[count($words) - 1];
        if (self::isBang($first)) {
            $bang = strtolower(substr($first, 1));
            array_shift($words);
        } elseif (count($words) > 1 && self::isBang($last)) {
            $bang = strtolower(substr($last, 1));
            array_pop($words);
        }
        if ($bang === null) {
            return null;
        }

        $rest = trim(implode(' ', $words));
        if (isset(self::CATEGORY[$bang])) {
            return ['type' => 'category', 'category' => self::CATEGORY[$bang], 'query' => $rest];
        }

        [, $template, $home] = self::EXTERNAL[$bang];
        $lang = preg_match('/^[a-z]{2,3}$/', (string) $language) === 1 ? (string) $language : 'en';
        $target = $rest === ''
            ? $home
            : str_replace('{q}', rawurlencode($rest), $template);

        return ['type' => 'redirect', 'url' => str_replace('{lang}', $lang, $target)];
    }

    public static function isBang(string $word): bool
    {
        if (strlen($word) < 2 || $word[0] !== '!') {
            return false;
        }
        $name = strtolower(substr($word, 1));

        return isset(self::EXTERNAL[$name]) || isset(self::CATEGORY[$name]);
    }
}
