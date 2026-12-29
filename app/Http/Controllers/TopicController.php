<?php

namespace App\Http\Controllers;

use App\Http\Resources\QuestionSummaryResource;
use App\Models\Category;
use App\Support\StudyPlan;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class TopicController extends Controller
{
    public function index(): Response
    {
        $lessons = array_count_values(array_column(StudyPlan::lessons(), 'topic'));

        return Inertia::render('TopicsPage', [
            'topics' => Category::orderBy('position')->withCount('questions')->get()->map(fn (Category $category): array => [
                ...$category->only(['slug', 'name']),
                'lessons' => $lessons[$category->slug] ?? 0,
                'questions' => $category->questions_count,
            ]),
        ]);
    }

    public function show(Category $category): Response
    {
        return Inertia::render('TopicPage', [
            'topic' => $category->only(['slug', 'name']),
            'lessons' => collect(StudyPlan::lessons())->where('topic', $category->slug)
                ->map(fn (array $lesson): array => Arr::only($lesson, ['slug', 'title']))->values(),
            'questions' => QuestionSummaryResource::collection($category->questions()->orderBy('position')->get())->resolve(),
        ]);
    }
}
