<?php

namespace PolzaAi\SerpResearch\Domain;

use Spatie\LaravelData\Data;

/**
 * A single organic SERP result returned for one sub-query.
 */
final class SearchResultItem extends Data
{
    public function __construct(
        public int $position,
        public string $title,
        public string $link,
        public ?string $snippet = null,
        public ?string $displayedLink = null,
        public ?string $date = null,
    ) {}
}
