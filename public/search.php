<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Searcher\SearchService;
use Searcher\Settings;
use Searcher\View;

$query = SearchService::normalizeQuery(isset($_GET['q']) ? (string) $_GET['q'] : '');
if ($query === '') {
    header('Location: /');
    exit;
}

$page = SearchService::normalizePage($_GET['p'] ?? 1);
$category = SearchService::normalizeCategory($_GET['cat'] ?? SearchService::CATEGORY_GENERAL);
$outcome = SearchService::fromEnvironment()->search($query, Settings::primary(), $page, $category);

View::render('results', [
    'pageTitle' => $outcome['query'] . ' · Searcher',
    'query' => $outcome['query'],
    'results' => $outcome['results'],
    'error' => $outcome['error'],
    'primary' => $outcome['primary'],
    'errors' => $outcome['errors'],
    'page' => $outcome['page'],
    'lastPage' => $outcome['lastPage'],
    'category' => $outcome['category'],
    'infobox' => $outcome['infobox'],
    'source' => $outcome['source'],
    'bodyClass' => 'page-results',
]);
