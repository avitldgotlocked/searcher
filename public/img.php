<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Searcher\Cache;
use Searcher\Env;
use Searcher\ImageProxy;
use Searcher\ProxyConfig;
use Searcher\RateLimiter;
use Searcher\SearchService;

const SEARCHER_IMAGE_WAIT_SECONDS = 6.0;

header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; sandbox");
header('Cross-Origin-Resource-Policy: same-origin');

$refuse = static function (int $status): never {
    http_response_code($status);
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=utf-8');
    if ($status === 429 || $status === 503) {
        header('Retry-After: 30');
    }
    exit;
};

if (!ImageProxy::enabled()) {
    $refuse(404);
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    $refuse(405);
}
if (!in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true)) {
    $refuse(403);
}

$url = ImageProxy::verify($_GET['u'] ?? null, $_GET['e'] ?? null, $_GET['s'] ?? null);
if ($url === null) {
    $refuse(403);
}

$etag = '"' . substr(hash('sha256', $_GET['s']), 0, 32) . '"';
$cacheControl = 'private, max-age=' . max(0, (int) $_GET['e'] - time()) . ', immutable';
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    header('ETag: ' . $etag);
    header('Cache-Control: ' . $cacheControl);
    exit;
}

$limiter = new RateLimiter(Cache::shared());
if (!$limiter->allow(RateLimiter::IMAGES, SearchService::clientIp())) {
    $refuse(429);
}

$slots = Env::int('SEARCHER_IMAGE_PROXY_CONCURRENCY', 8, 1, 64);
$workers = Env::int('PHP_CLI_SERVER_WORKERS', 0);
if ($workers > 1) {
    $slots = max(1, min($slots, $workers - 2));
}
$slot = $limiter->slot(RateLimiter::IMAGES, $slots, SEARCHER_IMAGE_WAIT_SECONDS);
if ($slot === null) {
    $refuse(503);
}

$image = (new ImageProxy(ProxyConfig::fromEnvironment()))->fetch($url);
fclose($slot);
if ($image === null) {
    $refuse(502);
}

header('Content-Type: ' . $image['type']);
header('Content-Length: ' . strlen($image['body']));
header('Content-Disposition: inline; filename="image"');
header('ETag: ' . $etag);
header('Cache-Control: ' . $cacheControl);
echo $image['body'];
