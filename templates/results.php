<?php
$topbarSearch = true;
require __DIR__ . '/topbar.php';
$isImages = ($category ?? '') === \Searcher\SearchService::CATEGORY_IMAGES;
$isForums = ($category ?? '') === \Searcher\SearchService::CATEGORY_FORUMS;
$linkAttrs = \Searcher\View::externalLinkAttrs();
$showSnippets = \Searcher\Settings::showSnippets();
$scripts = ['/static/js/autocomplete.js'];
if ($isImages) {
    $scripts[] = '/static/js/images.js';
}
$resultCount = count($results ?? []);
$primaryLabel = \Searcher\Engines::LABELS[$primary ?? ''] ?? (string) ($primary ?? '');
$usedLabels = array_map(static fn ($id) => \Searcher\Engines::LABELS[$id] ?? (string) $id, $used ?? []);
$viaLabel = $usedLabels !== [] ? implode(' + ', $usedLabels) : $primaryLabel;
$timeRange = \Searcher\SearchContext::normalizeTimeRange($timeRange ?? '');
$timeSupported = $timeSupported ?? true;
$hasInfobox = ($infobox ?? null) instanceof \Searcher\Infobox;

$currentPage = (int) ($page ?? 1);
$lastPage = (int) ($lastPage ?? $currentPage);
if ($lastPage < $currentPage) {
    $lastPage = $currentPage;
}
if ($lastPage > \Searcher\SearchService::MAX_PAGE) {
    $lastPage = \Searcher\SearchService::MAX_PAGE;
}
$searchHref = static function (array $overrides) use ($query, $category, $timeRange): string {
    $params = array_merge(['q' => $query, 'cat' => $category ?? \Searcher\SearchService::CATEGORY_GENERAL, 't' => $timeRange], $overrides);
    if (($params['cat'] ?? '') === \Searcher\SearchService::CATEGORY_GENERAL) {
        unset($params['cat']);
    }
    if (($params['t'] ?? '') === '') {
        unset($params['t']);
    }

    return '/search.php?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
};
$pageHref = static fn (int $p): string => $searchHref(['p' => $p]);
?>
<main id="content" class="results<?= $isImages ? ' results-images' : '' ?>">
    <div class="results-shell">
        <div class="results-main">
            <nav class="time-filter" aria-label="Time range">
                <?php foreach (\Searcher\SearchContext::TIME_LABELS as $range => $label): ?>
                    <?php if ($range === $timeRange): ?>
                        <span class="time-option current" aria-current="true"><?= \Searcher\View::e($label) ?></span>
                    <?php else: ?>
                        <a class="time-option" href="<?= \Searcher\View::e($searchHref(['t' => $range, 'p' => null])) ?>"><?= \Searcher\View::e($label) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <?php if (!$timeSupported): ?>
                <p class="notice" role="status"><?= \Searcher\View::icon('alert') ?><span><?= \Searcher\View::e($viaLabel) ?> cannot filter by date for this range, so results may be older.</span></p>
            <?php endif; ?>
            <?php if ($resultCount === 0): ?>
                <div class="empty-state">
                    <span class="empty-icon"><?= \Searcher\View::icon('search-x') ?></span>
                    <h2>No results<?= $query !== '' ? ' for “' . \Searcher\View::e($query) . '”' : '' ?></h2>
                    <p><?= \Searcher\View::e((string) ($error ?: 'Try different keywords, or pick another engine in Settings.')) ?></p>
                    <a class="btn btn-ghost" href="/settings.php"><?= \Searcher\View::icon('sliders') ?> Change engines</a>
                </div>
            <?php else: ?>
                <p class="results-meta">
                    <?= $resultCount ?> result<?= $resultCount === 1 ? '' : 's' ?>
                    · Page <?= $currentPage ?>
                    <?php if ($viaLabel !== ''): ?>
                        · via <?= \Searcher\View::e($viaLabel) ?>
                    <?php endif; ?>
                </p>
                <?php if (($notice ?? null) !== null && $notice !== ''): ?>
                    <p class="notice" role="status"><?= \Searcher\View::icon('alert') ?><span><?= \Searcher\View::e($notice) ?></span></p>
                <?php endif; ?>

                <?php if ($isImages): ?>
                    <ul class="image-grid">
                        <?php foreach ($results as $result): ?>
                            <?php
                                $full = \Searcher\View::image($result->imageUrl ?? $result->thumbnailUrl);
                                $thumb = \Searcher\View::image($result->thumbnailUrl ?? $result->imageUrl);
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
                                    <img src="<?= $thumb ?>" alt="" loading="lazy" referrerpolicy="no-referrer">
                                    <span class="image-card-caption" aria-hidden="true">
                                        <span class="image-card-title"><?= \Searcher\View::e($result->title) ?></span>
                                        <span class="image-card-host"><?= \Searcher\View::e(\Searcher\View::host($result->url)) ?></span>
                                    </span>
                                </button>
                            </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                    <dialog class="image-preview" id="image-preview" aria-labelledby="preview-title">
                        <div class="preview-sheet">
                            <button type="button" class="preview-close" data-preview-close aria-label="Close"><?= \Searcher\View::icon('close') ?></button>
                            <div class="preview-stage">
                                <button type="button" class="preview-nav preview-prev" data-preview-prev aria-label="Previous image"><?= \Searcher\View::icon('chevron-left') ?></button>
                                <img class="preview-image" alt="" referrerpolicy="no-referrer">
                                <button type="button" class="preview-nav preview-next" data-preview-next aria-label="Next image"><?= \Searcher\View::icon('chevron-right') ?></button>
                            </div>
                            <div class="preview-meta">
                                <h2 id="preview-title" class="preview-heading"></h2>
                                <p class="preview-url"></p>
                                <a class="preview-visit btn btn-primary" href="#"<?= $linkAttrs ?>>Visit page <?= \Searcher\View::icon('external') ?></a>
                            </div>
                        </div>
                    </dialog>
                <?php else: ?>
                    <ol class="result-list">
                        <?php foreach ($results as $result): ?>
                            <?php if ($result->url === '' || \Searcher\View::url($result->url) === '') { continue; } ?>
                            <?php
                                $host = \Searcher\View::host($result->url);
                                $crumbs = \Searcher\View::breadcrumb($result->url);
                            ?>
                            <li class="result">
                                <div class="result-site">
                                    <span class="result-avatar" aria-hidden="true"><?= \Searcher\View::e(\Searcher\View::initial($host !== '' ? $host : $result->title)) ?></span>
                                    <span class="result-site-text">
                                        <span class="result-host"><?= \Searcher\View::e($host !== '' ? $host : $result->displayUrl) ?></span>
                                        <span class="result-crumbs"><?= \Searcher\View::e($crumbs !== [] ? implode(' › ', $crumbs) : $result->displayUrl) ?></span>
                                    </span>
                                </div>
                                <a class="result-title" href="<?= \Searcher\View::url($result->url) ?>"<?= $linkAttrs ?>><?= \Searcher\View::e($result->title) ?></a>
                                <?php if ($showSnippets && $result->snippet !== ''): ?>
                                    <p class="result-snippet"><?= \Searcher\View::e($result->snippet) ?></p>
                                <?php endif; ?>
                                <p class="result-footer">
                                    <?php foreach ($result->sources as $engineId): ?>
                                        <span class="source-badge"><?= \Searcher\View::e(\Searcher\Engines::LABELS[$engineId] ?? $engineId) ?></span>
                                    <?php endforeach; ?>
                                    <?php $archive = \Searcher\View::archiveUrl($result->url); ?>
                                    <?php if ($archive !== ''): ?>
                                        <a class="archive-link" href="<?= \Searcher\View::url($archive) ?>"<?= $linkAttrs ?>><?= \Searcher\View::icon('archive') ?> Archived</a>
                                    <?php endif; ?>
                                </p>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($query !== '' && $lastPage > 1): ?>
                <nav class="pagination" aria-label="Pages">
                    <?php if ($currentPage > \Searcher\SearchService::MIN_PAGE): ?>
                        <a class="page-btn page-step" href="<?= \Searcher\View::e($pageHref($currentPage - 1)) ?>" rel="prev" aria-label="Previous page"><?= \Searcher\View::icon('chevron-left') ?><span class="page-step-label">Previous</span></a>
                    <?php endif; ?>
                    <?php for ($p = \Searcher\SearchService::MIN_PAGE; $p <= $lastPage; $p++): ?>
                        <?php if ($p === $currentPage): ?>
                            <span class="page-btn current" aria-current="page"><?= $p ?></span>
                        <?php else: ?>
                            <a class="page-btn" href="<?= \Searcher\View::e($pageHref($p)) ?>"><?= $p ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($currentPage < $lastPage): ?>
                        <a class="page-btn page-step next" href="<?= \Searcher\View::e($pageHref($currentPage + 1)) ?>" rel="next" aria-label="Next page"><span class="page-step-label">Next</span><?= \Searcher\View::icon('chevron-right') ?></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

        <?php if ($hasInfobox && !$isImages): ?>
            <aside class="results-aside" aria-label="Quick answer">
                <div class="infobox">
                    <?php if ($infobox->imageUrl !== null && \Searcher\View::image($infobox->imageUrl) !== ''): ?>
                        <div class="infobox-media">
                            <img class="infobox-image" src="<?= \Searcher\View::image($infobox->imageUrl) ?>" alt="" referrerpolicy="no-referrer">
                        </div>
                    <?php endif; ?>
                    <?php if ($infobox->swatch !== ''): ?>
                        <svg class="infobox-swatch" viewBox="0 0 1 1" preserveAspectRatio="none" aria-hidden="true"><rect width="1" height="1" fill="<?= \Searcher\View::e($infobox->swatch) ?>"/></svg>
                    <?php endif; ?>
                    <div class="infobox-body">
                        <p class="infobox-kicker"><?= \Searcher\View::e($infobox->source) ?></p>
                        <h2 class="infobox-title"><?= \Searcher\View::e($infobox->title) ?></h2>
                        <?php if ($infobox->hero !== ''): ?>
                            <p class="infobox-hero<?= preg_match('/^.{17}/us', $infobox->hero) === 1 ? ' is-long' : '' ?>"><?= \Searcher\View::e($infobox->hero) ?></p>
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
                        <?php if ($infobox->url !== ''): ?>
                            <a class="infobox-link" href="<?= \Searcher\View::url($infobox->url) ?>"<?= $linkAttrs ?>>Learn more <?= \Searcher\View::icon('external') ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>
        <?php endif; ?>
    </div>
</main>
