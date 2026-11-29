<?php

namespace Tests\Feature;

use App\Models\Question;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(QuestionSeeder::class);
    }

    public function test_home_page_renders(): void
    {
        $this->withoutVite()->get('/')->assertOk()->assertSee('id="app"', false);
    }

    public function test_lists_categories_and_questions(): void
    {
        $this->getJson('/api/questions')
            ->assertOk()
            ->assertJsonStructure([
                'categories' => [['id', 'slug', 'name']],
                'questions' => [['id', 'category_id', 'question', 'answer', 'level', 'learned']],
            ])
            ->assertJsonPath('questions.0.learned', false);
    }

    public function test_marks_and_unmarks_question_as_learned(): void
    {
        $q = Question::first();

        $this->patchJson("/api/questions/{$q->id}/learned", ['learned' => true])
            ->assertOk()->assertJson(['learned' => true]);
        $this->assertNotNull($q->fresh()->learned_at);

        $this->patchJson("/api/questions/{$q->id}/learned", ['learned' => false])
            ->assertOk()->assertJson(['learned' => false]);
        $this->assertNull($q->fresh()->learned_at);
    }

    public function test_validates_learned_flag(): void
    {
        $q = Question::first();
        $this->patchJson("/api/questions/{$q->id}/learned", [])->assertUnprocessable();
    }

    public function test_reseeding_keeps_learned_marks(): void
    {
        $q = Question::first();
        $q->update(['learned_at' => now()]);

        $this->seed(QuestionSeeder::class);

        $this->assertNotNull($q->fresh()->learned_at);
        $this->assertSame(Question::count(), Question::distinct()->count('key'));
    }

    public function test_reset_clears_all_marks(): void
    {
        Question::query()->update(['learned_at' => now()]);
        $this->postJson('/api/questions/reset-learned')->assertOk();
        $this->assertSame(0, Question::whereNotNull('learned_at')->count());
    }
}
