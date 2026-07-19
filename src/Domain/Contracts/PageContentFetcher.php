<?php

namespace PolzaAi\SerpResearch\Domain\Contracts;

use PolzaAi\SerpResearch\Domain\PageContent;

/**
 * Fetches and parses a single source page into plain-text content.
 */
interface PageContentFetcher
{
    /**
     * Returns null when the page could not be fetched or parsed.
     */
    public function fetch(string $url): ?PageContent;
}
