<?php

namespace PolzaAi\SerpResearch\Domain;

use Spatie\LaravelData\Data;

/**
 * Final outcome of a research pipeline run: the generated article plus the
 * semantic sub-queries and source pages it was built from.
 */
final class ResearchResult extends Data
{
    /**
     * @param  string[]  $subQueries
     * @param  PageContent[]  $sources
     */
    public function __construct(
        public string $article,
        public array $subQueries = [],
        public array $sources = [],
    ) {}
}
