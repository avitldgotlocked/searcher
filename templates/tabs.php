<?php
$tabQuery = (string) ($query ?? '');
$tabCategory = $category ?? \Searcher\SearchService::CATEGORY_GENERAL;
$tabTime = (string) ($timeRange ?? '');
$tabHref = static function (string $cat) use ($tabQuery, $tabTime): string {
    return '/search.php?' . http_build_query(
        array_filter([
            'q' => $tabQuery !== '' ? $tabQuery : null,
            'cat' => $cat === \Searcher\SearchService::CATEGORY_GENERAL ? null : $cat,
            't' => $tabTime !== '' ? $tabTime : null,
        ]),
        '',
        '&',
        PHP_QUERY_RFC3986
    );
};
$tabs = [
    \Searcher\SearchService::CATEGORY_GENERAL => ['label' => 'All', 'icon' => 'general'],
    \Searcher\SearchService::CATEGORY_IMAGES => ['label' => 'Images', 'icon' => 'image'],
    \Searcher\SearchService::CATEGORY_NEWS => ['label' => 'News', 'icon' => 'news'],
    \Searcher\SearchService::CATEGORY_FORUMS => ['label' => 'Forums', 'icon' => 'forums'],
];
?>
<nav class="category-tabs" aria-label="Search type">
    <?php foreach ($tabs as $cat => $tab): ?>
        <?php if ($tabCategory === $cat): ?>
            <span class="tab current" aria-current="page"><?= \Searcher\View::icon($tab['icon']) ?><?= \Searcher\View::e($tab['label']) ?></span>
        <?php else: ?>
            <a class="tab" href="<?= \Searcher\View::e($tabHref($cat)) ?>"><?= \Searcher\View::icon($tab['icon']) ?><?= \Searcher\View::e($tab['label']) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
