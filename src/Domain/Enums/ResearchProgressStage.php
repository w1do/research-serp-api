<?php

namespace PolzaAi\SerpResearch\Domain\Enums;

enum ResearchProgressStage: string
{
    case Starting = 'starting';
    case Searching = 'searching';
    case Writing = 'writing';
    case Completed = 'completed';
}
