<?php
require __DIR__ . '/topbar.php';
$categoryLabels = [
    \Searcher\SearchService::CATEGORY_GENERAL => 'Web results',
    \Searcher\SearchService::CATEGORY_IMAGES => 'Images tab',
    \Searcher\SearchService::CATEGORY_NEWS => 'News tab',
    \Searcher\SearchService::CATEGORY_FORUMS => 'Forums tab',
];
?>
<main id="content" class="settings">
    <div class="settings-shell settings-shell-single">
        <div class="settings-main">
            <header class="settings-header">
                <h1>Bangs</h1>
                <p>Start or end a search with a bang to jump straight to another site or tab, for example <code>!w privacy</code> or <code>rust lifetimes !so</code>. A bang on its own opens the site's home page.</p>
            </header>

            <section class="settings-section">
                <div class="section-head">
                    <h2>Search tabs</h2>
                    <p class="section-help">These stay on Searcher and switch the result type.</p>
                </div>
                <dl class="bang-list">
                    <?php foreach (\Searcher\Bangs::CATEGORY as $bang => $category): ?>
                        <div class="bang-row">
                            <dt><code>!<?= \Searcher\View::e($bang) ?></code></dt>
                            <dd><?= \Searcher\View::e($categoryLabels[$category] ?? $category) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <section class="settings-section">
                <div class="section-head">
                    <h2>Other sites</h2>
                    <p class="section-help">These send your query directly to the site named, so its privacy policy applies from there.</p>
                </div>
                <dl class="bang-list">
                    <?php foreach (\Searcher\Bangs::EXTERNAL as $bang => [$label]): ?>
                        <div class="bang-row">
                            <dt><code>!<?= \Searcher\View::e($bang) ?></code></dt>
                            <dd><?= \Searcher\View::e($label) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>
        </div>
    </div>
</main>
