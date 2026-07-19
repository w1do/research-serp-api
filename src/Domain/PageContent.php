<?php

namespace PolzaAi\SerpResearch\Domain;

use Spatie\LaravelData\Data;

/**
 * Plain-text content parsed from a single source page, keyed by its `link`
 * when aggregated across sub-queries.
 */
final class PageContent extends Data
{
    public function __construct(
        public string $link,
        public string $content,
        public ?string $title = null,
    ) {}
}
