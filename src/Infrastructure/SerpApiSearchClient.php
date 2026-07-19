<?php

namespace PolzaAi\SerpResearch\Infrastructure;

use Illuminate\Support\Facades\Http;
use PolzaAi\SerpResearch\Domain\Contracts\SerpSearchClient;
use PolzaAi\SerpResearch\Domain\Enums\SearchEngine;
use PolzaAi\SerpResearch\Domain\SearchResultItem;

/**
 * SerpApi (https://serpapi.com) implementation of the SERP search backend,
 * supporting the Yandex and Google engines.
 */
class SerpApiSearchClient implements SerpSearchClient
{
    /**
     * @return SearchResultItem[]
     */
    public function search(string $query, SearchEngine $engine, int $limit): array
    {
        $response = Http::baseUrl((string) config('polzaai-serp-research.serpapi.base_url', 'https://serpapi.com'))
            ->timeout((int) config('polzaai-serp-research.serpapi.timeout', 30))
            ->get('/search.json', [
                'engine' => $engine->value,
                $engine->queryParam() => $query,
                'api_key' => (string) config('polzaai-serp-research.serpapi.api_key'),
            ]);

        if ($response->failed()) {
            return [];
        }

        $results = (array) $response->json('organic_results', []);

        $items = [];
        foreach (array_slice($results, 0, $limit) as $result) {
            if (! is_array($result) || ! isset($result['link'], $result['title'])) {
                continue;
            }

            $items[] = new SearchResultItem(
                position: (int) ($result['position'] ?? count($items) + 1),
                title: (string) $result['title'],
                link: (string) $result['link'],
                snippet: isset($result['snippet']) ? (string) $result['snippet'] : null,
                displayedLink: isset($result['displayed_link']) ? (string) $result['displayed_link'] : null,
                date: isset($result['date']) ? (string) $result['date'] : null,
            );
        }

        return $items;
    }
}
