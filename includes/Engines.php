<?php

declare(strict_types=1);

namespace Searcher;

final class Engines
{
    public const BING = 'bing';
    public const YAHOO = 'yahoo';
    public const WIBY = 'wiby';
    public const GOOGLE_CSE = 'google_cse';
    public const SEARCHMYSITE = 'searchmysite';
    public const BAIDU = 'baidu';
    public const NAVER = 'naver';
    public const DUCKDUCKGO = 'duckduckgo';
    public const GOOGLE_NEWS = 'google_news';
    public const REDDIT = 'reddit';
    public const QUORA = 'quora';
    public const HACKERNEWS = 'hackernews';
    public const STACKOVERFLOW = 'stackoverflow';

    public const IDS = [
        self::YAHOO,
        self::WIBY,
        self::GOOGLE_CSE,
        self::SEARCHMYSITE,
        self::BAIDU,
        self::NAVER,
        self::DUCKDUCKGO,
    ];

    public const LABELS = [
        self::BING => 'Bing',
        self::YAHOO => 'Yahoo',
        self::WIBY => 'Wiby',
        self::GOOGLE_CSE => 'Google CSE',
        self::SEARCHMYSITE => 'SearchMySite',
        self::BAIDU => 'Baidu',
        self::NAVER => 'Naver',
        self::DUCKDUCKGO => 'DuckDuckGo',
        self::GOOGLE_NEWS => 'Google News',
        self::REDDIT => 'Reddit',
        self::QUORA => 'Quora',
        self::HACKERNEWS => 'Hacker News',
        self::STACKOVERFLOW => 'Stack Overflow',
    ];

    public const IMAGE_IDS = [
        self::BING,
        self::GOOGLE_CSE,
        self::BAIDU,
    ];

    public const NEWS_IDS = [
        self::BING,
        self::GOOGLE_NEWS,
    ];

    public const FORUM_IDS = [
        self::REDDIT,
        self::QUORA,
        self::HACKERNEWS,
        self::STACKOVERFLOW,
    ];

    public const DESCRIPTIONS = [
        self::YAHOO => 'Yahoo Search with English results.',
        self::WIBY => 'Independent and older websites.',
        self::GOOGLE_CSE => 'Google Custom Search.',
        self::SEARCHMYSITE => 'Independent sites that opted into this index.',
        self::BAIDU => 'Baidu web search.',
        self::NAVER => 'Naver web search.',
        self::DUCKDUCKGO => 'DuckDuckGo Lite HTML results.',
    ];

    public const NEWS_DESCRIPTIONS = [
        self::BING => 'Bing News articles.',
        self::GOOGLE_NEWS => 'Google News RSS headlines.',
    ];

    public const FORUM_DESCRIPTIONS = [
        self::REDDIT => 'Reddit threads via Google CSE.',
        self::QUORA => 'Quora questions via Google CSE.',
        self::HACKERNEWS => 'Hacker News stories and comments.',
        self::STACKOVERFLOW => 'Stack Overflow questions.',
    ];

    public const IMAGE_DESCRIPTIONS = [
        self::BING => 'Microsoft image search.',
        self::GOOGLE_CSE => 'Google Custom Search images.',
        self::BAIDU => 'Baidu image search.',
    ];

    public static function catalog(): array
    {
        return [
            self::YAHOO => new YahooEngine(),
            self::WIBY => new WibyEngine(),
            self::GOOGLE_CSE => new GoogleCseEngine(),
            self::SEARCHMYSITE => new SearchMySiteEngine(),
            self::BAIDU => new BaiduEngine(),
            self::NAVER => new NaverEngine(),
            self::DUCKDUCKGO => new DuckDuckGoEngine(),
        ];
    }

    public static function imageCatalog(): array
    {
        return [
            self::BING => new BingImageEngine(),
            self::GOOGLE_CSE => new GoogleCseEngine(true),
            self::BAIDU => new BaiduImageEngine(),
        ];
    }

    public static function newsCatalog(): array
    {
        return [
            self::BING => new BingNewsEngine(),
            self::GOOGLE_NEWS => new GoogleNewsEngine(),
        ];
    }

    public static function forumCatalog(?array $ids = null): array
    {
        $all = [
            self::REDDIT => new CseSiteEngine(self::REDDIT, self::LABELS[self::REDDIT], 'reddit.com'),
            self::QUORA => new CseSiteEngine(self::QUORA, self::LABELS[self::QUORA], 'quora.com'),
            self::HACKERNEWS => new HackerNewsEngine(),
            self::STACKOVERFLOW => new StackOverflowEngine(),
        ];
        if ($ids === null) {
            return $all;
        }

        $filtered = [];
        foreach ($ids as $id) {
            if (isset($all[$id])) {
                $filtered[$id] = $all[$id];
            }
        }

        return $filtered !== [] ? $filtered : $all;
    }
    public static function imageEngine(string $webId): Engine
    {
        $images = self::imageCatalog();

        return $images[$webId] ?? $images[self::BING];
    }

    public static function hasImageIndex(string $webId): bool
    {
        return in_array($webId, self::IMAGE_IDS, true);
    }

    public static function imageLabels(): array
    {
        return self::labelsFor(self::IMAGE_IDS);
    }

    public static function generalLabels(): array
    {
        return self::labelsFor(self::IDS);
    }

    public static function newsLabels(): array
    {
        return self::labelsFor(self::NEWS_IDS);
    }

    public static function forumLabels(): array
    {
        return self::labelsFor(self::FORUM_IDS);
    }

    public static function labelsFor(array $ids): array
    {
        $labels = [];
        foreach ($ids as $id) {
            $labels[$id] = self::LABELS[$id];
        }

        return $labels;
    }
}
