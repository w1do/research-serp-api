<?php

use PolzaAi\Qdrant\Application\PolzaClient;
use PolzaAi\SerpResearch\Application\Actions\GenerateArticleAction;
use PolzaAi\SerpResearch\Domain\PageContent;

it('generates the article from the prompt and the aggregated sources content', function () {
    $polzaClient = Mockery::mock(PolzaClient::class);
    $polzaClient->shouldReceive('chat')
        ->once()
        ->withArgs(function (array $messages): bool {
            $userMessage = $messages[1]->content;

            return str_contains($userMessage, 'сколько стоит создать сайт')
                && str_contains($userMessage, 'https://example.com/1')
                && str_contains($userMessage, 'Содержимое первой страницы');
        })
        ->andReturn('Готовая статья.');

    $action = new GenerateArticleAction($polzaClient);

    $article = $action->execute('сколько стоит создать сайт', [
        new PageContent('https://example.com/1', 'Содержимое первой страницы', 'Заголовок 1'),
    ]);

    expect($article)->toBe('Готовая статья.');
});

it('generates the article even without any sources', function () {
    $polzaClient = Mockery::mock(PolzaClient::class);
    $polzaClient->shouldReceive('chat')->once()->andReturn('Статья без источников.');

    $action = new GenerateArticleAction($polzaClient);

    expect($action->execute('промпт', []))->toBe('Статья без источников.');
});

it('blends the offer into the generated article when provided', function () {
    $polzaClient = Mockery::mock(PolzaClient::class);
    $polzaClient->shouldReceive('chat')
        ->once()
        ->withArgs(function (array $messages): bool {
            $systemMessage = $messages[0]->content;
            $userMessage = $messages[1]->content;

            return str_contains($systemMessage, 'предложение компании')
                && str_contains($userMessage, 'создадим сайт и бота');
        })
        ->andReturn('Статья с предложением.');

    $action = new GenerateArticleAction($polzaClient);

    $article = $action->execute('сгорел склад WB', [], 'поможем пострадавшим: создадим сайт и бота');

    expect($article)->toBe('Статья с предложением.');
});

it('does not blend the offer when it is null or blank', function () {
    $polzaClient = Mockery::mock(PolzaClient::class);
    $polzaClient->shouldReceive('chat')
        ->once()
        ->withArgs(fn (array $messages): bool => ! str_contains($messages[0]->content, 'предложение компании'))
        ->andReturn('Статья без предложения.');

    $action = new GenerateArticleAction($polzaClient);

    expect($action->execute('сгорел склад WB', [], '   '))->toBe('Статья без предложения.');
});
