<?php

namespace App\Http\Controllers;

use App\Http\Resources\QuestionResource;
use App\Models\Category;
use App\Models\Question;
use App\Support\StudyPlan;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class LessonController extends Controller
{
    public function __invoke(Category $category, string $lesson): Response
    {
        $lessons = collect(StudyPlan::lessons())->where('topic', $category->slug)->values();
        $current = $lessons->firstWhere('slug', "{$category->slug}/{$lesson}") ?? abort(404);

        return Inertia::render('LessonPage', [
            'topic' => $category->only(['slug', 'name']),
            'lesson' => Arr::only($current, ['slug', 'title', 'body']),
            'lessons' => $lessons->map(fn (array $item): array => Arr::only($item, ['slug', 'title'])),
            // Вопросы по уроку могут быть из любой темы. Привязка хранится как «урок#раздел».
            'questions' => QuestionResource::collection(
                Question::orderBy('category_id')->orderBy('position')->get()
                    ->filter(fn (Question $question): bool => str($question->lesson ?? '')->before('#')->value() === $current['slug'])
                    ->values()
            )->resolve(),
        ]);
    }
}
