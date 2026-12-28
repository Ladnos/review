<?php

namespace Tests\Unit;

use App\Support\QuestionBank;
use Tests\TestCase;

class QuestionBankTest extends TestCase
{
    public function test_every_question_is_complete_and_has_unique_key(): void
    {
        $categories = QuestionBank::load();
        $this->assertNotEmpty($categories);

        $keys = [];
        foreach ($categories as $cat) {
            $this->assertNotEmpty($cat['name']);
            foreach ($cat['questions'] as $q) {
                $this->assertNotSame('', $q['question']);
                $this->assertNotSame('', $q['answer'], $q['question']);
                $this->assertContains($q['level'], ['junior', 'middle', 'senior'], $q['question']);
                $this->assertStringStartsWith('https://', (string) $q['source'], 'Нет источника: '.$q['question']);
                $keys[] = $q['key'];
            }
        }

        $this->assertSame(count($keys), count(array_unique($keys)), 'Ключи вопросов должны быть уникальными');
    }

    public function test_every_task_has_title_time_and_rubric(): void
    {
        $tasks = collect(QuestionBank::load())->flatMap(fn (array $cat): array => $cat['questions'])->where('type', '!=', 'theory');

        $this->assertNotEmpty($tasks);
        foreach ($tasks as $task) {
            $this->assertNotEmpty($task['title'], $task['key']);
            $this->assertGreaterThan(0, $task['minutes'], $task['key']);
            $this->assertNotEmpty($task['rubric'], $task['key']);
            $this->assertEmpty(array_diff(array_column($task['rubric'], 'level'), ['critical', 'middle', 'plus']), $task['key']);
        }
    }

    public function test_bug_hunt_task_shows_the_broken_code_in_the_question(): void
    {
        $task = collect(QuestionBank::load())->flatMap(fn (array $cat): array => $cat['questions'])->firstWhere('key', 'task:bug-hunt/last-item-twice');

        $this->assertStringContainsString('foreach ($items as &$item)', $task['question']);
        $this->assertStringNotContainsString('{{starter}}', $task['question']);
        $this->assertStringNotContainsString('Эталонное решение', $task['question']);
    }
}
