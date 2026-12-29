<?php

namespace Tests\Feature;

use App\Mcp\Servers\TrainerServer;
use App\Mcp\Tools\GetAnswerKeyTool;
use App\Mcp\Tools\GetLessonTool;
use App\Mcp\Tools\NextQuestionTool;
use App\Models\Question;
use App\Support\StudyPlan;
use App\Support\Trainer;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_questions_start_with_the_lessons_of_the_current_day(): void
    {
        $trainer = app(Trainer::class);
        $trainer->markDay(1, 1, true);
        [$first, $second] = StudyPlan::days();
        Question::factory()->create(['lesson' => $first['lessons'][0].'#Раздел', 'level' => 'junior']);
        $today = Question::factory()->create(['lesson' => $second['lessons'][0].'#Раздел', 'level' => 'senior']);

        $this->assertTrue($today->is($trainer->next()));
    }

    public function test_question_about_a_lesson_ahead_of_the_plan_is_offered_only_for_a_chosen_topic(): void
    {
        $ahead = Question::factory()->create(['lesson' => collect(StudyPlan::days())->last(fn (array $day): bool => $day['lessons'] !== [])['lessons'][0].'#Раздел']);
        $trainer = app(Trainer::class);

        $this->assertNull($trainer->next());
        $this->assertNull($trainer->next(type: 'theory'));
        $this->assertTrue($ahead->is($trainer->next(topic: $ahead->category->slug)));
    }

    public function test_repeat_comes_first_even_when_its_lesson_is_ahead_of_the_plan(): void
    {
        $due = Question::factory()->due()->create(['lesson' => 'architecture/02-system-design#План ответа']);

        $this->assertTrue($due->is(app(Trainer::class)->next()));
    }

    public function test_question_names_the_section_and_the_lesson_tool_returns_it(): void
    {
        $question = Question::factory()->create(['lesson' => 'php/01-modern#Строгие типы']);

        TrainerServer::tool(NextQuestionTool::class)->assertOk()->assertSee(['php/01-modern', 'Строгие типы']);
        TrainerServer::tool(GetAnswerKeyTool::class, ['question_id' => $question->id])->assertOk()->assertSee('Строгие типы');
        TrainerServer::tool(GetLessonTool::class, ['slug' => 'php/01-modern', 'section' => 'Строгие типы'])
            ->assertOk()->assertSee('## Строгие типы')->assertDontSee('## Ошибки');
        TrainerServer::tool(GetLessonTool::class, ['slug' => 'php/01-modern', 'section' => 'Нет такого'])->assertHasErrors();
    }

    public function test_code_review_does_not_reveal_the_section_before_the_answer(): void
    {
        $question = Question::factory()->create(['type' => 'review', 'lesson' => 'db/04-transactions#Lost update']);

        TrainerServer::tool(NextQuestionTool::class, ['type' => 'review'])->assertOk()->assertDontSee('Lost update');
        TrainerServer::tool(GetAnswerKeyTool::class, ['question_id' => $question->id])->assertOk()->assertSee('Lost update');
    }

    public function test_seeding_again_keeps_progress_and_adds_the_link(): void
    {
        $this->seed(QuestionSeeder::class);
        $question = Question::where('type', 'theory')->firstOrFail();
        $question->update(['lesson' => null, 'learned_at' => now(), 'box' => 3, 'due_at' => today()->addWeek()]);
        $question->attempts()->create(['answer' => 'ответ', 'score' => 5, 'feedback' => 'разбор']);

        $this->seed(QuestionSeeder::class);

        $question->refresh();
        $this->assertNotNull($question->lesson);
        $this->assertNotNull($question->learned_at);
        $this->assertSame(3, $question->box);
        $this->assertCount(1, $question->attempts);
    }
}
