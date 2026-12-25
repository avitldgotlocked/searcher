<?php

declare(strict_types=1);

namespace Searcher;

final class SearchResult
{
    public readonly string $title;
    public readonly string $url;
    public readonly string $displayUrl;
    public readonly string $snippet;
    public readonly array $sources;
    public readonly ?string $imageUrl;
    public readonly ?string $thumbnailUrl;

    public function __construct(
        string $title,
        string $url,
        string $displayUrl,
        string $snippet,
        array $sources = [],
        ?string $imageUrl = null,
        ?string $thumbnailUrl = null,
    ) {
        $safeSources = [];
        foreach ($sources as $source) {
            if (is_string($source) && $source !== '') {
                $safeSources[] = $source;
            }
        }

        $this->title = HtmlDocument::plain($title);
        $this->url = Url::safeHttp($url) ?? '';
        $this->displayUrl = HtmlDocument::plain($displayUrl);
        $this->snippet = HtmlDocument::plain($snippet);
        $this->sources = $safeSources;
        $this->imageUrl = Url::safeHttp($imageUrl);
        $this->thumbnailUrl = Url::safeHttp($thumbnailUrl);
    }

    public function withAddedSource(string $source): self
    {
        if (in_array($source, $this->sources, true)) {
            return $this;
        }

        return new self(
            $this->title,
            $this->url,
            $this->displayUrl,
            $this->snippet,
            [...$this->sources, $source],
            $this->imageUrl,
            $this->thumbnailUrl,
        );
    }

    public function withFallbackSnippet(string $snippet): self
    {
        if ($this->snippet !== '' || $snippet === '') {
            return $this;
        }

        return new self(
            $this->title,
            $this->url,
            $this->displayUrl,
            $snippet,
            $this->sources,
            $this->imageUrl,
            $this->thumbnailUrl,
        );
    }

    public function isImage(): bool
    {
        return $this->thumbnailUrl !== null || $this->imageUrl !== null;
    }
}
