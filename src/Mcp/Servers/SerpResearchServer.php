<?php

namespace PolzaAi\SerpResearch\Mcp\Servers;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use PolzaAi\SerpResearch\Mcp\Tools\ResearchTopicTool;

#[Name('SERP Research Server')]
#[Version('0.0.1')]
#[Instructions('Сервер ресёрча по теме через SERP. Используйте инструмент research-topic, передавая prompt (и опционально offer, engine, sub_queries_count, results_per_sub_query), чтобы получить сгенерированную статью вместе с подзапросами и источниками.')]
class SerpResearchServer extends Server
{
    protected array $tools = [
        ResearchTopicTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
