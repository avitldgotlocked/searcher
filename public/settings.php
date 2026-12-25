<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Searcher\Engines;
use Searcher\Region;
use Searcher\Settings;
use Searcher\View;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!Settings::validCsrf($_POST)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Settings were not saved: the form expired or came from another site. Reload the settings page and try again.\n";
        exit;
    }
    Settings::saveFromPost($_POST);
    header('Location: /settings.php?saved=1');
    exit;
}

$restoreToken = isset($_GET['restore']) && is_string($_GET['restore']) ? $_GET['restore'] : '';
$restored = $restoreToken !== '' ? Settings::cookieFromToken($restoreToken) : null;
$source = $restored ?? $_COOKIE;

$csrf = Settings::csrfToken();
header('Cache-Control: no-store');

View::render('settings', [
    'pageTitle' => 'Settings · Searcher',
    'bodyClass' => 'page-settings',
    'csrf' => $csrf,
    'primary' => Settings::primary($source),
    'fallbackEngine' => Settings::fallbackEngine($source),
    'engines' => Engines::generalLabels(),
    'combine' => Settings::combine($source),
    'combineEngines' => Settings::combineEngines($source),
    'showInfobox' => Settings::showInfobox($source),
    'openInNewTab' => Settings::openInNewTab($source),
    'showSnippets' => Settings::showSnippets($source),
    'safesearch' => Settings::safesearch($source),
    'imageChoice' => Settings::imageChoice($source),
    'imageEngines' => Engines::imageLabels(),
    'newsEngine' => Settings::newsEngine($source),
    'newsEngines' => Engines::newsLabels(),
    'forumEngines' => Settings::forumEngines($source),
    'forumChoices' => Engines::forumLabels(),
    'themeChoice' => Settings::theme($source),
    'modeChoice' => Settings::mode($source),
    'region' => Settings::region($source),
    'regions' => Region::labels(),
    'shareToken' => Settings::exportToken(),
    'saved' => isset($_GET['saved']),
    'restored' => $restored !== null,
    'restoreInvalid' => $restoreToken !== '' && $restored === null,
]);
