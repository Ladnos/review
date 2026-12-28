<?php

namespace Tests\Unit;

use App\Support\QuestionBank;
use App\Support\StudyPlan;
use Tests\TestCase;

class StudyPlanTest extends TestCase
{
    public function test_plan_covers_every_lesson_and_task_exactly_once(): void
    {
        $days = collect(StudyPlan::days());
        $tasks = collect(QuestionBank::load())->flatMap(fn (array $cat): array => $cat['questions'])->where('type', '!=', 'theory');

        $this->assertEqualsCanonicalizing(array_column(StudyPlan::lessons(), 'slug'), $days->flatMap(fn (array $day): array => $day['lessons'])->all());
        $this->assertEqualsCanonicalizing(
            $tasks->pluck('key')->all(),
            $days->flatMap(fn (array $day): array => $day['tasks'])->map(fn (string $slug): string => "task:{$slug}")->all(),
        );
    }

    public function test_plan_uses_only_existing_topics(): void
    {
        $topics = array_column(QuestionBank::load(), 'slug');

        foreach (StudyPlan::days() as $day) {
            $this->assertEmpty(array_diff($day['topics'], $topics), $day['title']);
        }
    }

    public function test_every_lesson_ends_with_sources(): void
    {
        foreach (StudyPlan::lessons() as $lesson) {
            $this->assertStringContainsString('](https://', explode('## Источники', $lesson['body'])[1] ?? '', $lesson['slug']);
        }
    }
}
