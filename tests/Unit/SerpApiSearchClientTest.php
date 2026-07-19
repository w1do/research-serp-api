<?php

use Illuminate\Support\Facades\Http;
use PolzaAi\SerpResearch\Domain\Enums\SearchEngine;
use PolzaAi\SerpResearch\Infrastructure\SerpApiSearchClient;

it('maps organic results to typed DTOs and limits the number of items', function () {
    config()->set('polzaai-serp-research.serpapi.api_key', 'test-key');
    config()->set('polzaai-serp-research.serpapi.base_url', 'https://serpapi.com');

    Http::fake([
        '*/search.json*' => Http::response([
            'organic_results' => [
                ['position' => 1, 'title' => 'Первая статья', 'link' => 'https://example.com/1', 'snippet' => 'Текст 1'],
                ['position' => 2, 'title' => 'Вторая статья', 'link' => 'https://example.com/2', 'snippet' => 'Текст 2'],
                ['position' => 3, 'title' => 'Третья статья', 'link' => 'https://example.com/3', 'snippet' => 'Текст 3'],
            ],
        ]),
    ]);

    $client = new SerpApiSearchClient;

    $results = $client->search('валдберис сгорело', SearchEngine::Yandex, 2);

    expect($results)->toHaveCount(2)
        ->and($results[0]->title)->toBe('Первая статья')
        ->and($results[0]->link)->toBe('https://example.com/1')
        ->and($results[1]->title)->toBe('Вторая статья');

    Http::assertSent(fn ($request): bool => $request['engine'] === 'yandex' && $request['text'] === 'валдберис сгорело');
});

it('uses the `q` query parameter for the Google engine', function () {
    config()->set('polzaai-serp-research.serpapi.api_key', 'test-key');

    Http::fake(['*/search.json*' => Http::response(['organic_results' => []])]);

    $client = new SerpApiSearchClient;

    $client->search('валдберис сгорело', SearchEngine::Google, 5);

    Http::assertSent(fn ($request): bool => $request['engine'] === 'google' && $request['q'] === 'валдберис сгорело');
});

it('skips malformed organic results missing a link or title', function () {
    config()->set('polzaai-serp-research.serpapi.api_key', 'test-key');

    Http::fake([
        '*/search.json*' => Http::response([
            'organic_results' => [
                ['position' => 1, 'title' => 'Без ссылки'],
                ['position' => 2, 'link' => 'https://example.com/2'],
                ['position' => 3, 'title' => 'Валидная запись', 'link' => 'https://example.com/3'],
            ],
        ]),
    ]);

    $client = new SerpApiSearchClient;

    $results = $client->search('запрос', SearchEngine::Google, 5);

    expect($results)->toHaveCount(1)
        ->and($results[0]->link)->toBe('https://example.com/3');
});

it('returns an empty array when the SerpApi request fails', function () {
    config()->set('polzaai-serp-research.serpapi.api_key', 'test-key');

    Http::fake(['*/search.json*' => Http::response(['error' => 'Invalid API key'], 401)]);

    $client = new SerpApiSearchClient;

    expect($client->search('запрос', SearchEngine::Yandex, 5))->toBe([]);
});
