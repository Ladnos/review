<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Support\StudyPlan;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function __invoke(): Response
    {
        $lessons = array_column(StudyPlan::lessons(), 'title', 'slug');
        $tasks = Question::where('type', '!=', 'theory')->pluck('title', 'key');

        $entry = fn (string $kind, string $slug, ?string $title): array => ['kind' => $kind, 'slug' => $slug, 'title' => $title];

        return Inertia::render('PlanPage', [
            'weeks' => array_map(fn (array $week): array => [
                ...$week,
                'days' => array_map(fn (array $day): array => [
                    'day' => $day['day'],
                    'title' => $day['title'],
                    'entries' => collect([$day['php'], $day])->filter()->flatMap(fn (array $part): array => [
                        ...array_map(fn (string $slug): array => $entry('lesson', $slug, $lessons[$slug]), $part['lessons']),
                        ...array_map(fn (string $slug): array => $entry('task', $slug, $tasks->get("task:{$slug}")), $part['tasks']),
                    ])->whereNotNull('title')->values(),
                ], $week['days']),
            ], StudyPlan::load()['weeks']),
        ]);
    }
}
