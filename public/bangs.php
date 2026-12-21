<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Searcher\View;

View::render('bangs', [
    'pageTitle' => 'Bangs · Searcher',
    'bodyClass' => 'page-settings',
]);
