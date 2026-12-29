<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\StudyPlan;
use App\Support\Trainer;
use Inertia\Inertia;
use Inertia\Response;

class ProgressController extends Controller
{
    public function __invoke(Trainer $trainer): Response
    {
        return Inertia::render('ProgressPage', [
            'progress' => $trainer->progress(),
            'topics' => Category::orderBy('position')->withCount('questions')->get()->map(fn (Category $category): array => [
                ...$category->only(['slug', 'name']),
                'total' => $category->questions_count,
            ]),
            'passingScore' => Trainer::PASSING_SCORE,
            'totalDays' => count(StudyPlan::days()),
        ]);
    }
}
