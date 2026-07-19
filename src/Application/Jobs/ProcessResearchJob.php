<?php

namespace PolzaAi\SerpResearch\Application\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use PolzaAi\SerpResearch\Application\Commands\ResearchTopicCommand;
use PolzaAi\SerpResearch\Application\Handlers\ResearchTopicHandler;
use PolzaAi\SerpResearch\Domain\Enums\ResearchStatus;
use PolzaAi\SerpResearch\Domain\Enums\SearchEngine;
use PolzaAi\SerpResearch\Domain\Models\Research;
use Throwable;

class ProcessResearchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var int[] */
    public array $backoff = [5, 15, 30];

    public int $timeout = 300;

    public function __construct(
        public Research $research,
    ) {}

    public function handle(ResearchTopicHandler $handler): void
    {
        $result = $handler->handle(new ResearchTopicCommand(
            prompt: $this->research->title,
            offer: $this->research->offer,
            engine: $this->research->engine ? SearchEngine::from($this->research->engine) : null,
            subQueriesCount: $this->research->sub_queries_count,
            resultsPerSubQuery: $this->research->results_per_sub_query,
        ));

        $this->research->result()->update([
            'status' => ResearchStatus::Done,
            'article' => $result->article,
            'sub_queries' => $result->subQueries,
            'sources' => array_map(fn ($s) => [
                'url' => $s->link,
                'title' => $s->title,
                'content' => $s->content,
            ], $result->sources),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->research->result()->update([
            'status' => ResearchStatus::Fail,
            'error_message' => $exception?->getMessage(),
        ]);
    }
}
