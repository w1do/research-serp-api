<?php

namespace PolzaAi\SerpResearch\Application\Handlers;

use Closure;
use PolzaAi\SerpResearch\Application\Actions\GenerateArticleAction;
use PolzaAi\SerpResearch\Application\Actions\SplitPromptIntoSubQueriesAction;
use PolzaAi\SerpResearch\Application\Commands\ResearchTopicCommand;
use PolzaAi\SerpResearch\Application\Queries\SearchSubQueryResultsQuery;
use PolzaAi\SerpResearch\Domain\Contracts\PageContentFetcher;
use PolzaAi\SerpResearch\Domain\Enums\ResearchProgressStage;
use PolzaAi\SerpResearch\Domain\Enums\SearchEngine;
use PolzaAi\SerpResearch\Domain\PageContent;
use PolzaAi\SerpResearch\Domain\ResearchResult;

/**
 * Orchestrates the full research pipeline:
 * prompt -> sub-queries -> SERP search -> page parsing -> article generation.
 */
class ResearchTopicHandler
{
    public function __construct(
        private SplitPromptIntoSubQueriesAction $splitPromptIntoSubQueriesAction,
        private SearchSubQueryResultsQuery $searchSubQueryResultsQuery,
        private PageContentFetcher $pageContentFetcher,
        private GenerateArticleAction $generateArticleAction,
    ) {}

    /**
     * @param  (Closure(ResearchProgressStage): void)|null  $onProgress
     */
    public function handle(ResearchTopicCommand $command, ?Closure $onProgress = null): ResearchResult
    {
        $engine = $command->engine ?? SearchEngine::from((string) config('polzaai-serp-research.default_engine', 'yandex'));
        $subQueriesCount = $command->subQueriesCount ?? (int) config('polzaai-serp-research.sub_queries_count', 4);
        $resultsPerSubQuery = $command->resultsPerSubQuery ?? (int) config('polzaai-serp-research.results_per_sub_query', 5);

        $subQueries = $this->splitPromptIntoSubQueriesAction->execute($command->prompt, $subQueriesCount);

        $onProgress?->__invoke(ResearchProgressStage::Searching);

        /** @var array<string, PageContent> $sources */
        $sources = [];

        foreach ($subQueries as $subQuery) {
            $results = $this->searchSubQueryResultsQuery->execute($subQuery, $engine, $resultsPerSubQuery);

            foreach ($results as $result) {
                if (isset($sources[$result->link])) {
                    continue;
                }

                $pageContent = $this->pageContentFetcher->fetch($result->link);

                if ($pageContent !== null) {
                    $sources[$result->link] = $pageContent;
                }
            }
        }

        $sourcesList = array_values($sources);

        $onProgress?->__invoke(ResearchProgressStage::Writing);

        $article = $this->generateArticleAction->execute($command->prompt, $sourcesList, $command->offer);

        return new ResearchResult($article, $subQueries, $sourcesList);
    }
}
