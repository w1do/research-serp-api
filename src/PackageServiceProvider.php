<?php

namespace PolzaAi\SerpResearch;

use PolzaAi\SerpResearch\Application\Actions\GenerateArticleAction;
use PolzaAi\SerpResearch\Application\Actions\SplitPromptIntoSubQueriesAction;
use PolzaAi\SerpResearch\Application\Handlers\ResearchTopicHandler;
use PolzaAi\SerpResearch\Application\Queries\SearchSubQueryResultsQuery;
use PolzaAi\SerpResearch\Commands\InstallCommand;
use PolzaAi\SerpResearch\Domain\Contracts\PageContentFetcher;
use PolzaAi\SerpResearch\Domain\Contracts\SerpSearchClient;
use PolzaAi\SerpResearch\Infrastructure\HttpPageContentFetcher;
use PolzaAi\SerpResearch\Infrastructure\SerpApiSearchClient;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider as SpatiePackageServiceProvider;

final class PackageServiceProvider extends SpatiePackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('polzaai-serp-research')
            ->hasConfigFile()
            ->hasRoute('api')
            ->discoversMigrations()
            ->runsMigrations()
            ->hasCommand(InstallCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->bind(SerpSearchClient::class, SerpApiSearchClient::class);
        $this->app->bind(PageContentFetcher::class, HttpPageContentFetcher::class);

        $this->app->singleton(SplitPromptIntoSubQueriesAction::class);
        $this->app->singleton(GenerateArticleAction::class);
        $this->app->singleton(SearchSubQueryResultsQuery::class);
        $this->app->singleton(ResearchTopicHandler::class);
    }
}
