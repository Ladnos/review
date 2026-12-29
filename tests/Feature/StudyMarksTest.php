<?php

namespace Tests\Feature;

use App\Models\Question;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyMarksTest extends TestCase
{
    use RefreshDatabase;

    public function test_marks_and_unmarks_question_as_learned(): void
    {
        $question = Question::factory()->create(['key' => 'task:php/money']);

        $this->from('/questions')->put('/study/questions/task:php/money', ['done' => true])->assertRedirect('/questions');
        $this->assertNotNull($question->fresh()->learned_at);

        $question->update(['box' => 2, 'due_at' => now()]);
        $this->put('/study/questions/task:php/money', ['done' => false])->assertRedirect();
        $this->assertNull($question->fresh()->learned_at);
        $this->assertNull($question->fresh()->due_at);
        $this->assertSame(0, $question->fresh()->box);
    }

    public function test_mark_requires_the_done_flag(): void
    {
        $question = Question::factory()->create();

        $this->put("/study/questions/{$question->key}")->assertSessionHasErrors('done');
        $this->assertNull($question->fresh()->learned_at);
    }

    public function test_reset_clears_all_marks(): void
    {
        Question::factory()->learned()->count(2)->create();

        $this->delete('/study/questions')->assertRedirect();

        $this->assertSame(0, Question::whereNotNull('learned_at')->count());
    }

    public function test_marks_and_unmarks_a_plan_day(): void
    {
        $this->put('/study/days/1/2', ['done' => true])->assertRedirect();
        $this->put('/study/days/1/2', ['done' => true])->assertRedirect();
        $this->assertDatabaseCount('completed_days', 1);

        $this->put('/study/days/1/2', ['done' => false])->assertRedirect();
        $this->assertDatabaseEmpty('completed_days');
    }

    public function test_unknown_plan_day_returns_404(): void
    {
        $this->withoutVite()->put('/study/days/99/1', ['done' => true])->assertNotFound();

        $this->assertDatabaseEmpty('completed_days');
    }

    public function test_reseeding_keeps_learned_marks(): void
    {
        $this->seed(QuestionSeeder::class);
        $question = Question::first();
        $question->update(['learned_at' => now()]);

        $this->seed(QuestionSeeder::class);

        $this->assertNotNull($question->fresh()->learned_at);
        $this->assertSame(Question::count(), Question::distinct()->count('key'));
    }
}
