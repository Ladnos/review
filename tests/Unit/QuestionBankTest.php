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
                $keys[] = $q['key'];
            }
        }

        $this->assertSame(count($keys), count(array_unique($keys)), 'Ключи вопросов должны быть уникальными');
    }
}
