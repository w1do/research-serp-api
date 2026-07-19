<?php

namespace PolzaAi\SerpResearch\Application\Queries;

use PolzaAi\SerpResearch\Domain\Contracts\SerpSearchClient;
use PolzaAi\SerpResearch\Domain\Enums\SearchEngine;
use PolzaAi\SerpResearch\Domain\SearchResultItem;

/**
 * Runs a single sub-query against the configured SERP search backend.
 */
class SearchSubQueryResultsQuery
{
    public function __construct(
        private SerpSearchClient $serpSearchClient,
    ) {}

    /**
     * @return SearchResultItem[]
     */
    public function execute(string $subQuery, SearchEngine $engine, int $limit): array
    {
        return $this->serpSearchClient->search($subQuery, $engine, $limit);
    }
}
