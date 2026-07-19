<?php

namespace PolzaAi\SerpResearch\Domain\Enums;

/**
 * SERP search engine supported by the SerpApi backend.
 */
enum SearchEngine: string
{
    case Yandex = 'yandex';
    case Google = 'google';

    /**
     * Name of the SerpApi query parameter carrying the search text: Yandex
     * expects `text`, while Google (and most other engines) expects `q`.
     */
    public function queryParam(): string
    {
        return match ($this) {
            self::Yandex => 'text',
            self::Google => 'q',
        };
    }
}
