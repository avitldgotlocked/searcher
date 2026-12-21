<?php

declare(strict_types=1);

namespace Searcher;

final class SearchService
{
    public const MIN_PAGE = 1;
    public const MAX_PAGE = 9;
    public const CATEGORY_GENERAL = 'general';
    public const CATEGORY_IMAGES = 'images';
    public const CATEGORY_NEWS = 'news';
    public const CATEGORY_FORUMS = 'forums';

    public const CATEGORIES = [
        self::CATEGORY_GENERAL,
        self::CATEGORY_IMAGES,
        self::CATEGORY_NEWS,
        self::CATEGORY_FORUMS,
    ];

    public const MAX_QUERY_LENGTH = 200;

    public function __construct(
        private readonly HttpClient $http,
        private readonly array $engines,
        private readonly ResultMerger $merger,
        private readonly string $primary = Settings::DEFAULT_PRIMARY,
        private readonly string $fallback = Settings::DEFAULT_FALLBACK,
        private readonly array $imageEngines = [],
        private readonly ?InfoboxResolver $infobox = null,
        private readonly bool $enableInfobox = true,
        private readonly string $imagePrimary = Engines::BING,
        private readonly array $newsEngines = [],
        private readonly array $forumEngines = [],
        private readonly string $newsPrimary = Engines::BING,
        private readonly array $extraEngines = [],
        private readonly ?Cache $cache = null,
        private readonly int $cacheTtl = 0,
        private readonly ?EngineStats $stats = null,
        private readonly string $cacheContext = '',
    ) {
    }

    public static function fromEnvironment(): self
    {
        return new self(
            new HttpClient(),
            Engines::catalog(),
            new ResultMerger(),
            Settings::primary(),
            Settings::fallbackEngine(),
            Engines::imageCatalog(),
            InfoboxResolver::create(self::clientIp()),
            Settings::showInfobox(),
            Settings::imageEngine(),
            Engines::newsCatalog(),
            Engines::forumCatalog(Settings::forumEngines()),
            Settings::newsEngine(),
            Settings::extraEngines(),
            Cache::shared(),
            Cache::queryTtl(),
            EngineStats::shared(),
            Settings::region() . '|' . Settings::safesearch(),
        );
    }

    public static function normalizePage(mixed $value): int
    {
        $page = is_numeric($value) ? (int) $value : self::MIN_PAGE;
        if ($page < self::MIN_PAGE) {
            return self::MIN_PAGE;
        }
        if ($page > self::MAX_PAGE) {
            return self::MAX_PAGE;
        }

        return $page;
    }

    public static function normalizeCategory(mixed $value): string
    {
        return is_string($value) && in_array($value, self::CATEGORIES, true) ? $value : self::CATEGORY_GENERAL;
    }

    public static function normalizeQuery(string $query): string
    {
        $query = trim($query);
        if ($query === '') {
            return '';
        }
        if (function_exists('mb_strlen')) {
            if (mb_strlen($query, 'UTF-8') > self::MAX_QUERY_LENGTH) {
                return mb_substr($query, 0, self::MAX_QUERY_LENGTH, 'UTF-8');
            }

            return $query;
        }
        if (strlen($query) > self::MAX_QUERY_LENGTH) {
            return substr($query, 0, self::MAX_QUERY_LENGTH);
        }

        return $query;
    }

    public static function visibleLastPage(int $page, int $resultCount, int $pageSize): int
    {
        $page = self::normalizePage($page);
        if ($resultCount <= 0) {
            return $page;
        }
        if ($pageSize > 0 && $resultCount >= $pageSize && $page < self::MAX_PAGE) {
            return $page + 1;
        }

        return $page;
    }

    public function search(
        string $query,
        ?string $engineId = null,
        int $page = 1,
        string $category = self::CATEGORY_GENERAL,
        ?string $imageEngineId = null,
        ?string $newsEngineId = null,
        string $timeRange = SearchContext::TIME_ANY,
    ): array {
        $query = self::normalizeQuery($query);
        $page = self::normalizePage($page);
        $category = self::normalizeCategory($category);
        SearchContext::setTimeRange($timeRange);
        $engineId = match ($category) {
            self::CATEGORY_IMAGES => Settings::normalizeImage($imageEngineId ?? $this->imagePrimary),
            self::CATEGORY_NEWS => Settings::normalizeNews($newsEngineId ?? $this->newsPrimary),
            self::CATEGORY_FORUMS => array_key_first($this->forumEngines) ?? Engines::REDDIT,
            default => Settings::normalize($engineId ?? $this->primary),
        };

        if ($query === '') {
            return [
                'query' => '',
                'results' => [],
                'primary' => $engineId,
                'used' => [],
                'page' => $page,
                'category' => $category,
                'infobox' => null,
                'errors' => [],
                'error' => 'Enter a search query.',
                'notice' => null,
                'source' => 'none',
                'lastPage' => 1,
                'timeRange' => SearchContext::timeRange(),
                'timeSupported' => true,
            ];
        }

        return $this->fromLive($query, $engineId, $page, $category);
    }

    private function fromLive(string $query, string $engineId, int $page, string $category): array
    {
        $engines = $this->enginesFor($engineId, $category);
        $timeSupported = $this->timeSupported($engines);
        $cacheKey = $this->cacheKey($query, $page, $category, array_keys($engines));

        $cached = $this->cacheTtl > 0 && $this->cache !== null
            ? $this->cache->get($cacheKey, [SearchResult::class])
            : null;
        if (is_array($cached) && isset($cached['results'], $cached['primary'])) {
            $infobox = null;
            if ($this->wantsInfobox($category)) {
                try {
                    $infobox = $this->infobox->fetch($this->http, $query);
                } catch (\Throwable) {
                }
            }

            return $cached + [
                'query' => $query,
                'page' => $page,
                'category' => $category,
                'infobox' => $infobox,
                'source' => 'cache',
                'timeRange' => SearchContext::timeRange(),
                'timeSupported' => $timeSupported,
            ];
        }

        $plan = null;
        $infoboxRequests = [];
        if ($this->wantsInfobox($category)) {
            $plan = $this->infobox->plan($query);
            foreach ($plan['pending'] as $index => $item) {
                if (($item['request'] ?? null) instanceof HttpRequest) {
                    $infoboxRequests[$index] = $item['request'];
                }
            }
        }

        [$attempts, $infoboxResponses] = $this->runEngines($engines, $query, $page, $infoboxRequests);

        $byEngine = [];
        $errors = [];
        $lastPageHint = null;
        foreach ($attempts as $id => $attempt) {
            if ($attempt['error'] !== null) {
                $errors[$id] = $attempt['error'];
                continue;
            }
            $byEngine[$id] = $attempt['results'];
            if ($id === $engineId) {
                $lastPageHint = $attempt['lastPage'];
            }
        }

        $usedPrimary = $engineId;
        $fallbackUsed = false;
        if ($byEngine === [] && $category === self::CATEGORY_GENERAL) {
            $fallbackId = Settings::normalizeFallback($this->fallback);
            if (!isset($engines[$fallbackId])) {
                $fallbackEngine = $this->resolveEngine($fallbackId, $category);
                [$retry] = $this->runEngines([$fallbackId => $fallbackEngine], $query, $page);
                $attempt = $retry[$fallbackId];
                if ($attempt['error'] !== null) {
                    $errors[$fallbackId] = $attempt['error'];
                } else {
                    $byEngine[$fallbackId] = $attempt['results'];
                    $usedPrimary = $fallbackId;
                    $fallbackUsed = true;
                    $lastPageHint = $attempt['lastPage'];
                }
            }
        }

        if ($byEngine !== [] && !isset($byEngine[$usedPrimary])) {
            $usedPrimary = (string) array_key_first($byEngine);
        }

        $infobox = $plan !== null ? $this->infobox->complete($this->http, $query, $plan, $infoboxResponses) : null;

        $outcome = $this->outcome($query, $usedPrimary, $page, $category, $byEngine, $errors, $fallbackUsed, $lastPageHint);
        if ($outcome['results'] !== [] && $this->cacheTtl > 0 && $this->cache !== null) {
            $this->cache->set($cacheKey, $outcome, $this->cacheTtl);
        }

        return $outcome + [
            'query' => $query,
            'page' => $page,
            'category' => $category,
            'infobox' => $infobox,
            'source' => 'live',
            'timeRange' => SearchContext::timeRange(),
            'timeSupported' => $timeSupported,
        ];
    }

    private function enginesFor(string $engineId, string $category): array
    {
        if ($category === self::CATEGORY_FORUMS) {
            return $this->forumEngines !== [] ? $this->forumEngines : Engines::forumCatalog();
        }

        $engines = [$engineId => $this->resolveEngine($engineId, $category)];
        if ($category === self::CATEGORY_GENERAL) {
            foreach ($this->extraEngines as $extraId) {
                if (is_string($extraId) && isset($this->engines[$extraId]) && !isset($engines[$extraId])) {
                    $engines[$extraId] = $this->engines[$extraId];
                }
            }
        }

        return $engines;
    }

    private function timeSupported(array $engines): bool
    {
        if (SearchContext::timeRange() === SearchContext::TIME_ANY) {
            return true;
        }
        foreach ($engines as $engine) {
            if ($engine->supportsTimeRange()) {
                return true;
            }
        }

        return false;
    }

    private function wantsInfobox(string $category): bool
    {
        return $this->enableInfobox && $category === self::CATEGORY_GENERAL && $this->infobox !== null;
    }

    private function runEngines(array $engines, string $query, int $page, array $extraRequests = []): array
    {
        $attempts = [];
        $prepared = [];
        $sequential = [];
        $requests = [];

        foreach ($engines as $id => $engine) {
            try {
                $request = $engine->prepare($this->http, $query, $page);
            } catch (\Throwable) {
                $attempts[$id] = ['results' => [], 'error' => $engine->label() . ' failed.', 'lastPage' => null];
                continue;
            }
            if ($request === null) {
                $sequential[$id] = $engine;
                continue;
            }
            $prepared[$id] = $request;
            $requests['e:' . $id] = $request;
        }
        foreach ($extraRequests as $key => $request) {
            $requests['x:' . $key] = $request;
        }

        $started = microtime(true);
        try {
            $responses = $requests === [] ? [] : $this->http->requestMany($requests);
        } catch (\Throwable) {
            $responses = [];
        }

        foreach ($prepared as $id => $request) {
            $engine = $engines[$id];
            $response = $responses['e:' . $id] ?? null;
            try {
                if (!$response instanceof HttpResponse) {
                    throw new \RuntimeException('No response.');
                }
                $attempts[$id] = $this->evaluate($engine, $engine->finish($this->http, $request, $response), $page);
            } catch (\Throwable) {
                $attempts[$id] = ['results' => [], 'error' => $engine->label() . ' failed.', 'lastPage' => null];
            }
        }
        foreach ($sequential as $id => $engine) {
            try {
                $attempts[$id] = $this->evaluate($engine, $engine->fetch($this->http, $query, $page), $page);
            } catch (\Throwable) {
                $attempts[$id] = ['results' => [], 'error' => $engine->label() . ' failed.', 'lastPage' => null];
            }
        }

        $millis = (int) round((microtime(true) - $started) * 1000);
        $ordered = [];
        foreach (array_keys($engines) as $id) {
            if (!isset($attempts[$id])) {
                continue;
            }
            $ordered[$id] = $attempts[$id];
            $this->stats?->record((string) $id, $attempts[$id]['error'] === null, $attempts[$id]['error'], $millis);
        }

        $extra = [];
        foreach (array_keys($extraRequests) as $key) {
            if (isset($responses['x:' . $key])) {
                $extra[$key] = $responses['x:' . $key];
            }
        }

        return [$ordered, $extra];
    }

    private function evaluate(Engine $engine, HttpResponse $response, int $page): array
    {
        if (!$response->ok()) {
            $detail = $response->error ?? ('returned HTTP ' . $response->status . '.');

            return ['results' => [], 'error' => $engine->label() . ': ' . $detail, 'lastPage' => null];
        }

        if ($engine->isBlocked($response->body)) {
            return ['results' => [], 'error' => $engine->label() . ' blocked the request.', 'lastPage' => null];
        }

        $parsed = $engine->parse($response->body);
        if ($parsed === []) {
            return ['results' => [], 'error' => 'No results could be parsed from ' . $engine->label() . '.', 'lastPage' => null];
        }

        return [
            'results' => $parsed,
            'error' => null,
            'lastPage' => $engine->visibleLastPage($response->body, $page, count($parsed)),
        ];
    }

    private function resolveEngine(string $engineId, string $category): Engine
    {
        if ($category === self::CATEGORY_IMAGES) {
            return $this->imageEngines[$engineId] ?? $this->imageEngines[Engines::BING] ?? new BingImageEngine();
        }
        if ($category === self::CATEGORY_NEWS) {
            return $this->newsEngines[$engineId] ?? $this->newsEngines[Engines::BING] ?? new BingNewsEngine();
        }
        if ($category === self::CATEGORY_FORUMS) {
            return $this->forumEngines[$engineId] ?? Engines::forumCatalog()[$engineId] ?? new HackerNewsEngine();
        }

        return $this->engines[$engineId] ?? new GoogleCseEngine();
    }

    private function cacheKey(string $query, int $page, string $category, array $engineIds): string
    {
        return 'search|' . json_encode([
            $category,
            $engineIds,
            $category === self::CATEGORY_GENERAL ? Settings::normalizeFallback($this->fallback) : '',
            $query,
            $page,
            SearchContext::timeRange(),
            $this->cacheContext,
        ]);
    }

    public static function clientIp(?array $server = null): string
    {
        $server ??= $_SERVER;
        $remote = trim((string) ($server['REMOTE_ADDR'] ?? ''));
        if (filter_var($remote, FILTER_VALIDATE_IP) === false) {
            return '';
        }
        if (ImageProxy::isPublicIp($remote)) {
            return $remote;
        }

        $forwarded = array_reverse(array_map('trim', explode(',', (string) ($server['HTTP_X_FORWARDED_FOR'] ?? ''))));
        foreach ($forwarded as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) !== false && ImageProxy::isPublicIp($ip)) {
                return $ip;
            }
        }

        return $remote;
    }

    private function outcome(
        string $query,
        string $engineId,
        int $page,
        string $category,
        array $byEngine,
        array $errors,
        bool $fallbackUsed,
        ?int $lastPageHint,
    ): array {
        $results = $this->merger->merge($byEngine, $engineId, array_keys($byEngine));
        $error = null;
        $notice = null;
        if ($results === []) {
            $error = $errors === []
                ? 'No results found.'
                : implode(' ', array_values($errors));
        } elseif ($errors !== []) {
            $notice = implode(' ', array_values($errors));
            if ($fallbackUsed) {
                $notice .= ' Showing ' . (Engines::LABELS[$engineId] ?? $engineId) . ' instead.';
            }
        }

        $pageSize = $category === self::CATEGORY_FORUMS ? 10 : $this->resolveEngine($engineId, $category)->pageSize();
        $lastPage = self::visibleLastPage($page, count($results), $pageSize);
        if ($lastPageHint !== null) {
            $lastPage = max($lastPage, min($lastPageHint, self::MAX_PAGE));
        }

        return [
            'results' => $results,
            'primary' => $engineId,
            'used' => array_keys($byEngine),
            'errors' => $errors,
            'error' => $error,
            'notice' => $notice,
            'lastPage' => $lastPage,
        ];
    }
}
