<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Support\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_plan_lessons_and_progress(): void
    {
        $question = Question::factory()->create();
        app(Trainer::class)->record($question, ['answer' => 'мой ответ', 'score' => 3, 'feedback' => 'разбор', 'missed' => ['пункт']]);

        $this->getJson('/api/study')
            ->assertOk()
            ->assertJsonCount(13, 'plan.weeks')
            ->assertJsonStructure(['lessons' => [['slug', 'topic', 'title', 'body']]])
            ->assertJsonPath('completed_days', [])
            ->assertJsonPath('progress.attempts.0.answer', 'мой ответ')
            ->assertJsonPath('progress.attempts.0.missed', ['пункт']);
    }

    public function test_marks_and_unmarks_a_plan_day(): void
    {
        $this->putJson('/api/study/days/1/2', ['completed' => true])->assertOk()->assertJson(['completed_days' => ['1-2']]);
        $this->putJson('/api/study/days/1/2', ['completed' => true])->assertOk();
        $this->assertDatabaseCount('completed_days', 1);

        $this->putJson('/api/study/days/1/2', ['completed' => false])->assertOk()->assertExactJson(['completed_days' => []]);
        $this->assertDatabaseEmpty('completed_days');
    }

    public function test_unknown_plan_day_returns_404(): void
    {
        $this->putJson('/api/study/days/99/1', ['completed' => true])->assertNotFound();

        $this->assertDatabaseEmpty('completed_days');
    }
}
