<?php

namespace App\Mcp\Tools;

use App\Support\StudyPlan;
use App\Support\Trainer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Name('complete_plan_day')]
#[Title('Отметить день плана')]
#[Description('Отмечает день плана пройденным или снимает отметку. Спросите пользователя, прежде чем отмечать.')]
class CompletePlanDayTool extends Tool
{
    public function handle(Request $request, Trainer $trainer): ResponseFactory|Response
    {
        $data = $request->validate([
            'week' => ['required', 'integer'],
            'day' => ['required', 'integer'],
            'completed' => ['nullable', 'boolean'],
        ]);
        if (! collect(StudyPlan::days())->contains(fn (array $day): bool => $day['week'] === $data['week'] && $day['day'] === $data['day'])) {
            return Response::error('Такого дня в плане нет.');
        }

        $trainer->markDay($data['week'], $data['day'], $data['completed'] ?? true);

        return Response::structured(['completed_days' => $trainer->completedDays(), 'next_day' => $trainer->currentDay()]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'week' => $schema->integer()->min(1)->required(),
            'day' => $schema->integer()->min(1)->required(),
            'completed' => $schema->boolean()->description('По умолчанию true.'),
        ];
    }
}
