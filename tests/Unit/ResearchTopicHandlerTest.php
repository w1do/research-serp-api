<?php

use PolzaAi\SerpResearch\Application\Actions\GenerateArticleAction;
use PolzaAi\SerpResearch\Application\Actions\SplitPromptIntoSubQueriesAction;
use PolzaAi\SerpResearch\Application\Commands\ResearchTopicCommand;
use PolzaAi\SerpResearch\Application\Handlers\ResearchTopicHandler;
use PolzaAi\SerpResearch\Application\Queries\SearchSubQueryResultsQuery;
use PolzaAi\SerpResearch\Domain\Contracts\PageContentFetcher;
use PolzaAi\SerpResearch\Domain\Enums\ResearchProgressStage;
use PolzaAi\SerpResearch\Domain\Enums\SearchEngine;
use PolzaAi\SerpResearch\Domain\PageContent;
use PolzaAi\SerpResearch\Domain\SearchResultItem;

it('orchestrates the full pipeline and deduplicates sources found by multiple sub-queries', function () {
    $splitAction = Mockery::mock(SplitPromptIntoSubQueriesAction::class);
    $splitAction->shouldReceive('execute')
        ->once()
        ->with('сколько стоит создать сайт', 2)
        ->andReturn(['из чего складывается цена сайта', 'цена разработки']);

    $searchQuery = Mockery::mock(SearchSubQueryResultsQuery::class);
    $searchQuery->shouldReceive('execute')
        ->once()
        ->with('из чего складывается цена сайта', SearchEngine::Yandex, 5)
        ->andReturn([
            new SearchResultItem(1, 'Статья 1', 'https://example.com/1'),
            new SearchResultItem(2, 'Статья 2', 'https://example.com/2'),
        ]);
    $searchQuery->shouldReceive('execute')
        ->once()
        ->with('цена разработки', SearchEngine::Yandex, 5)
        ->andReturn([
            new SearchResultItem(1, 'Статья 2 (дубликат)', 'https://example.com/2'),
            new SearchResultItem(2, 'Статья 3', 'https://example.com/3'),
        ]);

    $pageContentFetcher = Mockery::mock(PageContentFetcher::class);
    $pageContentFetcher->shouldReceive('fetch')->once()->with('https://example.com/1')
        ->andReturn(new PageContent('https://example.com/1', 'Контент 1'));
    $pageContentFetcher->shouldReceive('fetch')->once()->with('https://example.com/2')
        ->andReturn(new PageContent('https://example.com/2', 'Контент 2'));
    $pageContentFetcher->shouldReceive('fetch')->once()->with('https://example.com/3')
        ->andReturn(null);

    $generateArticleAction = Mockery::mock(GenerateArticleAction::class);
    $generateArticleAction->shouldReceive('execute')
        ->once()
        ->withArgs(fn (string $prompt, array $sources, ?string $offer = null): bool => $prompt === 'сколько стоит создать сайт' && count($sources) === 2 && $offer === null)
        ->andReturn('Готовая статья.');

    $handler = new ResearchTopicHandler($splitAction, $searchQuery, $pageContentFetcher, $generateArticleAction);

    $reportedStages = [];

    $result = $handler->handle(new ResearchTopicCommand(
        prompt: 'сколько стоит создать сайт',
        engine: SearchEngine::Yandex,
        subQueriesCount: 2,
        resultsPerSubQuery: 5,
    ), function (ResearchProgressStage $stage) use (&$reportedStages): void {
        $reportedStages[] = $stage;
    });

    expect($result->article)->toBe('Готовая статья.')
        ->and($result->subQueries)->toBe(['из чего складывается цена сайта', 'цена разработки'])
        ->and($result->sources)->toHaveCount(2)
        ->and(array_column($result->sources, 'link'))->toBe(['https://example.com/1', 'https://example.com/2'])
        ->and($reportedStages)->toBe([
            ResearchProgressStage::Searching,
            ResearchProgressStage::Writing,
        ]);
});

it('falls back to the configured defaults when the command omits engine/count overrides', function () {
    config()->set('polzaai-serp-research.default_engine', 'google');
    config()->set('polzaai-serp-research.sub_queries_count', 1);
    config()->set('polzaai-serp-research.results_per_sub_query', 1);

    $splitAction = Mockery::mock(SplitPromptIntoSubQueriesAction::class);
    $splitAction->shouldReceive('execute')->once()->with('промпт', 1)->andReturn(['промпт']);

    $searchQuery = Mockery::mock(SearchSubQueryResultsQuery::class);
    $searchQuery->shouldReceive('execute')->once()->with('промпт', SearchEngine::Google, 1)->andReturn([]);

    $pageContentFetcher = Mockery::mock(PageContentFetcher::class);

    $generateArticleAction = Mockery::mock(GenerateArticleAction::class);
    $generateArticleAction->shouldReceive('execute')->once()->with('промпт', [], null)->andReturn('Статья.');

    $handler = new ResearchTopicHandler($splitAction, $searchQuery, $pageContentFetcher, $generateArticleAction);

    $result = $handler->handle(new ResearchTopicCommand(prompt: 'промпт'));

    expect($result->article)->toBe('Статья.')
        ->and($result->sources)->toBe([]);
});
