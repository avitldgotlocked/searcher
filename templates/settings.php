<?php
require __DIR__ . '/topbar.php';
$saved = !empty($saved);
$primary = $primary ?? \Searcher\Settings::defaultPrimary();
$fallbackEngine = $fallbackEngine ?? \Searcher\Settings::defaultFallback();
$showInfobox = $showInfobox ?? true;
$openInNewTab = $openInNewTab ?? false;
$showSnippets = $showSnippets ?? true;
$safesearch = $safesearch ?? \Searcher\Settings::SAFESEARCH_OFF;
$imageChoice = $imageChoice ?? \Searcher\Settings::IMAGE_AUTO;
$combine = $combine ?? false;
$combineEngines = $combineEngines ?? [];
$region = $region ?? \Searcher\Region::DEFAULT;
$regions = $regions ?? \Searcher\Region::labels();
$restored = !empty($restored);
$restoreInvalid = !empty($restoreInvalid);
$shareUrl = \Searcher\View::origin() . '/settings.php?restore=' . rawurlencode((string) ($shareToken ?? ''));
$newsEngine = $newsEngine ?? \Searcher\Settings::defaultNewsEngine();
$forumEngines = $forumEngines ?? \Searcher\Settings::defaultForumEngines();
$engines = $engines ?? \Searcher\Engines::generalLabels();
$imageEngines = $imageEngines ?? \Searcher\Engines::imageLabels();
$newsEngines = $newsEngines ?? \Searcher\Engines::newsLabels();
$forumChoices = $forumChoices ?? \Searcher\Engines::forumLabels();
$themeChoice = $themeChoice ?? \Searcher\Settings::DEFAULT_THEME;
$modeChoice = $modeChoice ?? \Searcher\Settings::DEFAULT_MODE;

$modeIcons = [
    \Searcher\Settings::MODE_DARK => 'moon',
    \Searcher\Settings::MODE_LIGHT => 'sun',
    \Searcher\Settings::MODE_SYSTEM => 'monitor',
];
$safesearchLabels = [
    \Searcher\Settings::SAFESEARCH_OFF => 'Off',
    \Searcher\Settings::SAFESEARCH_MODERATE => 'Moderate',
    \Searcher\Settings::SAFESEARCH_STRICT => 'Strict',
];
$sections = [
    'appearance' => 'Appearance',
    'general' => 'Web',
    'region' => 'Region',
    'images' => 'Images',
    'news' => 'News',
    'forums' => 'Forums',
    'fallback' => 'Fallback',
    'results' => 'Results',
    'safesearch' => 'Safe search',
    'share' => 'Share',
];

$engineCards = static function (string $name, string $type, array $labels, array $descriptions, callable $isChecked): void {
    foreach ($labels as $id => $label): ?>
        <label class="engine-card">
            <input class="sr-input" type="<?= $type ?>" name="<?= \Searcher\View::e($name) ?>" value="<?= \Searcher\View::e($id) ?>"<?= $isChecked($id) ? ' checked' : '' ?>>
            <span class="engine-check"><?= \Searcher\View::icon('check') ?></span>
            <span class="engine-card-body">
                <span class="engine-name"><?= \Searcher\View::e($label) ?></span>
                <span class="engine-desc"><?= \Searcher\View::e($descriptions[$id] ?? '') ?></span>
            </span>
        </label>
    <?php endforeach;
};
?>
<main id="content" class="settings">
    <?php if ($saved): ?>
        <p class="toast" role="status"><?= \Searcher\View::icon('check') ?> Settings saved</p>
    <?php endif; ?>
    <?php if ($restored): ?>
        <p class="notice settings-notice" role="status"><?= \Searcher\View::icon('alert') ?><span>Settings loaded from a link. Review them below and press <strong>Save settings</strong> to keep them in this browser.</span></p>
    <?php elseif ($restoreInvalid): ?>
        <p class="notice settings-notice" role="status"><?= \Searcher\View::icon('alert') ?><span>That settings link is invalid, so your current settings are shown.</span></p>
    <?php endif; ?>

    <div class="settings-shell">
        <nav class="settings-nav" aria-label="Settings sections">
            <p class="settings-nav-title">Settings</p>
            <?php foreach ($sections as $anchor => $label): ?>
                <a href="#<?= \Searcher\View::e($anchor) ?>"><?= \Searcher\View::e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="settings-main">
            <header class="settings-header">
                <h1>Settings</h1>
                <p>Preferences are stored in this browser only and override the host defaults.</p>
            </header>

            <form class="settings-form" action="/settings.php" method="post">
                <input type="hidden" name="csrf" value="<?= \Searcher\View::e((string) ($csrf ?? '')) ?>">
                <section class="settings-section" id="appearance">
                    <div class="section-head">
                        <h2>Appearance</h2>
                        <p class="section-help">Choose a color mode and an accent color.</p>
                    </div>
                    <div class="field">
                        <span class="field-label" id="mode-label">Mode</span>
                        <div class="segmented" role="radiogroup" aria-labelledby="mode-label">
                            <?php foreach (\Searcher\Settings::MODE_LABELS as $id => $label): ?>
                                <label class="segment">
                                    <input class="sr-input" type="radio" name="mode" value="<?= \Searcher\View::e($id) ?>"<?= $modeChoice === $id ? ' checked' : '' ?>>
                                    <span><?= \Searcher\View::icon($modeIcons[$id] ?? 'monitor') ?><?= \Searcher\View::e($label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="field">
                        <span class="field-label" id="accent-label">Accent</span>
                        <div class="swatch-row" role="radiogroup" aria-labelledby="accent-label">
                            <?php foreach (\Searcher\Settings::THEME_LABELS as $id => $label): ?>
                                <label class="swatch">
                                    <input class="sr-input" type="radio" name="theme" value="<?= \Searcher\View::e($id) ?>"<?= $themeChoice === $id ? ' checked' : '' ?>>
                                    <span><span class="swatch-dot swatch-<?= \Searcher\View::e($id) ?>"><?= \Searcher\View::icon('check') ?></span><?= \Searcher\View::e($label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <section class="settings-section" id="general">
                    <div class="section-head">
                        <h2>Web search</h2>
                        <p class="section-help">This source is queried first for web results.</p>
                    </div>
                    <div class="engine-grid">
                        <?php $engineCards('primary', 'radio', $engines, \Searcher\Engines::DESCRIPTIONS, static fn ($id) => $primary === $id); ?>
                    </div>
                    <div class="combine">
                        <label class="toggle">
                            <input class="sr-input" type="checkbox" name="combine" value="1"<?= $combine ? ' checked' : '' ?>>
                            <span class="toggle-text">
                                <strong>Combine several engines</strong>
                                <span class="toggle-help">Search the engines you pick at the same time, instead of the single one above. Pages that more of them agree on rank higher.</span>
                            </span>
                            <span class="switch" aria-hidden="true"></span>
                        </label>
                        <fieldset class="combine-engines">
                            <legend class="field-label">Engines to combine</legend>
                            <div class="pill-row">
                                <?php foreach ($engines as $id => $label): ?>
                                    <label class="pill">
                                        <input class="sr-input" type="checkbox" name="combine_engines[]" value="<?= \Searcher\View::e($id) ?>"<?= in_array($id, $combineEngines, true) ? ' checked' : '' ?>>
                                        <span><?= \Searcher\View::e($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    </div>
                </section>

                <section class="settings-section" id="region">
                    <div class="section-head">
                        <h2>Region and language</h2>
                        <p class="section-help">Sent to DuckDuckGo, Bing, Google CSE, Google News, Yahoo and Wikipedia. Other engines ignore it.</p>
                    </div>
                    <label class="field-label" for="region-select">Region</label>
                    <select class="select" id="region-select" name="region">
                        <?php foreach ($regions as $id => $label): ?>
                            <option value="<?= \Searcher\View::e($id) ?>"<?= $region === $id ? ' selected' : '' ?>><?= \Searcher\View::e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </section>

                <section class="settings-section" id="images">
                    <div class="section-head">
                        <h2>Images</h2>
                        <p class="section-help">Used on the Images tab.</p>
                    </div>
                    <div class="engine-grid">
                        <?php $engineCards(
                            'image_engine',
                            'radio',
                            [\Searcher\Settings::IMAGE_AUTO => 'Automatic'] + $imageEngines,
                            [\Searcher\Settings::IMAGE_AUTO => 'Same as the web engine when it has images, otherwise Bing.'] + \Searcher\Engines::IMAGE_DESCRIPTIONS,
                            static fn ($id) => $imageChoice === $id,
                        ); ?>
                    </div>
                </section>

                <section class="settings-section" id="news">
                    <div class="section-head">
                        <h2>News</h2>
                        <p class="section-help">Used on the News tab.</p>
                    </div>
                    <div class="engine-grid">
                        <?php $engineCards('news_engine', 'radio', $newsEngines, \Searcher\Engines::NEWS_DESCRIPTIONS, static fn ($id) => $newsEngine === $id); ?>
                    </div>
                </section>

                <section class="settings-section" id="forums">
                    <div class="section-head">
                        <h2>Forums</h2>
                        <p class="section-help">Forum search combines every source you leave checked.</p>
                    </div>
                    <div class="engine-grid">
                        <?php $engineCards('forum_engines[]', 'checkbox', $forumChoices, \Searcher\Engines::FORUM_DESCRIPTIONS, static fn ($id) => in_array($id, $forumEngines, true)); ?>
                    </div>
                </section>

                <section class="settings-section" id="fallback">
                    <div class="section-head">
                        <h2>Fallback</h2>
                        <p class="section-help">Tried next if the web source fails or returns nothing. Default is DuckDuckGo.</p>
                    </div>
                    <div class="pill-row" role="radiogroup" aria-label="Fallback engine">
                        <?php foreach ($engines as $id => $label): ?>
                            <label class="pill">
                                <input class="sr-input" type="radio" name="fallback_engine" value="<?= \Searcher\View::e($id) ?>"<?= $fallbackEngine === $id ? ' checked' : '' ?>>
                                <span><?= \Searcher\View::e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="settings-section" id="results">
                    <div class="section-head">
                        <h2>Results</h2>
                        <p class="section-help">How web results are presented.</p>
                    </div>
                    <div class="toggle-list">
                        <label class="toggle">
                            <input class="sr-input" type="checkbox" name="infobox" value="1"<?= $showInfobox ? ' checked' : '' ?>>
                            <span class="toggle-text">
                                <strong>Infoboxes</strong>
                                <span class="toggle-help">Quick answers such as Wikipedia, weather, translations, definitions, conversions, and calculations.</span>
                            </span>
                            <span class="switch" aria-hidden="true"></span>
                        </label>
                        <label class="toggle">
                            <input class="sr-input" type="checkbox" name="snippets" value="1"<?= $showSnippets ? ' checked' : '' ?>>
                            <span class="toggle-text">
                                <strong>Show snippets</strong>
                                <span class="toggle-help">Include the short description under each web result.</span>
                            </span>
                            <span class="switch" aria-hidden="true"></span>
                        </label>
                        <label class="toggle">
                            <input class="sr-input" type="checkbox" name="new_tab" value="1"<?= $openInNewTab ? ' checked' : '' ?>>
                            <span class="toggle-text">
                                <strong>Open links in a new tab</strong>
                                <span class="toggle-help">Result, image, and infobox links open separately so you can keep searching.</span>
                            </span>
                            <span class="switch" aria-hidden="true"></span>
                        </label>
                    </div>
                </section>

                <section class="settings-section" id="safesearch">
                    <div class="section-head">
                        <h2>Safe search</h2>
                        <p class="section-help">Applied for Yahoo, Google CSE, DuckDuckGo, and Bing images or news. Other engines ignore it.</p>
                    </div>
                    <div class="segmented" role="radiogroup" aria-label="Safe search">
                        <?php foreach ($safesearchLabels as $id => $label): ?>
                            <label class="segment">
                                <input class="sr-input" type="radio" name="safesearch" value="<?= \Searcher\View::e($id) ?>"<?= $safesearch === $id ? ' checked' : '' ?>>
                                <span><?= \Searcher\View::e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="settings-section" id="share">
                    <div class="section-head">
                        <h2>Share or move settings</h2>
                        <p class="section-help">Open this link in another browser to load your saved settings there. It holds only the preferences on this page.</p>
                    </div>
                    <label class="visually-hidden" for="share-link">Settings link</label>
                    <input class="share-link" id="share-link" type="text" readonly value="<?= \Searcher\View::e($shareUrl) ?>">
                </section>

                <div class="save-bar">
                    <span class="save-bar-note">Saved as a cookie in this browser.</span>
                    <a class="btn btn-ghost" href="/">Cancel</a>
                    <button type="submit" class="btn btn-primary"><?= \Searcher\View::icon('check') ?> Save settings</button>
                </div>
            </form>
        </div>
    </div>
</main>
