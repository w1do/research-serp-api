<?php

use PolzaAi\Qdrant\Application\PolzaClient;
use PolzaAi\SerpResearch\Application\Actions\SplitPromptIntoSubQueriesAction;

it('splits the prompt into the sub-queries returned by the LLM as a JSON array', function () {
    $polzaClient = Mockery::mock(PolzaClient::class);
    $polzaClient->shouldReceive('chat')
        ->once()
        ->andReturn(json_encode([
            'из чего складывается цена сайта',
            'цена разработки',
            'какие сайты бывают',
        ]));

    $action = new SplitPromptIntoSubQueriesAction($polzaClient);

    $subQueries = $action->execute('сколько стоит создать сайт', 3);

    expect($subQueries)->toBe([
        'из чего складывается цена сайта',
        'цена разработки',
        'какие сайты бывают',
    ]);
});

it('truncates the sub-queries list to the requested count', function () {
    $polzaClient = Mockery::mock(PolzaClient::class);
    $polzaClient->shouldReceive('chat')
        ->once()
        ->andReturn(json_encode(['один', 'два', 'три', 'четыре']));

    $action = new SplitPromptIntoSubQueriesAction($polzaClient);

    expect($action->execute('промпт', 2))->toBe(['один', 'два']);
});

it('falls back to the original prompt when the LLM response is not valid JSON', function () {
    $polzaClient = Mockery::mock(PolzaClient::class);
    $polzaClient->shouldReceive('chat')->once()->andReturn('not json at all');

    $action = new SplitPromptIntoSubQueriesAction($polzaClient);

    expect($action->execute('сколько стоит создать сайт', 4))->toBe(['сколько стоит создать сайт']);
});

it('falls back to the original prompt when the LLM call throws', function () {
    $polzaClient = Mockery::mock(PolzaClient::class);
    $polzaClient->shouldReceive('chat')->once()->andThrow(new RuntimeException('timeout'));

    $action = new SplitPromptIntoSubQueriesAction($polzaClient);

    expect($action->execute('сколько стоит создать сайт', 4))->toBe(['сколько стоит создать сайт']);
});
