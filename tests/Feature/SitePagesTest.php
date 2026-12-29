<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Support\StaticSite;
use App\Support\Trainer;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(QuestionSeeder::class);
    }

    public function test_home_opens_the_first_unfinished_day(): void
    {
        app(Trainer::class)->markDay(1, 1, true);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('DayPage')
            ->where('day.week', 1)
            ->where('day.day', 2)
            ->has('outline', 13)
            ->has('parts.0.lessons.0.title')
            ->has('questions.0.title')
            ->missing('questions.0.answer')
            ->where('study.completedDays', ['1-1']));
    }

    public function test_task_page_shows_the_task_with_its_files(): void
    {
        $this->get('/tasks/bug-hunt/list-becomes-object')->assertInertia(fn (Assert $page) => $page
            ->component('QuestionPage')
            ->where('question.key', 'task:bug-hunt/list-becomes-object')
            ->has('question.files', 2)
            ->has('question.rubric'));
    }

    public function test_progress_page_shows_agent_feedback(): void
    {
        app(Trainer::class)->record(Question::first(), ['answer' => 'мой ответ', 'score' => 3, 'feedback' => 'разбор', 'missed' => ['пункт']]);

        $this->get('/progress')->assertInertia(fn (Assert $page) => $page
            ->component('ProgressPage')
            ->where('progress.attempts.0.answer', 'мой ответ')
            ->where('progress.attempts.0.missed', ['пункт'])
            ->has('study.answered', 1));
    }

    public function test_unknown_pages_return_404(): void
    {
        foreach (['/plan/99/1', '/lessons/php/net-takogo', '/tasks/php/net-takogo', '/net-takogo'] as $path) {
            $this->get($path)->assertNotFound()->assertInertia(fn (Assert $page) => $page->component('NotFoundPage'));
        }
    }

    public function test_static_export_has_every_page_and_no_personal_data(): void
    {
        $question = Question::first();
        app(Trainer::class)->record($question, ['answer' => 'секретный ответ', 'score' => 5, 'feedback' => 'разбор']);
        $directory = storage_path('framework/testing/static-site');

        $count = app(StaticSite::class)->export($directory);
        $files = File::allFiles($directory);
        $progress = File::json("{$directory}/progress/page.json");
        $connect = File::json("{$directory}/connect/page.json");
        File::deleteDirectory($directory);

        $this->assertCount($count, $files);
        $this->assertGreaterThan(Question::count(), $count);
        $this->assertNull($progress['props']['progress']);
        $this->assertArrayNotHasKey('study', $progress['props']);
        $this->assertNull($connect['props']['projectPath']);
    }
}
