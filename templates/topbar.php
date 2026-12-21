<?php
$isHomePage = ($bodyClass ?? '') === 'page-home';
$isSettingsPage = ($bodyClass ?? '') === 'page-settings';
?>
<header class="topbar<?= !empty($topbarSearch) ? ' topbar-search' : '' ?>">
    <div class="topbar-inner">
        <a class="brand" href="/" aria-label="Searcher home">
            <img class="brand-logo" src="/static/img/logo.png" alt="">
            <span class="brand-name">Searcher</span>
        </a>
        <?php if (!empty($topbarSearch)): ?>
            <form class="search-form" action="/search.php" method="get" role="search" autocomplete="off">
                <label class="visually-hidden" for="q">Search query</label>
                <span class="search-field">
                    <span class="search-lead"><?= \Searcher\View::icon('search') ?></span>
                    <input id="q" type="search" name="q" value="<?= \Searcher\View::e($query ?? '') ?>" placeholder="Search the web" autocomplete="off" autocorrect="off" spellcheck="false" aria-autocomplete="list" aria-controls="suggest-list" aria-expanded="false" required>
                    <button type="submit" class="search-submit-icon" aria-label="Search">
                        <?= \Searcher\View::icon('chevron-right') ?>
                    </button>
                    <ul id="suggest-list" class="suggest-list" hidden role="listbox"></ul>
                </span>
                <input type="hidden" name="cat" value="<?= \Searcher\View::e($category ?? \Searcher\SearchService::CATEGORY_GENERAL) ?>">
                <?php if (($timeRange ?? '') !== ''): ?>
                    <input type="hidden" name="t" value="<?= \Searcher\View::e((string) $timeRange) ?>">
                <?php endif; ?>
            </form>
        <?php endif; ?>
        <nav class="topbar-nav" aria-label="Site">
            <?php if (!$isHomePage): ?>
                <a class="icon-btn" href="/" aria-label="Home" title="Home">
                    <?= \Searcher\View::icon('home') ?>
                </a>
            <?php endif; ?>
            <a class="icon-btn" href="/settings.php"<?= $isSettingsPage ? ' aria-current="page"' : '' ?> aria-label="Settings" title="Settings">
                <?= \Searcher\View::icon('settings') ?>
            </a>
        </nav>
    </div>
    <?php if (!empty($topbarSearch)): ?>
        <div class="tabs-row">
            <?php require __DIR__ . '/tabs.php'; ?>
        </div>
    <?php endif; ?>
</header>
