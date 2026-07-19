<?php

namespace PolzaAi\SerpResearch\Application\Commands;

use PolzaAi\SerpResearch\Domain\Enums\SearchEngine;
use Spatie\LaravelData\Data;

/**
 * Intent to research a topic: split the prompt into semantic sub-queries,
 * search each of them and generate a final article from the collected sources.
 */
final class ResearchTopicCommand extends Data
{
    public function __construct(
        public string $prompt,
        public ?string $offer = null,
        public ?SearchEngine $engine = null,
        public ?int $subQueriesCount = null,
        public ?int $resultsPerSubQuery = null,
    ) {}
}
