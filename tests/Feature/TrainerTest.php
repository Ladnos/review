<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CompletedDay;
use App\Models\Question;
use App\Support\StudyPlan;
use App\Support\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrainerTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_question_comes_before_new_one(): void
    {
        Question::factory()->create();
        $due = Question::factory()->due()->create();

        $this->assertTrue($due->is(app(Trainer::class)->next()));
    }

    public function test_new_questions_follow_topics_of_the_current_plan_day(): void
    {
        $topic = app(Trainer::class)->currentDay()['topics'][0];
        Question::factory()->create();
        $planned = Question::factory()->for(Category::factory()->state(['slug' => $topic]))->create();

        $this->assertTrue($planned->is(app(Trainer::class)->next()));
    }

    public function test_question_waiting_for_its_date_is_not_offered(): void
    {
        Question::factory()->create(['due_at' => now()->addDay(), 'box' => 1]);
        Question::factory()->learned()->create();

        $this->assertNull(app(Trainer::class)->next());
    }

    public function test_task_is_offered_only_when_type_is_requested(): void
    {
        $task = Question::factory()->create(['type' => 'code']);

        $this->assertNull(app(Trainer::class)->next());
        $this->assertTrue($task->is(app(Trainer::class)->next(type: 'code')));
    }

    public function test_skipped_question_is_not_offered_again(): void
    {
        $question = Question::factory()->create();

        $this->assertNull(app(Trainer::class)->next(exceptIds: [$question->id]));
    }

    /** @return array<string, array{0: int, 1: int, 2: int, 3: string}> */
    public static function scores(): array
    {
        return [
            'good answer moves to the next interval' => [5, 1, 2, '2026-01-04'],
            'passing answer from scratch repeats tomorrow' => [4, 0, 1, '2026-01-02'],
            'last interval does not grow' => [5, 6, 6, '2026-03-12'],
            'average answer keeps the interval' => [3, 2, 2, '2026-01-03'],
            'bad answer starts over' => [2, 4, 0, '2026-01-02'],
        ];
    }

    #[DataProvider('scores')]
    public function test_score_schedules_the_next_repeat(int $score, int $box, int $expectedBox, string $expectedDate): void
    {
        $this->travelTo('2026-01-01 15:00:00');
        $question = Question::factory()->create(['box' => $box]);

        app(Trainer::class)->record($question, ['answer' => 'ответ', 'score' => $score, 'feedback' => 'разбор']);

        $question->refresh();
        $this->assertSame($expectedBox, $question->box);
        $this->assertSame($expectedDate, $question->due_at->toDateString());
        $this->assertDatabaseHas('attempts', ['question_id' => $question->id, 'score' => $score, 'mode' => 'text']);
    }

    public function test_question_becomes_learned_after_three_good_answers_and_loses_the_mark_after_a_bad_one(): void
    {
        $question = Question::factory()->create();
        $answer = fn (int $score) => app(Trainer::class)->record($question, ['answer' => 'ответ', 'score' => $score, 'feedback' => 'разбор']);

        $answer(4);
        $answer(4);
        $this->assertNull($question->fresh()->learned_at);

        $answer(4);
        $this->assertNotNull($question->fresh()->learned_at);

        $answer(1);
        $this->assertNull($question->fresh()->learned_at);
    }

    public function test_topic_score_uses_only_the_latest_answer_to_each_question(): void
    {
        $category = Category::factory()->create();
        [$first, $second] = Question::factory()->for($category)->count(2)->create();
        foreach ([[$first, 1], [$first, 5], [$second, 4]] as [$question, $score]) {
            app(Trainer::class)->record($question, ['answer' => 'ответ', 'score' => $score, 'feedback' => 'разбор']);
        }

        $progress = app(Trainer::class)->progress();

        $this->assertSame(4.5, $progress['topics'][0]['score']);
        $this->assertSame(2, $progress['answered']);
        $this->assertCount(3, $progress['attempts']);
    }

    public function test_current_day_is_the_first_unfinished_one(): void
    {
        $trainer = app(Trainer::class);
        $trainer->markDay(1, 1, true);
        $trainer->markDay(1, 3, true);

        $day = $trainer->currentDay();

        $this->assertSame([1, 2], [$day['week'], $day['day']]);
    }

    public function test_there_is_no_current_day_when_the_plan_is_finished(): void
    {
        CompletedDay::insert(array_map(fn (array $day): array => ['week' => $day['week'], 'day' => $day['day']], StudyPlan::days()));

        $this->assertNull(app(Trainer::class)->currentDay());
    }
}
