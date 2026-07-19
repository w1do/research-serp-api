<?php

use Illuminate\Support\Facades\Http;
use PolzaAi\SerpResearch\Infrastructure\HttpPageContentFetcher;

it('parses the page title and strips tags/scripts down to plain-text content', function () {
    Http::fake([
        'https://example.com/article' => Http::response(
            '<html><head><title>Заголовок статьи</title><style>.a{color:red}</style></head>'
            .'<body><script>alert(1)</script><h1>Привет</h1><p>Текст   статьи.</p></body></html>'
        ),
    ]);

    $fetcher = new HttpPageContentFetcher;

    $pageContent = $fetcher->fetch('https://example.com/article');

    expect($pageContent)->not->toBeNull()
        ->and($pageContent->title)->toBe('Заголовок статьи')
        ->and($pageContent->content)->toContain('Привет')
        ->and($pageContent->content)->toContain('Текст статьи.')
        ->and($pageContent->content)->not->toContain('alert(1)')
        ->and($pageContent->link)->toBe('https://example.com/article');
});

it('truncates the parsed content to the configured max length', function () {
    config()->set('polzaai-serp-research.max_content_length', 10);

    Http::fake(['https://example.com/long' => Http::response('<p>'.str_repeat('a', 100).'</p>')]);

    $fetcher = new HttpPageContentFetcher;

    $pageContent = $fetcher->fetch('https://example.com/long');

    expect(mb_strlen($pageContent->content))->toBe(10);
});

it('returns null when the page request fails', function () {
    Http::fake(['https://example.com/missing' => Http::response('Not Found', 404)]);

    $fetcher = new HttpPageContentFetcher;

    expect($fetcher->fetch('https://example.com/missing'))->toBeNull();
});

it('returns null when the response body is empty', function () {
    Http::fake(['https://example.com/empty' => Http::response('')]);

    $fetcher = new HttpPageContentFetcher;

    expect($fetcher->fetch('https://example.com/empty'))->toBeNull();
});
