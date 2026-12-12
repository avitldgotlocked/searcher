<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Searcher\Engines;
use Searcher\Settings;
use Searcher\View;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    Settings::saveFromPost($_POST);
    header('Location: /settings.php?saved=1');
    exit;
}

View::render('settings', [
    'pageTitle' => 'Settings · Searcher',
    'bodyClass' => 'page-settings',
    'primary' => Settings::primary(),
    'fallbackEngine' => Settings::fallbackEngine(),
    'engines' => Engines::generalLabels(),
    'showInfobox' => Settings::showInfobox(),
    'openInNewTab' => Settings::openInNewTab(),
    'showSnippets' => Settings::showSnippets(),
    'safesearch' => Settings::safesearch(),
    'imageEngine' => Settings::imageEngine(),
    'imageEngines' => Engines::imageLabels(),
    'newsEngine' => Settings::newsEngine(),
    'newsEngines' => Engines::newsLabels(),
    'forumEngines' => Settings::forumEngines(),
    'forumChoices' => Engines::forumLabels(),
    'theme' => Settings::theme(),
    'mode' => Settings::mode(),
    'saved' => isset($_GET['saved']),
]);
