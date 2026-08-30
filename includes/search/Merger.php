<?php

declare(strict_types=1);

namespace Searcher;

final class ResultMerger
{

    public function merge(array $byEngine, string $primary, array $engineOrder): array
    {
        $primary = array_key_exists($primary, $byEngine) ? $primary : Settings::normalize($primary);
        $order = [];
        $merged = [];

        $sequence = [$primary];
        foreach ($engineOrder as $engineId) {
            if ($engineId !== $primary) {
                $sequence[] = $engineId;
            }
        }

        foreach ($sequence as $engineId) {
            foreach ($byEngine[$engineId] ?? [] as $result) {
                if ($result->url === '') {
                    continue;
                }
                $key = Url::normalize($result->url);
                if (isset($merged[$key])) {
                    $merged[$key] = $merged[$key]->withAddedSource($engineId);
                    continue;
                }

                $merged[$key] = $result->withAddedSource($engineId);
                $order[] = $key;
            }
        }

        $results = [];
        foreach ($order as $key) {
            $results[] = $merged[$key];
        }

        return $results;
    }
}
