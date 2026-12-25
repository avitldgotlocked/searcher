<?php

declare(strict_types=1);

namespace Searcher;

final class Infobox
{
    public readonly string $title;
    public readonly string $extract;
    public readonly string $url;
    public readonly ?string $imageUrl;
    public readonly string $source;
    public readonly array $facts;
    public readonly string $hero;
    public readonly string $swatch;
    public readonly bool $private;

    public function __construct(
        string $title,
        string $extract,
        string $url,
        ?string $imageUrl = null,
        string $source = 'Wikipedia',
        array $facts = [],
        string $hero = '',
        string $swatch = '',
        bool $private = false,
    ) {
        $this->title = HtmlDocument::plain($title);
        $this->extract = HtmlDocument::plain($extract);
        $this->url = Url::safeHttp($url) ?? '';
        $this->imageUrl = Url::safeHttp($imageUrl);
        $source = HtmlDocument::plain($source);
        $this->source = $source !== '' ? $source : 'Wikipedia';
        $this->facts = self::plainFacts($facts);
        $this->hero = HtmlDocument::plain($hero);
        $this->swatch = preg_match('/^#[0-9a-f]{6}$/D', $swatch) === 1 ? $swatch : '';
        $this->private = $private;
    }

    private static function plainFacts(array $facts): array
    {
        $clean = [];
        foreach ($facts as $fact) {
            if (!is_array($fact)) {
                continue;
            }
            $label = HtmlDocument::plain((string) ($fact['label'] ?? ''));
            $value = HtmlDocument::plain((string) ($fact['value'] ?? ''));
            if ($label === '' || $value === '') {
                continue;
            }
            $clean[] = ['label' => $label, 'value' => $value];
        }

        return $clean;
    }
}
