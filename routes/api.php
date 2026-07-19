<?php

use Illuminate\Support\Facades\Route;
use PolzaAi\SerpResearch\Http\Controllers\Api\V1\ResearchTaskController;
use PolzaAi\SerpResearch\Http\Controllers\Api\V1\ResearchTopicController;

Route::prefix('api/v1')->middleware(['web', 'auth'])->group(function () {
    Route::post('/serp-research', ResearchTopicController::class)
        ->name('api.v1.serp-research.store');
    Route::get('/serp-research/task/{id}', ResearchTaskController::class)
        ->name('api.v1.serp-research.task');
});
