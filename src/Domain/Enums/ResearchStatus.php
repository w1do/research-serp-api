<?php

namespace PolzaAi\SerpResearch\Domain\Enums;

enum ResearchStatus: string
{
    case Process = 'process';
    case Done = 'done';
    case Fail = 'fail';
}
