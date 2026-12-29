<?php

namespace App\Http\Controllers;

use App\Http\Requests\MarkRequest;
use App\Http\Resources\QuestionResource;
use App\Http\Resources\QuestionSummaryResource;
use App\Models\Category;
use App\Models\Question;
use App\Support\StudyPlan;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class QuestionController extends Controller
{
    /** Все вопросы и задания: база небольшая, фильтры и поиск работают в браузере. */
    public function index(): Response
    {
        return Inertia::render('QuestionsPage', [
            'topics' => Category::orderBy('position')->get(['slug', 'name']),
            'questions' => Question::orderBy('category_id')->orderBy('position')->get()->map(fn (Question $question): array => [
                ...QuestionSummaryResource::make($question)->resolve(),
                'text' => $question->question."\n".$question->answer,
            ]),
        ]);
    }

    public function theory(Category $category, string $id): Response
    {
        return $this->page($category, "{$category->slug}:{$id}");
    }

    public function task(Category $category, string $slug): Response
    {
        return $this->page($category, "task:{$category->slug}/{$slug}");
    }

    public function update(MarkRequest $request, Question $question): RedirectResponse
    {
        // Снятая отметка возвращает вопрос в новые: тренажёр задаст его снова.
        $question->update($request->boolean('done') ? ['learned_at' => now()] : ['learned_at' => null, 'box' => 0, 'due_at' => null]);

        return back();
    }

    public function reset(): RedirectResponse
    {
        Question::query()->update(['learned_at' => null, 'box' => 0, 'due_at' => null]);

        return back();
    }

    private function page(Category $category, string $key): Response
    {
        $siblings = $category->questions()->orderBy('position')->get();
        $index = $siblings->search(fn (Question $question): bool => $question->key === $key);
        abort_if($index === false, 404);

        $question = $siblings[$index];
        $lesson = str($question->lesson ?? '')->before('#')->value();

        return Inertia::render('QuestionPage', [
            'topic' => $category->only(['slug', 'name']),
            'question' => QuestionResource::make($question)->resolve(),
            'lessonTitle' => collect(StudyPlan::lessons())->firstWhere('slug', $lesson)['title'] ?? null,
            'previous' => $siblings->get($index - 1)?->key,
            'next' => $siblings->get($index + 1)?->key,
        ]);
    }
}
