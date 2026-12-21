<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
if (!is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "Run composer install first.\n");
    exit(2);
}
require $root . '/vendor/autoload.php';

use Searcher\Engine;
use Searcher\Engines;
use Searcher\HttpClient;

$args = array_slice($argv, 1);
$filter = null;
$query = 'privacy';
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '-e' && isset($args[$i + 1])) {
        $filter = strtolower($args[++$i]);
    } else {
        $query = $args[$i];
    }
}

$groups = [
    'web' => Engines::catalog(),
    'images' => Engines::imageCatalog(),
    'news' => Engines::newsCatalog(),
    'forums' => Engines::forumCatalog(),
];

$http = new HttpClient();
$failures = 0;
$tty = function_exists('posix_isatty') && posix_isatty(STDOUT);
$paint = static fn (string $text, string $code): string => $tty ? "\033[{$code}m{$text}\033[0m" : $text;

foreach ($groups as $group => $engines) {
    foreach ($engines as $id => $engine) {
        if ($filter !== null && !str_contains((string) $id, $filter)) {
            continue;
        }
        $started = microtime(true);
        $status = 'OK';
        $detail = '';
        try {
            $response = $engine->fetch($http, $query, 1);
            if (!$response->ok()) {
                $status = 'FAIL';
                $detail = $response->error ?? ('HTTP ' . $response->status);
            } elseif ($engine->isBlocked($response->body)) {
                $status = 'BLOCKED';
            } else {
                $count = count($engine->parse($response->body));
                if ($count === 0) {
                    $status = 'EMPTY';
                    $detail = 'no results parsed (markup may have changed)';
                } else {
                    $detail = $count . ' results';
                }
            }
        } catch (Throwable $e) {
            $status = 'ERROR';
            $detail = $e->getMessage();
        }
        $ms = (int) round((microtime(true) - $started) * 1000);
        if ($status !== 'OK') {
            $failures++;
        }
        printf(
            "%-8s %-14s %-9s %6d ms  %s\n",
            $group,
            $id,
            $paint(str_pad($status, 7), $status === 'OK' ? '32' : '31'),
            $ms,
            $detail,
        );
    }
}

exit($failures === 0 ? 0 : 1);
