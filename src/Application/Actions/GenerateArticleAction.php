<?php

namespace PolzaAi\SerpResearch\Application\Actions;

use PolzaAi\Qdrant\Application\PolzaClient;
use PolzaAi\Qdrant\Domain\ChatMessage;
use PolzaAi\SerpResearch\Domain\PageContent;

/**
 * Generates the final article from the original prompt and the aggregated
 * source pages content, using Polza AI chat completion.
 */
class GenerateArticleAction
{
    public function __construct(
        private PolzaClient $polzaClient,
    ) {}

    /**
     * @param  PageContent[]  $sources
     */
    public function execute(string $prompt, array $sources, ?string $offer = null): string
    {
        $model = (string) config('polzaai-serp-research.models.generate_model') ?: null;

        $context = '';
        foreach ($sources as $source) {
            $context .= "Источник: {$source->link}\n{$source->content}\n\n";
        }

        $systemPrompt = 'Ты пишешь статью на основе собранных материалов из топовых источников по теме запроса пользователя. '.
            'Опирайся только на предоставленный контекст, пиши структурировано и по делу.';

        $userPrompt = "Запрос пользователя: {$prompt}\n\nСобранные материалы:\n{$context}";

        if ($offer !== null && trim($offer) !== '') {
            $systemPrompt .= ' В конце статьи органично, без навязчивой рекламы, вплети предложение компании, '.
                'связав его с темой запроса.';
            $userPrompt .= "\nПредложение компании, которое нужно вплести в статью: {$offer}";
        }

        $messages = [
            ChatMessage::system($systemPrompt),
            ChatMessage::user($userPrompt),
        ];

        return $this->polzaClient->chat($messages, $model);
    }
}
