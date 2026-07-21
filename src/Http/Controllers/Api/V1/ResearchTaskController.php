<?php

namespace PolzaAi\SerpResearch\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
use PolzaAi\SerpResearch\Domain\Enums\ResearchProgressStage;
use PolzaAi\SerpResearch\Domain\Enums\ResearchStatus;
use PolzaAi\SerpResearch\Domain\Models\Research;
use PolzaAi\SerpResearch\Http\Controllers\Controller;

class ResearchTaskController extends Controller
{
    #[OA\Get(
        path: '/api/v1/serp-research/task/{id}',
        operationId: 'getResearchTaskStatus',
        description: 'Возвращает статус задачи ресёрча и результат, если он готов.',
        summary: 'Статус задачи ресёрча',
        tags: ['SerpResearch'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Статус задачи',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'integer'),
                        new OA\Property(property: 'title', type: 'string'),
                        new OA\Property(property: 'keywords', type: 'string', nullable: true),
                        new OA\Property(property: 'status', type: 'string', enum: ['process', 'done', 'fail']),
                        new OA\Property(property: 'progress_stage', type: 'string', enum: ['starting', 'searching', 'writing', 'completed']),
                        new OA\Property(property: 'article', type: 'string', nullable: true),
                        new OA\Property(property: 'sub_queries', type: 'array', items: new OA\Items(type: 'string'), nullable: true),
                        new OA\Property(property: 'sources', type: 'array', items: new OA\Items(type: 'object'), nullable: true),
                        new OA\Property(property: 'error_message', type: 'string', nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Задача не найдена'),
        ]
    )]
    public function __invoke(int $id): JsonResponse
    {
        $research = Research::with('result')->findOrFail($id);
        $result = $research->result;

        return response()->json([
            'id' => $research->id,
            'title' => $research->title,
            'keywords' => $research->keywords,
            'status' => $result?->status?->value ?? ResearchStatus::Process->value,
            'progress_stage' => $result?->status === ResearchStatus::Done
                ? ResearchProgressStage::Completed->value
                : ($result?->progress_stage?->value ?? ResearchProgressStage::Starting->value),
            'article' => $result?->status === ResearchStatus::Done ? $result->article : null,
            'sub_queries' => $result?->status === ResearchStatus::Done ? $result->sub_queries : null,
            'sources' => $result?->status === ResearchStatus::Done ? $result->sources : null,
            'error_message' => $result?->status === ResearchStatus::Fail ? $result->error_message : null,
        ]);
    }
}
