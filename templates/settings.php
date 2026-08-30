<?php
require __DIR__ . '/topbar.php';
$saved = !empty($saved);
$primary = $primary ?? \Searcher\Settings::defaultPrimary();
$fallbackEngine = $fallbackEngine ?? \Searcher\Settings::defaultFallback();
$showInfobox = $showInfobox ?? true;
$openInNewTab = $openInNewTab ?? false;
$showSnippets = $showSnippets ?? true;
$safesearch = $safesearch ?? \Searcher\Settings::SAFESEARCH_OFF;
$imageEngine = $imageEngine ?? \Searcher\Settings::defaultImageEngine();
$newsEngine = $newsEngine ?? \Searcher\Settings::defaultNewsEngine();
$forumEngines = $forumEngines ?? \Searcher\Settings::defaultForumEngines();
$engines = $engines ?? \Searcher\Engines::generalLabels();
$imageEngines = $imageEngines ?? \Searcher\Engines::imageLabels();
$newsEngines = $newsEngines ?? \Searcher\Engines::newsLabels();
$forumChoices = $forumChoices ?? \Searcher\Engines::forumLabels();
$theme = $theme ?? \Searcher\Settings::DEFAULT_THEME;
?>
<main id="content" class="settings">
    <header class="settings-intro">
        <h1><?= \Searcher\View::icon('settings') ?> Settings</h1>
        <p>Preferences stay in this browser and override the host defaults.</p>
    </header>

    <?php if ($saved): ?>
        <p class="banner" role="status">Settings saved.</p>
    <?php endif; ?>

    <form class="settings-form" action="/settings.php" method="post">
        <section class="settings-section">
            <h2>General</h2>
            <p class="section-help">This source is queried first for web results.</p>
            <div class="engine-grid">
                <?php foreach ($engines as $id => $label): ?>
                    <label class="engine-card">
                        <input type="radio" name="primary" value="<?= \Searcher\View::e($id) ?>"<?= $primary === $id ? ' checked' : '' ?>>
                        <span class="engine-card-body">
                            <span class="engine-name"><?= \Searcher\View::e($label) ?></span>
                            <span class="engine-desc"><?= \Searcher\View::e(\Searcher\Engines::DESCRIPTIONS[$id] ?? '') ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="settings-section">
            <h2>Images</h2>
            <p class="section-help">Used on the Images tab. Independent of the general engine.</p>
            <div class="engine-grid">
                <?php foreach ($imageEngines as $id => $label): ?>
                    <label class="engine-card">
                        <input type="radio" name="image_engine" value="<?= \Searcher\View::e($id) ?>"<?= $imageEngine === $id ? ' checked' : '' ?>>
                        <span class="engine-card-body">
                            <span class="engine-name"><?= \Searcher\View::e($label) ?></span>
                            <span class="engine-desc"><?= \Searcher\View::e(\Searcher\Engines::IMAGE_DESCRIPTIONS[$id] ?? '') ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="settings-section">
            <h2>News</h2>
            <p class="section-help">Used on the News tab.</p>
            <div class="engine-grid">
                <?php foreach ($newsEngines as $id => $label): ?>
                    <label class="engine-card">
                        <input type="radio" name="news_engine" value="<?= \Searcher\View::e($id) ?>"<?= $newsEngine === $id ? ' checked' : '' ?>>
                        <span class="engine-card-body">
                            <span class="engine-name"><?= \Searcher\View::e($label) ?></span>
                            <span class="engine-desc"><?= \Searcher\View::e(\Searcher\Engines::NEWS_DESCRIPTIONS[$id] ?? '') ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="settings-section">
            <h2>Forums</h2>
            <p class="section-help">Forum search combines every source you leave checked.</p>
            <div class="engine-grid">
                <?php foreach ($forumChoices as $id => $label): ?>
                    <label class="engine-card">
                        <input type="checkbox" name="forum_engines[]" value="<?= \Searcher\View::e($id) ?>"<?= in_array($id, $forumEngines, true) ? ' checked' : '' ?>>
                        <span class="engine-card-body">
                            <span class="engine-name"><?= \Searcher\View::e($label) ?></span>
                            <span class="engine-desc"><?= \Searcher\View::e(\Searcher\Engines::FORUM_DESCRIPTIONS[$id] ?? '') ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="settings-section settings-section-compact">
            <h2>Fallback</h2>
            <p class="section-help">Tried next if the general source fails. Default is DuckDuckGo.</p>
            <div class="choice-row">
                <?php foreach ($engines as $id => $label): ?>
                    <label class="choice">
                        <input type="radio" name="fallback_engine" value="<?= \Searcher\View::e($id) ?>"<?= $fallbackEngine === $id ? ' checked' : '' ?>>
                        <?= \Searcher\View::e($label) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="settings-section">
            <h2>Results</h2>
            <p class="section-help">These options change how general results are presented.</p>
            <label class="toggle">
                <input type="checkbox" name="infobox" value="1"<?= $showInfobox ? ' checked' : '' ?>>
                <span>
                    <strong>Infoboxes</strong>
                    <span class="toggle-help">Show extra cards for Wikipedia, weather, time, your IP, and calculations.</span>
                </span>
            </label>
            <label class="toggle">
                <input type="checkbox" name="snippets" value="1"<?= $showSnippets ? ' checked' : '' ?>>
                <span>
                    <strong>Show snippets</strong>
                    <span class="toggle-help">Include the short description under each web result.</span>
                </span>
            </label>
            <label class="toggle">
                <input type="checkbox" name="new_tab" value="1"<?= $openInNewTab ? ' checked' : '' ?>>
                <span>
                    <strong>Open links in a new tab</strong>
                    <span class="toggle-help">Result, image, and infobox links open separately so you can keep searching.</span>
                </span>
            </label>
        </section>

        <section class="settings-section">
            <h2>Theme</h2>
            <p class="section-help">All themes are dark. Only the accent and surface colors change.</p>
            <div class="choice-row">
                <?php foreach (\Searcher\Settings::THEME_LABELS as $id => $label): ?>
                    <label class="choice">
                        <input type="radio" name="theme" value="<?= \Searcher\View::e($id) ?>"<?= $theme === $id ? ' checked' : '' ?>>
                        <?= \Searcher\View::e($label) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="settings-section">
            <h2>Safe search</h2>
            <p class="section-help">Applied for Yahoo, Google CSE, DuckDuckGo, and Bing images or news. Other engines ignore this setting.</p>
            <div class="choice-row">
                <label class="choice">
                    <input type="radio" name="safesearch" value="off"<?= $safesearch === \Searcher\Settings::SAFESEARCH_OFF ? ' checked' : '' ?>>
                    Off
                </label>
                <label class="choice">
                    <input type="radio" name="safesearch" value="moderate"<?= $safesearch === \Searcher\Settings::SAFESEARCH_MODERATE ? ' checked' : '' ?>>
                    Moderate
                </label>
                <label class="choice">
                    <input type="radio" name="safesearch" value="strict"<?= $safesearch === \Searcher\Settings::SAFESEARCH_STRICT ? ' checked' : '' ?>>
                    Strict
                </label>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit">Save settings</button>
            <a class="back-link" href="/">Back to search</a>
        </div>
    </form>
</main>
