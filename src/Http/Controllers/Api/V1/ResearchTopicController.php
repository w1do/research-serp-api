<?php

namespace PolzaAi\SerpResearch\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
use PolzaAi\SerpResearch\Application\Jobs\ProcessResearchJob;
use PolzaAi\SerpResearch\Domain\Enums\ResearchProgressStage;
use PolzaAi\SerpResearch\Domain\Enums\ResearchStatus;
use PolzaAi\SerpResearch\Domain\Models\Research;
use PolzaAi\SerpResearch\Domain\Models\ResearchResultRecord;
use PolzaAi\SerpResearch\Http\Controllers\Controller;
use PolzaAi\SerpResearch\Http\Requests\ResearchTopicRequest;

class ResearchTopicController extends Controller
{
    #[OA\Post(
        path: '/api/v1/serp-research',
        operationId: 'researchTopic',
        description: 'Создаёт задачу ресёрча темы и ставит её в очередь. Возвращает ID задачи для отслеживания статуса через GET /api/v1/serp-research/task/{id}.',
        summary: 'Создать задачу ресёрча темы через SERP',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['prompt'],
                properties: [
                    new OA\Property(property: 'prompt', description: 'Тема или промпт для исследования', type: 'string', example: 'что горит в москве WB'),
                    new OA\Property(property: 'keywords', description: 'Ключевые слова для исследования', type: 'string', example: 'пожар, склад, WB', nullable: true),
                    new OA\Property(property: 'offer', description: 'Опциональное предложение компании', type: 'string', example: 'поможем создать сайт', nullable: true),
                    new OA\Property(property: 'engine', description: 'Поисковая система', type: 'string', nullable: true, enum: ['yandex', 'google']),
                    new OA\Property(property: 'sub_queries_count', description: 'Количество семантических подзапросов', type: 'integer', example: 4, nullable: true),
                    new OA\Property(property: 'results_per_sub_query', description: 'Количество результатов на подзапрос', type: 'integer', example: 5, nullable: true),
                ]
            )
        ),
        tags: ['SerpResearch'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Задача создана и поставлена в очередь',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'title', type: 'string'),
                        new OA\Property(property: 'keywords', type: 'string', nullable: true),
                        new OA\Property(property: 'status', type: 'string', example: 'process'),
                        new OA\Property(property: 'progress_stage', type: 'string', example: 'starting'),
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Ошибка валидации',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Тема (промпт) обязательна для заполнения.'),
                    ]
                )
            ),
        ]
    )]
    /**
     * Создаёт задачу ресёрча и ставит её в очередь на обработку.
     */
    public function __invoke(ResearchTopicRequest $request): JsonResponse
    {
        $research = Research::create([
            'title' => $request->string('prompt')->toString(),
            'keywords' => $request->input('keywords'),
            'offer' => $request->input('offer'),
            'engine' => $request->input('engine'),
            'sub_queries_count' => $request->input('sub_queries_count'),
            'results_per_sub_query' => $request->input('results_per_sub_query'),
            'user_id' => $request->user()?->id,
        ]);

        ResearchResultRecord::create([
            'research_id' => $research->id,
            'status' => ResearchStatus::Process,
            'progress_stage' => ResearchProgressStage::Starting,
        ]);

        ProcessResearchJob::dispatch($research);

        return response()->json([
            'id' => $research->id,
            'title' => $research->title,
            'keywords' => $research->keywords,
            'status' => ResearchStatus::Process->value,
            'progress_stage' => ResearchProgressStage::Starting->value,
        ], 201);
    }
}
