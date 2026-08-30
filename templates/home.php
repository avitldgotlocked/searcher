<?php require __DIR__ . '/topbar.php'; ?>
<main id="content" class="home">
    <div class="home-panel">
        <div class="home-brand">
            <img class="home-logo" src="/static/img/logo.png" alt="">
            <h1 class="home-title">Searcher</h1>
        </div>
        <p class="tagline">Search the internet with sources from various engines anonymously</p>
        <form class="search-form home-form" action="/search.php" method="get" role="search" autocomplete="off">
            <label class="visually-hidden" for="q">Search query</label>
            <span class="search-field">
                <input id="q" type="search" name="q" value="<?= \Searcher\View::e($query ?? '') ?>" placeholder="Search the web" autocomplete="off" autocorrect="off" spellcheck="false" aria-autocomplete="list" aria-controls="suggest-list" aria-expanded="false" autofocus required>
                <button type="submit" class="search-submit-icon" aria-label="Search">
                    <?= \Searcher\View::icon('search') ?>
                </button>
                <ul id="suggest-list" class="suggest-list" hidden role="listbox"></ul>
            </span>
        </form>
    </div>
</main>
