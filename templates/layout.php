<!DOCTYPE html>
<html lang="en" data-theme="<?= \Searcher\View::e($theme ?? \Searcher\Settings::DEFAULT_THEME) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= \Searcher\View::e($pageTitle ?? 'Searcher') ?></title>
    <link rel="icon" href="/static/img/logo.png">
    <link rel="search" type="application/opensearchdescription+xml" title="Searcher" href="/opensearch.xml">
    <link rel="stylesheet" href="/static/css/style.css">
    <link rel="stylesheet" href="/static/css/themes/<?= \Searcher\View::e(in_array($theme ?? '', \Searcher\Settings::THEMES, true) ? $theme : \Searcher\Settings::DEFAULT_THEME) ?>.css">
</head>
<body class="<?= \Searcher\View::e($bodyClass ?? '') ?>">
    <a class="skip-link" href="#content">Skip to content</a>
    <?= $content ?>
    <footer class="site-footer">
        <p>This project is licensed under the BSD 2-Clause License. <a class="site-footer-link" href="<?= \Searcher\View::url('https://github.com/avitldgotlocked/searcher') ?>">GitHub</a></p>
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
