<?php

namespace App\Mcp\Tools;

use App\Mcp\Servers\TrainerServer;
use App\Models\Question;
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
#[Name('get_today')]
#[Title('План на сегодня')]
#[Description('План на сегодня и правила занятия: день, уроки, задания, час PHP, темы новых вопросов и сколько вопросов пора повторить. С него начинают занятие.')]
class GetTodayTool extends Tool
{
    public function handle(Request $request, Trainer $trainer): ResponseFactory
    {
        $day = $trainer->currentDay();
        $plan = StudyPlan::load();
        $lessons = array_column(StudyPlan::lessons(), 'title', 'slug');
        $present = fn (array $part): array => [
            ...$part,
            'lessons' => array_map(fn (string $slug): array => ['slug' => $slug, 'title' => $lessons[$slug]], $part['lessons']),
            'tasks' => $this->tasks($part['tasks']),
        ];

        return Response::structured([
            'due_questions' => $trainer->dueCount(),
            'schedule' => $plan['schedule'],
            'plan_finished' => $day === null,
            'week' => $day ? collect($plan['weeks'][$day['week'] - 1])->except('days')->all() : null,
            'day' => $day ? [...$present($day), 'php' => $day['php'] ? $present($day['php']) : null] : null,
            'how_to_run' => TrainerServer::RULES,
        ]);
    }

    /**
     * @param  list<string>  $slugs
     * @return list<array{question_id: int, title: string, minutes: int, attempts: int}>
     */
    private function tasks(array $slugs): array
    {
        return Question::whereIn('key', array_map(fn (string $slug): string => "task:{$slug}", $slugs))
            ->withCount('attempts')->get()
            ->map(fn (Question $task): array => [
                'question_id' => $task->id, 'title' => $task->title, 'minutes' => $task->minutes, 'attempts' => $task->attempts_count,
            ])->all();
    }
}
