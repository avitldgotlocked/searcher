<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Searcher\Autocomplete;
use Searcher\Cache;
use Searcher\HttpClient;
use Searcher\RateLimiter;
use Searcher\SearchService;

header('Content-Type: application/x-suggestions+json; charset=utf-8');
header('Cache-Control: no-store');

$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;

if ($query === '' || strlen($query) > 80) {
    echo json_encode([$query, []], $jsonFlags);
    exit;
}

if (!(new RateLimiter(Cache::shared()))->allow(RateLimiter::SUGGEST, SearchService::clientIp())) {
    RateLimiter::reject(true);
}

$suggestions = (new Autocomplete(Cache::shared(), Cache::queryTtl()))->suggest(new HttpClient(), $query);
echo json_encode([$query, $suggestions], $jsonFlags);
