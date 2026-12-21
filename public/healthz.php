<?php

declare(strict_types=1);

$root = dirname(__DIR__);
if (!is_file($root . '/vendor/autoload.php')) {
    http_response_code(503);
    header('Content-Type: application/json');
    echo '{"status":"error","error":"dependencies missing"}';
    exit;
}
require $root . '/vendor/autoload.php';

use Searcher\Cache;
use Searcher\EngineStats;

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$cache = Cache::shared();
$body = [
    'status' => 'ok',
    'time' => gmdate('c'),
    'php' => PHP_VERSION,
    'cache_writable' => $cache->writable(),
];

if (isset($_GET['engines'])) {
    $body['engines'] = EngineStats::shared()->all();
}

echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
