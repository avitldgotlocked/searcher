<?php

declare(strict_types=1);

namespace Searcher;

final class ResultMerger
{
    public const RRF_K = 60;

    public function merge(array $byEngine, string $primary, array $engineOrder): array
    {
        $sequence = array_key_exists($primary, $byEngine) ? [$primary] : [];
        foreach ($engineOrder as $engineId) {
            if ($engineId !== $primary && array_key_exists($engineId, $byEngine)) {
                $sequence[] = $engineId;
            }
        }
        foreach (array_keys($byEngine) as $engineId) {
            if (!in_array($engineId, $sequence, true)) {
                $sequence[] = $engineId;
            }
        }

        $merged = [];
        $scores = [];
        $firstSeen = [];

        foreach ($sequence as $engineIndex => $engineId) {
            $rank = 0;
            $seen = [];
            foreach ($byEngine[$engineId] ?? [] as $result) {
                if (!$result instanceof SearchResult || $result->url === '') {
                    continue;
                }
                $key = Url::normalize($result->url);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $rank++;
                if (isset($merged[$key])) {
                    $merged[$key] = $merged[$key]->withFallbackSnippet($result->snippet)->withAddedSource((string) $engineId);
                } else {
                    $merged[$key] = $result->withAddedSource((string) $engineId);
                    $scores[$key] = 0.0;
                    $firstSeen[$key] = [$rank, $engineIndex];
                }
                $scores[$key] += 1.0 / (self::RRF_K + $rank);
            }
        }

        $keys = array_keys($merged);
        usort($keys, static function (string $a, string $b) use ($scores, $firstSeen): int {
            $byScore = $scores[$b] <=> $scores[$a];
            if ($byScore !== 0 && abs($scores[$b] - $scores[$a]) > 1e-12) {
                return $byScore;
            }

            return $firstSeen[$a] <=> $firstSeen[$b];
        });

        $results = [];
        foreach ($keys as $key) {
            $results[] = $merged[$key];
        }

        return $results;
    }
}
