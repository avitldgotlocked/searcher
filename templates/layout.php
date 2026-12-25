<?php
$layoutTheme = in_array($theme ?? '', \Searcher\Settings::THEMES, true) ? $theme : \Searcher\Settings::DEFAULT_THEME;
$layoutMode = in_array($mode ?? '', \Searcher\Settings::MODES, true) ? $mode : \Searcher\Settings::DEFAULT_MODE;
$colorScheme = match ($layoutMode) {
    \Searcher\Settings::MODE_LIGHT => 'light',
    \Searcher\Settings::MODE_SYSTEM => 'dark light',
    default => 'dark',
};
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= \Searcher\View::e($layoutTheme) ?>" data-mode="<?= \Searcher\View::e($layoutMode) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="<?= \Searcher\View::e($colorScheme) ?>">
    <meta name="referrer" content="no-referrer">
    <title><?= \Searcher\View::e($pageTitle ?? 'Searcher') ?></title>
    <link rel="icon" href="/static/img/logo.png">
    <link rel="search" type="application/opensearchdescription+xml" title="Searcher" href="/opensearch.xml">
    <link rel="stylesheet" href="/static/css/style.css">
    <link rel="stylesheet" href="/static/css/themes/<?= \Searcher\View::e($layoutTheme) ?>.css">
</head>
<body class="<?= \Searcher\View::e($bodyClass ?? '') ?>">
    <a class="skip-link" href="#content">Skip to content</a>
    <?= $content ?>
    <footer class="site-footer">
        <div class="footer-inner">
            <p>Private by design: no tracking, no profiles. Licensed under BSD 2-Clause.</p>
            <nav class="footer-links" aria-label="Footer">
                <a href="/settings.php"><?= \Searcher\View::icon('sliders') ?> Settings</a>
                <a href="/bangs.php"><?= \Searcher\View::icon('search') ?> Bangs</a>
                <a href="<?= \Searcher\View::url('https://github.com/avitldgotlocked/searcher') ?>" rel="noopener noreferrer"><?= \Searcher\View::icon('github') ?> Source</a>
                <a href="<?= \Searcher\View::url('https://ko-fi.com/avitldvd') ?>" rel="noopener noreferrer"><?= \Searcher\View::icon('heart') ?> Donate</a>
            </nav>
        </div>
    </footer>
    <?php if (!empty($scripts) && is_array($scripts)): ?>
        <?php foreach ($scripts as $src): ?>
            <?php $src = \Searcher\View::scriptSrc((string) $src); ?>
            <?php if ($src !== null): ?>
                <script src="<?= \Searcher\View::e($src) ?>" defer></script>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
