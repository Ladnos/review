<?php

namespace App\Mcp\Tools;

use App\Support\StudyPlan;
use App\Support\Trainer;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('get_progress')]
#[Title('Прогресс')]
#[Description('Прогресс по темам, средние оценки и последние ответы с комментариями. Помогает найти слабые места.')]
class GetProgressTool extends Tool
{
    public function handle(Request $request, Trainer $trainer): ResponseFactory
    {
        return Response::structured([
            'passing_score' => Trainer::PASSING_SCORE,
            'completed_days' => count($trainer->completedDays()),
            'plan_days' => count(StudyPlan::days()),
            ...$trainer->progress(attemptsLimit: 10),
        ]);
    }
}
