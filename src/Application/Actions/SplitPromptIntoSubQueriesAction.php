<?php

namespace PolzaAi\SerpResearch\Application\Actions;

use PolzaAi\Qdrant\Application\PolzaClient;
use PolzaAi\Qdrant\Domain\ChatMessage;

/**
 * Breaks a research prompt down into a list of semantic sub-queries (sub-headings)
 * via Polza AI, e.g. "сколько стоит создать сайт" -> "из чего складывается цена сайта",
 * "цена разработки", "какие сайты бывают" и т.д.
 */
class SplitPromptIntoSubQueriesAction
{
    public function __construct(
        private PolzaClient $polzaClient,
    ) {}

    /**
     * @return string[]
     */
    public function execute(string $prompt, int $count): array
    {
        $model = (string) config('polzaai-serp-research.models.split_model') ?: null;

        try {
            $response = $this->polzaClient->chat([
                ChatMessage::system(
                    "Ты помогаешь разбить пользовательский запрос на {$count} коротких семантических подзапроса ".
                    'для поиска в поисковых системах. Верни только JSON-массив строк без Markdown и пояснений.'
                ),
                ChatMessage::user($prompt),
            ], $model);

            $decoded = json_decode(trim($response), true);
        } catch (\Throwable) {
            $decoded = null;
        }

        if (! is_array($decoded)) {
            return [$prompt];
        }

        $subQueries = array_values(array_unique(array_map(
            static fn (string $subQuery): string => trim($subQuery),
            array_filter($decoded, static fn (mixed $subQuery): bool => is_string($subQuery) && trim($subQuery) !== '')
        )));

        $subQueries = array_slice($subQueries, 0, $count);

        return $subQueries !== [] ? $subQueries : [$prompt];
    }
}
