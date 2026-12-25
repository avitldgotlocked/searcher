<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Searcher\Bangs;
use Searcher\Cache;
use Searcher\RateLimiter;
use Searcher\Region;
use Searcher\SearchContext;
use Searcher\SearchService;
use Searcher\Settings;
use Searcher\View;

$query = SearchService::normalizeQuery(isset($_GET['q']) && is_string($_GET['q']) ? $_GET['q'] : '');
if ($query === '') {
    header('Location: /');
    exit;
}

$category = SearchService::normalizeCategory($_GET['cat'] ?? SearchService::CATEGORY_GENERAL);
$timeRange = SearchContext::normalizeTimeRange($_GET['t'] ?? '');

$bang = Bangs::parse($query, Region::language());
if ($bang !== null && $bang['type'] === 'redirect') {
    header('Cache-Control: no-store');
    header('Location: ' . $bang['url'], true, 302);
    exit;
}
if ($bang !== null && $bang['type'] === 'category') {
    $target = ['q' => $bang['query'] !== '' ? $bang['query'] : null, 'cat' => $bang['category'], 't' => $timeRange !== '' ? $timeRange : null];
    header('Location: /search.php?' . http_build_query(array_filter($target, static fn ($v) => $v !== null), '', '&', PHP_QUERY_RFC3986));
    exit;
}

if (!(new RateLimiter(Cache::shared()))->allow(RateLimiter::SEARCH, SearchService::clientIp())) {
    RateLimiter::reject();
}

$page = SearchService::normalizePage($_GET['p'] ?? 1);
$outcome = SearchService::fromEnvironment()->search($query, Settings::primary(), $page, $category, null, null, $timeRange);

if ($outcome['infobox']?->private === true) {
    header('Cache-Control: no-store');
}

View::render('results', [
    'pageTitle' => $outcome['query'] . ' · Searcher',
    'query' => $outcome['query'],
    'results' => $outcome['results'],
    'error' => $outcome['error'],
    'notice' => $outcome['notice'],
    'primary' => $outcome['primary'],
    'used' => $outcome['used'],
    'errors' => $outcome['errors'],
    'page' => $outcome['page'],
    'lastPage' => $outcome['lastPage'],
    'category' => $outcome['category'],
    'infobox' => $outcome['infobox'],
    'source' => $outcome['source'],
    'timeRange' => $outcome['timeRange'],
    'timeSupported' => $outcome['timeSupported'],
    'bodyClass' => 'page-results',
]);
