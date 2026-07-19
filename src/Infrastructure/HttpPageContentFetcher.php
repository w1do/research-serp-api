<?php

namespace PolzaAi\SerpResearch\Infrastructure;

use Illuminate\Support\Facades\Http;
use PolzaAi\SerpResearch\Domain\Contracts\PageContentFetcher;
use PolzaAi\SerpResearch\Domain\PageContent;

/**
 * Fetches a source page over HTTP and strips it down to plain-text content
 * (removing scripts/styles/tags), truncated to the configured max length.
 */
class HttpPageContentFetcher implements PageContentFetcher
{
    public function fetch(string $url): ?PageContent
    {
        try {
            $response = Http::timeout((int) config('polzaai-serp-research.page_fetch_timeout', 10))->get($url);
        } catch (\Throwable) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $html = $response->body();

        if (trim($html) === '') {
            return null;
        }

        $title = null;
        if (preg_match('/<title[^>]*>(.*?)<\/title>/si', $html, $matches) === 1) {
            $title = trim(html_entity_decode(strip_tags($matches[1])));
        }

        $body = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/si', ' ', $html) ?? $html;
        $text = trim(html_entity_decode(strip_tags($body)));
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);

        if ($text === '') {
            return null;
        }

        $maxLength = (int) config('polzaai-serp-research.max_content_length', 5000);
        $text = mb_substr($text, 0, $maxLength);

        return new PageContent($url, $text, $title !== '' ? $title : null);
    }
}
