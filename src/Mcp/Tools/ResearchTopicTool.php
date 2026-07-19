<?php

namespace PolzaAi\SerpResearch\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use PolzaAi\SerpResearch\Application\Commands\ResearchTopicCommand;
use PolzaAi\SerpResearch\Application\Handlers\ResearchTopicHandler;
use PolzaAi\SerpResearch\Domain\Enums\SearchEngine;
use Throwable;

/**
 * Тонкий транспортный адаптер (DDD/CQRS): разбирает вход, собирает доменную
 * команду ResearchTopicCommand и делегирует весь пайплайн ResearchTopicHandler,
 * не дублируя бизнес-логику пакета.
 */
#[Name('research-topic')]
#[Description('Исследует тему по промпту: разбивает его на семантические подзапросы, ищет источники в поисковой выдаче (Yandex/Google) и генерирует итоговую статью.')]
class ResearchTopicTool extends Tool
{
    public function __construct(private ResearchTopicHandler $handler) {}

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:2000'],
            'offer' => ['nullable', 'string', 'max:2000'],
            'engine' => ['nullable', 'string', 'in:yandex,google'],
            'sub_queries_count' => ['nullable', 'integer', 'min:1', 'max:10'],
            'results_per_sub_query' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        try {
            $result = $this->handler->handle(new ResearchTopicCommand(
                prompt: $validated['prompt'],
                offer: $validated['offer'] ?? null,
                engine: isset($validated['engine']) ? SearchEngine::from($validated['engine']) : null,
                subQueriesCount: $validated['sub_queries_count'] ?? null,
                resultsPerSubQuery: $validated['results_per_sub_query'] ?? null,
            ));
        } catch (Throwable $exception) {
            return Response::error('Не удалось выполнить исследование темы: '.$exception->getMessage());
        }

        return Response::json($result->toArray());
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'prompt' => $schema->string()
                ->description('Тема или промпт для исследования.')
                ->required(),
            'offer' => $schema->string()
                ->description('Опциональное предложение компании, органично вплетаемое в заключение статьи.')
                ->max(2000),
            'engine' => $schema->string()
                ->description('Поисковая система: yandex или google. По умолчанию берётся из конфигурации пакета.')
                ->enum(SearchEngine::class),
            'sub_queries_count' => $schema->integer()
                ->description('Количество семантических подзапросов, на которые разбивается промпт.'),
            'results_per_sub_query' => $schema->integer()
                ->description('Количество топ-результатов SERP, обрабатываемых на каждый подзапрос.'),
        ];
    }
}
