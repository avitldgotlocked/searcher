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
        );
    }

    public const MAX_QUERY_LENGTH = 200;

    public static function normalizePage(mixed $value): int
    {
        $page = (int) $value;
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
        return in_array((string) $value, self::CATEGORIES, true) ? (string) $value : self::CATEGORY_GENERAL;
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

    public function search(string $query, ?string $engineId = null, int $page = 1, string $category = self::CATEGORY_GENERAL, ?string $imageEngineId = null, ?string $newsEngineId = null): array
    {
        $query = self::normalizeQuery($query);
        $page = self::normalizePage($page);
        $category = self::normalizeCategory($category);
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
                'page' => $page,
                'category' => $category,
                'infobox' => null,
                'errors' => [],
                'error' => 'Enter a search query.',
                'source' => 'none',
                'lastPage' => 1,
            ];
        }

        return $this->fromLive($query, $engineId, $page, $category);
    }

    private function fromLive(string $query, string $engineId, int $page, string $category): array
    {
        if ($category === self::CATEGORY_FORUMS) {
            return $this->fromForumSources($query, $page, $category);
        }

        $engine = $this->resolveEngine($engineId, $category);
        $attempt = $this->fetchEngine($engine, $query, $page);
        $errors = [];
        $byEngine = [];
        $usedId = $attempt['id'];
        $lastPageHint = $attempt['lastPage'] ?? null;

        if ($attempt['error'] !== null) {
            $errors[$attempt['id']] = $attempt['error'];
        } else {
            $byEngine[$attempt['id']] = $attempt['results'];
        }

        if ($byEngine === [] && $category === self::CATEGORY_GENERAL) {
            $fallbackId = Settings::normalizeFallback($this->fallback);
            $fallbackEngine = $this->resolveEngine($fallbackId, $category);
            if ($fallbackEngine->id() !== $usedId) {
                $retry = $this->fetchEngine($fallbackEngine, $query, $page);
                if ($retry['error'] !== null) {
                    $errors[$retry['id']] = $retry['error'];
                } else {
                    $byEngine[$retry['id']] = $retry['results'];
                    $usedId = $retry['id'];
                    $lastPageHint = $retry['lastPage'] ?? $lastPageHint;
                }
            }
        }

        return $this->outcome(
            $query,
            $usedId,
            $page,
            $category,
            $byEngine,
            $errors,
            'live',
            $this->liveInfobox($query, $category),
            is_int($lastPageHint) ? $lastPageHint : null,
        );
    }

    private function fetchEngine(Engine $engine, string $query, int $page): array
    {
        $id = $engine->id();
        try {
            $response = $engine->fetch($this->http, $query, $page);
        } catch (\Throwable $exception) {
            return ['id' => $id, 'results' => [], 'error' => $engine->label() . ' failed.'];
        }

        if (!$response->ok()) {
            $detail = $response->error ?? ('returned HTTP ' . $response->status . '.');

            return ['id' => $id, 'results' => [], 'error' => $engine->label() . ': ' . $detail];
        }

        if ($engine->isBlocked($response->body)) {
            return ['id' => $id, 'results' => [], 'error' => $engine->label() . ' blocked the request.'];
        }

        $parsed = $engine->parse($response->body);
        if ($parsed === []) {
            return ['id' => $id, 'results' => [], 'error' => 'No results could be parsed from ' . $engine->label() . '.'];
        }

        return [
            'id' => $id,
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

        return $this->engines[$engineId] ?? new GoogleCseEngine();
    }

    private function fromForumSources(string $query, int $page, string $category): array
    {
        $engines = $this->forumEngines !== [] ? $this->forumEngines : Engines::forumCatalog();
        $byEngine = [];
        $errors = [];

        $responses = [];
        foreach ($engines as $id => $engine) {
            try {
                $responses[$id] = $engine->fetch($this->http, $query, $page);
            } catch (\Throwable $exception) {
                $errors[$id] = $engine->label() . ' failed.';
            }
        }
        foreach ($engines as $id => $engine) {
            $response = $responses[$id] ?? null;
            if ($response === null) {
                $errors[$id] = $engine->label() . ' failed.';
                continue;
            }
            if (!$response->ok()) {
                $errors[$id] = $engine->label() . ' returned HTTP ' . $response->status . '.';
                continue;
            }
            if ($engine->isBlocked($response->body)) {
                $errors[$id] = $engine->label() . ' blocked the request.';
                continue;
            }
            $parsed = $engine->parse($response->body);
            if ($parsed === []) {
                $errors[$id] = 'No results could be parsed from ' . $engine->label() . '.';
                continue;
            }
            $byEngine[$id] = $parsed;
        }

        return $this->outcome($query, array_key_first($byEngine) ?? Engines::REDDIT, $page, $category, $byEngine, $errors, 'live', null);
    }

    private function liveInfobox(string $query, string $category): ?Infobox
    {
        if (!$this->enableInfobox || $category !== self::CATEGORY_GENERAL || $this->infobox === null) {
            return null;
        }

        return $this->infobox->fetch($this->http, $query);
    }

    public static function clientIp(?array $server = null): string
    {
        $server ??= $_SERVER;
        $candidates = [];
        $forwarded = (string) ($server['HTTP_X_FORWARDED_FOR'] ?? '');
        if ($forwarded !== '') {
            $candidates[] = trim(explode(',', $forwarded)[0]);
        }
        $candidates[] = (string) ($server['REMOTE_ADDR'] ?? '');
        foreach ($candidates as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                return $ip;
            }
        }

        return '';
    }

    private function outcome(
        string $query,
        string $engineId,
        int $page,
        string $category,
        array $byEngine,
        array $errors,
        string $source,
        ?Infobox $infobox,
        ?int $lastPageHint = null,
    ): array {
        $results = $this->merger->merge($byEngine, $engineId, array_keys($byEngine));
        $error = null;
        if ($results === []) {
            $error = $errors === []
                ? 'No results found.'
                : implode(' ', array_values($errors));
        }

        $pageSize = 10;
        $engine = $this->resolveEngine($engineId, $category);
        if ($category !== self::CATEGORY_FORUMS) {
            $pageSize = $engine->pageSize();
        }
        $lastPage = self::visibleLastPage($page, count($results), $pageSize);
        if ($lastPageHint !== null) {
            $lastPage = max($lastPage, min($lastPageHint, self::MAX_PAGE));
        }

        return [
            'query' => $query,
            'results' => $results,
            'primary' => $engineId,
            'page' => $page,
            'category' => $category,
            'infobox' => $infobox,
            'errors' => $errors,
            'error' => $error,
            'source' => $source,
            'lastPage' => $lastPage,
        ];
    }
}
