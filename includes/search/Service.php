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

    private const SOFT_DEADLINE_SECONDS = 8.0;
    private const INFOBOX_GRACE_SECONDS = 5.0;
    private const INFOBOX_TASK = 'infobox';
    private const ENGINE_TASK = 'engine:';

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
        private readonly array $combineEngines = [],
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
            Settings::combine() ? Settings::combineEngines() : [],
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
        $tasks = [];
        foreach ($engines as $id => $engine) {
            $tasks[self::ENGINE_TASK . $id] = fn (): array => $this->attempt((string) $id, $engine, $query, $page, $category);
        }
        if ($this->wantsInfobox($category)) {
            $tasks[self::INFOBOX_TASK] = fn (): ?Infobox => $this->infobox->fetch($this->http, $query);
        }

        $outcomes = $this->http->parallel($tasks, self::enough(count($engines)));
        $infobox = $outcomes[self::INFOBOX_TASK]['value'] ?? null;

        $byEngine = [];
        $errors = [];
        $lastPageHint = null;
        $cached = true;
        foreach ($engines as $id => $engine) {
            $attempt = $outcomes[self::ENGINE_TASK . $id]['value'] ?? null;
            if ($attempt === null) {
                $attempt = self::failure($engine->label() . ' took too long.');
                $this->stats?->record((string) $id, false, $attempt['error']);
            }
            $cached = $cached && !empty($attempt['cached']);
            if ($attempt['error'] !== null) {
                $errors[$id] = $attempt['error'];
                continue;
            }
            $byEngine[$id] = $attempt['results'];
            if ($category !== self::CATEGORY_FORUMS) {
                $lastPageHint = max($lastPageHint ?? 0, (int) $attempt['lastPage']);
            }
        }

        $usedPrimary = $engineId;
        $fallbackUsed = false;
        if ($byEngine === [] && $category === self::CATEGORY_GENERAL) {
            $fallbackId = Settings::normalizeFallback($this->fallback);
            if (!isset($engines[$fallbackId])) {
                $fallbackEngine = $this->resolveEngine($fallbackId, $category);
                $engines[$fallbackId] = $fallbackEngine;
                $attempt = $this->attempt($fallbackId, $fallbackEngine, $query, $page, $category);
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

        return $this->outcome($query, $usedPrimary, $page, $category, $byEngine, $errors, $fallbackUsed, $lastPageHint) + [
            'query' => $query,
            'page' => $page,
            'category' => $category,
            'infobox' => $infobox,
            'source' => $cached ? 'cache' : 'live',
            'timeRange' => SearchContext::timeRange(),
            'timeSupported' => $this->timeSupported($engines),
        ];
    }

    private static function enough(int $engineCount): \Closure
    {
        return static function (array $settled, float $elapsed) use ($engineCount): bool {
            unset($settled[self::INFOBOX_TASK]);
            if (count($settled) === $engineCount) {
                return $elapsed >= self::INFOBOX_GRACE_SECONDS;
            }
            if ($elapsed < self::SOFT_DEADLINE_SECONDS) {
                return false;
            }
            foreach ($settled as $outcome) {
                if (($outcome['value']['results'] ?? []) !== []) {
                    return true;
                }
            }

            return false;
        };
    }

    private function enginesFor(string $engineId, string $category): array
    {
        if ($category === self::CATEGORY_FORUMS) {
            return $this->forumEngines !== [] ? $this->forumEngines : Engines::forumCatalog();
        }
        if ($category !== self::CATEGORY_GENERAL || $this->combineEngines === []) {
            return [$engineId => $this->resolveEngine($engineId, $category)];
        }

        $engines = [];
        foreach ($this->combineEngines as $id) {
            if (isset($this->engines[$id])) {
                $engines[$id] = $this->engines[$id];
            }
        }
        if (isset($engines[$engineId])) {
            $engines = [$engineId => $engines[$engineId]] + $engines;
        }

        return $engines !== [] ? $engines : [$engineId => $this->resolveEngine($engineId, $category)];
    }

    private function attempt(string $id, Engine $engine, string $query, int $page, string $category): array
    {
        $cache = $this->cacheTtl > 0 ? $this->cache : null;
        $key = 'engine|' . json_encode([$category, $id, $page, SearchContext::timeRange(), $this->cacheContext, $query]);
        $cached = $cache?->get($key, [SearchResult::class]);
        if (is_array($cached) && isset($cached['results'])) {
            return $cached + ['cached' => true];
        }

        $started = microtime(true);
        $attempt = $this->query($engine, $query, $page);
        $this->stats?->record($id, $attempt['error'] === null, $attempt['error'], (int) round((microtime(true) - $started) * 1000));
        if ($attempt['error'] === null) {
            $cache?->set($key, $attempt, $this->cacheTtl);
        }

        return $attempt;
    }

    private function query(Engine $engine, string $query, int $page): array
    {
        $label = $engine->label();
        try {
            $response = $engine->fetch($this->http, $query, $page);
            if (!$response->ok()) {
                if ($response->error !== null) {
                    error_log('Searcher: ' . $label . ': ' . $response->error);

                    return self::failure($label . ' could not be reached.');
                }

                return self::failure($label . ' returned HTTP ' . $response->status . '.');
            }
            if ($engine->isBlocked($response->body)) {
                return self::failure($label . ' blocked the request.');
            }

            $parsed = $engine->parse($response->body);
            if ($parsed === []) {
                return self::failure('No results could be parsed from ' . $label . '.');
            }

            return [
                'results' => $parsed,
                'error' => null,
                'lastPage' => $engine->visibleLastPage($response->body, $page, count($parsed)),
            ];
        } catch (\Throwable $exception) {
            error_log('Searcher: ' . $label . ': ' . $exception->getMessage());

            return self::failure($label . ' failed.');
        }
    }

    private static function failure(string $error): array
    {
        return ['results' => [], 'error' => $error, 'lastPage' => null];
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

    public static function clientIp(?array $server = null): string
    {
        $server ??= $_SERVER;
        $remote = trim((string) ($server['REMOTE_ADDR'] ?? ''));
        if (filter_var($remote, FILTER_VALIDATE_IP) === false) {
            return '';
        }
        if (ImageProxy::isPublicAddress($remote)) {
            return $remote;
        }

        $forwarded = array_reverse(array_map('trim', explode(',', (string) ($server['HTTP_X_FORWARDED_FOR'] ?? ''))));
        foreach ($forwarded as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) !== false && ImageProxy::isPublicAddress($ip)) {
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
