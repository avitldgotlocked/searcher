<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Searcher\Autocomplete;
use Searcher\HttpClient;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$query = trim((string) ($_GET['q'] ?? ''));
$autocomplete = new Autocomplete();
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;

if ($query === '' || strlen($query) > 80) {
    echo json_encode(['query' => $query, 'suggestions' => []], $jsonFlags);
    exit;
}

$suggestions = $autocomplete->suggest(new HttpClient(), $query);
echo json_encode(['query' => $query, 'suggestions' => $suggestions], $jsonFlags);
