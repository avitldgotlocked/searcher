<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Searcher\View;

View::render('home', [
    'pageTitle' => 'Searcher',
    'query' => '',
    'bodyClass' => 'page-home',
    'scripts' => ['/static/js/autocomplete.js'],
]);
