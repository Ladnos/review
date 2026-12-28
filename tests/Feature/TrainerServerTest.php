<?php

namespace Tests\Feature;

use App\Mcp\Prompts\TrainingPrompt;
use App\Mcp\Servers\TrainerServer;
use App\Mcp\Tools\CompletePlanDayTool;
use App\Mcp\Tools\FindQuestionsTool;
use App\Mcp\Tools\FlagAnswerTool;
use App\Mcp\Tools\GetAnswerKeyTool;
use App\Mcp\Tools\GetHintTool;
use App\Mcp\Tools\GetLessonTool;
use App\Mcp\Tools\GetTodayTool;
use App\Mcp\Tools\NextQuestionTool;
use App\Mcp\Tools\RecordAnswerTool;
use App\Mcp\Tools\StartPracticeTool;
use App\Models\CompletedDay;
use App\Models\Question;
use App\Support\StudyPlan;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TrainerServerTest extends TestCase
{
    use RefreshDatabase;

    public function test_next_question_does_not_reveal_the_answer_hints_or_rubric(): void
    {
        $question = Question::factory()->create([
            'answer' => 'секретный ответ', 'hints' => ['тайная подсказка'], 'rubric' => [['level' => 'critical', 'text' => 'скрытый критерий']],
        ]);

        TrainerServer::tool(NextQuestionTool::class)
            ->assertOk()
            ->assertSee(json_encode($question->question))
            ->assertDontSee([json_encode('секретный ответ'), json_encode('тайная подсказка'), json_encode('скрытый критерий')]);
    }

    public function test_next_question_reports_when_nothing_is_left(): void
    {
        TrainerServer::tool(NextQuestionTool::class)->assertOk()->assertSee('вопросов не осталось');
    }

    public function test_next_question_rejects_unknown_topic(): void
    {
        TrainerServer::tool(NextQuestionTool::class, ['topic' => 'cobol'])->assertHasErrors();
    }

    public function test_answer_key_contains_answer_and_source(): void
    {
        $question = Question::factory()->create(['answer' => 'answer text', 'source' => 'https://example.com']);

        TrainerServer::tool(GetAnswerKeyTool::class, ['question_id' => $question->id])->assertOk()->assertSee('answer text');
    }

    public function test_hints_are_given_one_at_a_time(): void
    {
        $question = Question::factory()->create(['hints' => ['first', 'second']]);

        TrainerServer::tool(GetHintTool::class, ['question_id' => $question->id, 'number' => 1])->assertOk()->assertSee('first')->assertDontSee('second');
        TrainerServer::tool(GetHintTool::class, ['question_id' => $question->id, 'number' => 3])->assertHasErrors();
    }

    public function test_record_answer_saves_attempt_and_schedules_repeat(): void
    {
        $question = Question::factory()->create();

        TrainerServer::tool(RecordAnswerTool::class, [
            'question_id' => $question->id, 'answer' => 'ответ', 'score' => 4, 'feedback' => 'хорошо', 'mode' => 'voice', 'missed' => ['пункт'],
        ])->assertOk();

        $this->assertDatabaseHas('attempts', ['question_id' => $question->id, 'score' => 4, 'mode' => 'voice', 'feedback' => 'хорошо']);
        $this->assertTrue($question->fresh()->due_at->isTomorrow());
    }

    public function test_record_answer_rejects_score_outside_the_scale(): void
    {
        $question = Question::factory()->create();

        TrainerServer::tool(RecordAnswerTool::class, [
            'question_id' => $question->id, 'answer' => 'ответ', 'score' => 6, 'feedback' => 'хорошо',
        ])->assertHasErrors();

        $this->assertDatabaseEmpty('attempts');
    }

    public function test_search_ignores_case_of_cyrillic_words(): void
    {
        $found = Question::factory()->create(['question' => 'Что такое Горутина?']);
        Question::factory()->create(['question' => 'Что такое поток?']);

        TrainerServer::tool(FindQuestionsTool::class, ['search' => 'горутина'])
            ->assertOk()
            ->assertSee(['"total":1', '"question_id":'.$found->id]);
    }

    public function test_today_lists_lessons_and_tasks_of_the_current_day(): void
    {
        $this->seed(QuestionSeeder::class);
        $task = Question::firstWhere('key', 'task:php/money');

        TrainerServer::tool(GetTodayTool::class)->assertOk()->assertSee(['01-modern', '"question_id":'.$task->id, 'how_to_run']);
    }

    public function test_today_includes_the_php_hour_outside_the_php_weeks(): void
    {
        $this->seed(QuestionSeeder::class);
        collect(StudyPlan::days())->where('week', '<', 5)->each(fn (array $day) => CompletedDay::create(['week' => $day['week'], 'day' => $day['day']]));

        TrainerServer::tool(GetTodayTool::class)->assertOk()->assertSee(['01-start', '01-basics']);
    }

    public function test_lesson_is_returned_by_slug_and_unknown_slug_is_an_error(): void
    {
        TrainerServer::tool(GetLessonTool::class, ['slug' => 'go/01-start'])->assertOk()->assertSee('go run .');
        TrainerServer::tool(GetLessonTool::class, ['slug' => '../../.env'])->assertHasErrors();
    }

    public function test_plan_day_is_completed_only_if_it_exists(): void
    {
        TrainerServer::tool(CompletePlanDayTool::class, ['week' => 1, 'day' => 1])->assertOk();
        TrainerServer::tool(CompletePlanDayTool::class, ['week' => 1, 'day' => 9])->assertHasErrors();

        $this->assertDatabaseCount('completed_days', 1);
    }

    public function test_flag_marks_doubtful_answer_and_empty_note_removes_it(): void
    {
        $question = Question::factory()->create();

        TrainerServer::tool(FlagAnswerTool::class, ['question_id' => $question->id, 'note' => 'устарело'])->assertOk();
        $this->assertSame('устарело', $question->fresh()->flag);

        TrainerServer::tool(FlagAnswerTool::class, ['question_id' => $question->id])->assertOk();
        $this->assertNull($question->fresh()->flag);
    }

    public function test_practice_folder_keeps_the_started_solution(): void
    {
        $this->app->useStoragePath(sys_get_temp_dir().'/trainer-'.uniqid());
        $question = Question::factory()->create([
            'key' => 'task:python/demo', 'type' => 'code', 'run' => 'pytest',
            'files' => [['title' => 'Заготовка', 'name' => 'solution.py', 'code' => 'todo']],
        ]);
        $file = storage_path('app/practice/python/demo/solution.py');

        TrainerServer::tool(StartPracticeTool::class, ['question_id' => $question->id])->assertOk();
        $this->assertStringEqualsFile($file, 'todo');

        File::put($file, 'моё решение');
        TrainerServer::tool(StartPracticeTool::class, ['question_id' => $question->id])->assertOk();
        $this->assertStringEqualsFile($file, 'моё решение');

        File::deleteDirectory(storage_path());
    }

    public function test_practice_is_refused_for_a_task_without_tests(): void
    {
        $question = Question::factory()->create(['type' => 'design']);

        TrainerServer::tool(StartPracticeTool::class, ['question_id' => $question->id])->assertHasErrors();
    }

    public function test_training_prompt_mentions_the_chosen_topic(): void
    {
        TrainerServer::prompt(TrainingPrompt::class, ['topic' => 'go'])->assertOk()->assertSee('«go»');
    }
}
