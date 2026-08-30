<header class="topbar<?= !empty($topbarSearch) ? ' topbar-search' : '' ?>">
    <a class="brand" href="/" aria-label="Searcher">
        <img class="brand-logo" src="/static/img/logo.png" alt="">
    </a>
    <?php if (!empty($topbarSearch)): ?>
        <form class="search-form" action="/search.php" method="get" role="search" autocomplete="off">
            <label class="visually-hidden" for="q">Search query</label>
            <span class="search-field">
                <input id="q" type="search" name="q" value="<?= \Searcher\View::e($query ?? '') ?>" placeholder="Search the web" autocomplete="off" autocorrect="off" spellcheck="false" aria-autocomplete="list" aria-controls="suggest-list" aria-expanded="false" required>
                <button type="submit" class="search-submit-icon" aria-label="Search">
                    <?= \Searcher\View::icon('search') ?>
                </button>
                <ul id="suggest-list" class="suggest-list" hidden role="listbox"></ul>
            </span>
            <input type="hidden" name="cat" value="<?= \Searcher\View::e($category ?? \Searcher\SearchService::CATEGORY_GENERAL) ?>">
        </form>
    <?php endif; ?>
    <nav class="topbar-nav" aria-label="Site">
        <a class="nav-link nav-icon" href="/"<?= ($bodyClass ?? '') === 'page-home' ? ' aria-current="page"' : '' ?> aria-label="Home" title="Home">
            <?= \Searcher\View::icon('home') ?>
        </a>
        <a class="nav-link nav-icon" href="/settings.php"<?= ($bodyClass ?? '') === 'page-settings' ? ' aria-current="page"' : '' ?> aria-label="Settings" title="Settings">
            <?= \Searcher\View::icon('settings') ?>
        </a>
    </nav>
</header>
