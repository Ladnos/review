<?php

namespace Tests\Unit;

use App\Support\QuestionBank;
use App\Support\StudyPlan;
use Illuminate\Support\Collection;
use Tests\TestCase;

class LessonLinksTest extends TestCase
{
    public function test_every_question_and_task_links_to_an_existing_section_of_a_lesson(): void
    {
        $lessons = array_column(StudyPlan::lessons(), 'body', 'slug');

        foreach ($this->questions() as $question) {
            [$slug, $section] = explode('#', (string) $question['lesson'], 2) + ['', ''];

            $this->assertArrayHasKey($slug, $lessons, "Нет урока «{$slug}»: {$question['key']}");
            $this->assertNotNull(StudyPlan::section($lessons[$slug], $section), "Нет раздела «{$question['lesson']}»: {$question['key']}");
        }
    }

    public function test_plan_gives_a_task_only_after_its_lesson(): void
    {
        $lessons = $this->questions()->pluck('lesson', 'key')->map(fn (string $lesson): string => str($lesson)->before('#')->value());
        $read = [];

        foreach (StudyPlan::days() as $day) {
            $read = [...$read, ...StudyPlan::lessonSlugs($day)];
            foreach ([...$day['tasks'], ...($day['php']['tasks'] ?? [])] as $task) {
                $this->assertContains($lessons["task:{$task}"], $read, "Задание {$task} стоит раньше своего урока");
            }
        }
    }

    public function test_topics_of_a_day_already_have_questions_from_read_lessons(): void
    {
        $theory = $this->questions()->where('type', 'theory');
        $read = [];

        foreach (StudyPlan::days() as $day) {
            $read = [...$read, ...StudyPlan::lessonSlugs($day)];
            $covered = $theory->filter(fn (array $question): bool => in_array(str($question['lesson'])->before('#')->value(), $read, true))->pluck('topic')->unique()->all();

            $this->assertEmpty(array_diff($day['topics'], $covered), "Неделя {$day['week']}, день {$day['day']}");
        }
    }

    public function test_heading_inside_a_code_block_does_not_end_the_section(): void
    {
        $body = "вступление\n\n## Первый\n\nтекст\n\n```markdown\n## Не раздел\n```\n\nконец\n\n## Второй\n\nдругое";

        $this->assertSame("## Первый\n\nтекст\n\n```markdown\n## Не раздел\n```\n\nконец", StudyPlan::section($body, 'Первый'));
        $this->assertNull(StudyPlan::section($body, 'Не раздел'));
    }

    /** @return Collection<int, array<string, mixed>> */
    private function questions(): Collection
    {
        return collect(QuestionBank::load())
            ->flatMap(fn (array $category): array => array_map(fn (array $question): array => $question + ['topic' => $category['slug']], $category['questions']));
    }
}
