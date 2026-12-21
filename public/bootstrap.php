<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(500);
    echo 'Dependencies are missing. Run composer install first.';
    exit(1);
}

require $autoload;

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
$imgSrc = \Searcher\ImageProxy::enabled() ? "'self'" : "'self' http: https:";
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src {$imgSrc}; connect-src 'self'; font-src 'none'; object-src 'none'; media-src 'none'; frame-src 'none'; worker-src 'none'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");
header('Cross-Origin-Opener-Policy: same-origin');
