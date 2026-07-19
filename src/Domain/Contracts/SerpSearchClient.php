<?php

namespace PolzaAi\SerpResearch\Domain\Contracts;

use PolzaAi\SerpResearch\Domain\Enums\SearchEngine;
use PolzaAi\SerpResearch\Domain\SearchResultItem;

/**
 * Abstraction over a SERP search backend (e.g. SerpApi), independent of the
 * consuming application.
 */
interface SerpSearchClient
{
    /**
     * @return SearchResultItem[]
     */
    public function search(string $query, SearchEngine $engine, int $limit): array;
}
