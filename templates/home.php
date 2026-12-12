<?php
require __DIR__ . '/topbar.php';
$homeCategories = [
    \Searcher\SearchService::CATEGORY_GENERAL => ['label' => 'Web', 'icon' => 'general'],
    \Searcher\SearchService::CATEGORY_IMAGES => ['label' => 'Images', 'icon' => 'image'],
    \Searcher\SearchService::CATEGORY_NEWS => ['label' => 'News', 'icon' => 'news'],
    \Searcher\SearchService::CATEGORY_FORUMS => ['label' => 'Forums', 'icon' => 'forums'],
];
?>
<main id="content" class="home">
    <div class="home-panel">
        <div class="home-brand">
            <img class="home-logo" src="/static/img/logo.png" alt="">
            <h1 class="home-title">Searcher</h1>
        </div>
        <form class="search-form home-form" action="/search.php" method="get" role="search" autocomplete="off">
            <label class="visually-hidden" for="q">Search query</label>
            <span class="search-field">
                <span class="search-lead"><?= \Searcher\View::icon('search') ?></span>
                <input id="q" type="search" name="q" value="<?= \Searcher\View::e($query ?? '') ?>" placeholder="Search the web privately" autocomplete="off" autocorrect="off" spellcheck="false" aria-autocomplete="list" aria-controls="suggest-list" aria-expanded="false" autofocus required>
                <button type="submit" class="search-submit-icon" aria-label="Search">
                    <?= \Searcher\View::icon('chevron-right') ?>
                </button>
                <ul id="suggest-list" class="suggest-list" hidden role="listbox"></ul>
            </span>
            <fieldset class="home-chips">
                <legend class="visually-hidden">Search type</legend>
                <?php foreach ($homeCategories as $cat => $chip): ?>
                    <label class="chip">
                        <input class="sr-input" type="radio" name="cat" value="<?= \Searcher\View::e($cat) ?>"<?= $cat === \Searcher\SearchService::CATEGORY_GENERAL ? ' checked' : '' ?>>
                        <span><?= \Searcher\View::icon($chip['icon']) ?><?= \Searcher\View::e($chip['label']) ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        </form>
        <p class="tagline"><?= \Searcher\View::icon('shield') ?> Results from many engines, without the tracking.</p>
    </div>
</main>
