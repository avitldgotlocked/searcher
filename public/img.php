<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

use Searcher\Cache;
use Searcher\ImageProxy;
use Searcher\RateLimiter;
use Searcher\SearchService;

ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cross-Origin-Resource-Policy: same-origin');

$url = isset($_GET['u']) && is_string($_GET['u']) ? $_GET['u'] : '';
$signature = isset($_GET['s']) && is_string($_GET['s']) ? $_GET['s'] : '';

if (!ImageProxy::enabled() || $url === '' || !ImageProxy::verify($url, $signature)) {
    http_response_code(403);
    header('Cache-Control: no-store');
    exit;
}

if (!(new RateLimiter(Cache::shared()))->allow(RateLimiter::IMAGES, SearchService::clientIp())) {
    RateLimiter::reject();
}

$result = ImageProxy::fetch($url);
if (!isset($result['body'])) {
    http_response_code((int) ($result['status'] ?? 502));
    header('Cache-Control: public, max-age=300');
    exit;
}

header('Content-Type: ' . $result['type']);
header('Content-Length: ' . strlen($result['body']));
header('Content-Disposition: inline');
header('Cache-Control: public, max-age=86400, immutable');
echo $result['body'];
