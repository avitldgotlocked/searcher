<?php
$topbarSearch = true;
require __DIR__ . '/topbar.php';
$isImages = ($category ?? '') === \Searcher\SearchService::CATEGORY_IMAGES;
$linkAttrs = \Searcher\View::externalLinkAttrs();
$showSnippets = \Searcher\Settings::showSnippets();
$scripts = ['/static/js/autocomplete.js'];
if ($isImages) {
    $scripts[] = '/static/js/images.js';
}
?>
<main id="content" class="results<?= $isImages ? ' results-images' : '' ?>">
    <?php require __DIR__ . '/tabs.php'; ?>

    <?php if (($infobox ?? null) instanceof \Searcher\Infobox && $infobox->url !== ''): ?>
        <aside class="infobox">
            <?php if ($infobox->imageUrl !== null && \Searcher\View::url($infobox->imageUrl) !== ''): ?>
                <img class="infobox-image" src="<?= \Searcher\View::url($infobox->imageUrl) ?>" alt="">
            <?php endif; ?>
            <div class="infobox-body">
                <a class="infobox-title" href="<?= \Searcher\View::url($infobox->url) ?>"<?= $linkAttrs ?>><?= \Searcher\View::e($infobox->title) ?></a>
                <?php if ($infobox->hero !== ''): ?>
                    <p class="infobox-hero"><?= \Searcher\View::e($infobox->hero) ?></p>
                <?php endif; ?>
                <?php if ($infobox->extract !== ''): ?>
                    <p class="infobox-extract"><?= \Searcher\View::e($infobox->extract) ?></p>
                <?php endif; ?>
                <?php if ($infobox->facts !== []): ?>
                    <dl class="infobox-facts">
                        <?php foreach ($infobox->facts as $fact): ?>
                            <dt><?= \Searcher\View::e($fact['label']) ?></dt>
                            <dd><?= \Searcher\View::e($fact['value']) ?></dd>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
                <p class="infobox-source"><?= \Searcher\View::e($infobox->source) ?></p>
            </div>
        </aside>
    <?php endif; ?>

    <?php if (($results ?? []) === []): ?>
        <p class="notice"><?= \Searcher\View::e((string) ($error ?: ('No results found' . ($query !== '' ? ' for “' . $query . '”' : '') . '.'))) ?></p>
    <?php else: ?>
        <p class="meta"><?= count($results) ?> result<?= count($results) === 1 ? '' : 's' ?> · <?= \Searcher\View::e(\Searcher\View::categoryLabel((string) ($category ?? \Searcher\SearchService::CATEGORY_GENERAL))) ?> · page <?= (int) ($page ?? 1) ?></p>
        <?php if (($errors ?? []) !== []): ?>
            <p class="notice"><?= \Searcher\View::e(implode(' ', array_values($errors))) ?> Showing <?= \Searcher\View::e(\Searcher\Engines::LABELS[$primary ?? ''] ?? (string) ($primary ?? '')) ?> instead.</p>
        <?php endif; ?>
        <?php if ($isImages): ?>
            <ul class="image-grid">
                <?php foreach ($results as $result): ?>
                    <?php
                        $full = \Searcher\View::url((string) ($result->imageUrl ?? $result->thumbnailUrl ?? ''));
                        $thumb = \Searcher\View::url((string) ($result->thumbnailUrl ?? $result->imageUrl ?? ''));
                        $pageUrl = \Searcher\View::url($result->url);
                    ?>
                    <?php if ($thumb !== '' && $pageUrl !== ''): ?>
                    <li class="image-card">
                        <button
                            type="button"
                            class="image-card-open"
                            data-full="<?= $full !== '' ? $full : $thumb ?>"
                            data-page="<?= $pageUrl ?>"
                            data-title="<?= \Searcher\View::e($result->title) ?>"
                            data-display="<?= \Searcher\View::e($result->displayUrl) ?>"
                            aria-label="<?= \Searcher\View::e($result->title) ?>"
                        >
                            <img src="<?= $thumb ?>" alt="" referrerpolicy="no-referrer">
                        </button>
                    </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <dialog class="image-preview" id="image-preview" aria-labelledby="preview-title">
                <div class="preview-sheet">
                    <button type="button" class="preview-close" data-preview-close aria-label="Close">×</button>
                    <div class="preview-stage">
                        <button type="button" class="preview-nav preview-prev" data-preview-prev aria-label="Previous image">‹</button>
                        <img class="preview-image" alt="" referrerpolicy="no-referrer">
                        <button type="button" class="preview-nav preview-next" data-preview-next aria-label="Next image">›</button>
                    </div>
                    <div class="preview-meta">
                        <h2 id="preview-title" class="preview-heading"></h2>
                        <p class="preview-url"></p>
                        <a class="preview-visit" href="#"<?= $linkAttrs ?>>Visit page</a>
                    </div>
                </div>
            </dialog>
        <?php else: ?>
            <ol class="result-list">
                <?php foreach ($results as $result): ?>
                    <?php if ($result->url === '' || \Searcher\View::url($result->url) === '') { continue; } ?>
                    <li class="result">
                        <a class="result-title" href="<?= \Searcher\View::url($result->url) ?>"<?= $linkAttrs ?>><?= \Searcher\View::e($result->title) ?></a>
                        <div class="result-url"><?= \Searcher\View::e($result->displayUrl) ?></div>
                        <?php if ($showSnippets && $result->snippet !== ''): ?>
                            <p class="result-snippet"><?= \Searcher\View::e($result->snippet) ?></p>
                        <?php endif; ?>
                            <p class="source-badges">
                                <?php foreach ($result->sources as $engineId): ?>
                                    <span class="source-badge"><?= \Searcher\View::e(\Searcher\Engines::LABELS[$engineId] ?? $engineId) ?></span>
                                <?php endforeach; ?>
                                <?php $archive = \Searcher\View::archiveUrl($result->url); ?>
                                <?php if ($archive !== ''): ?>
                                    <a class="source-badge archive-badge" href="<?= \Searcher\View::url($archive) ?>"<?= $linkAttrs ?>>Web Archive</a>
                                <?php endif; ?>
                            </p>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    <?php endif; ?>

    <?php
        $currentPage = (int) ($page ?? 1);
        $lastPage = (int) ($lastPage ?? $currentPage);
        if ($lastPage < $currentPage) {
            $lastPage = $currentPage;
        }
        if ($lastPage > \Searcher\SearchService::MAX_PAGE) {
            $lastPage = \Searcher\SearchService::MAX_PAGE;
        }
    ?>
    <?php if ($query !== '' && $lastPage > 1): ?>
        <nav class="pagination" aria-label="Pages">
            <?php for ($p = \Searcher\SearchService::MIN_PAGE; $p <= $lastPage; $p++): ?>
                <?php if ($p === $currentPage): ?>
                    <span class="current" aria-current="page"><?= $p ?></span>
                <?php else: ?>
                    <a href="/search.php?<?= http_build_query(['q' => $query, 'p' => $p, 'cat' => $category ?? \Searcher\SearchService::CATEGORY_GENERAL], '', '&', PHP_QUERY_RFC3986) ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</main>
