<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\StudyPlan;
use App\Support\Trainer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudyController extends Controller
{
    /** План, уроки и прогресс одним ответом. Путь к проекту нужен для готовых настроек агента. */
    public function index(Trainer $trainer): JsonResponse
    {
        return response()->json([
            'plan' => StudyPlan::load(),
            'lessons' => StudyPlan::lessons(),
            'completed_days' => $trainer->completedDays(),
            'progress' => $trainer->progress(),
            'project_path' => base_path(),
        ]);
    }

    public function markDay(Request $request, Trainer $trainer, int $week, int $day): JsonResponse
    {
        $data = $request->validate(['completed' => ['required', 'boolean']]);
        abort_unless(collect(StudyPlan::days())->contains(fn (array $d): bool => $d['week'] === $week && $d['day'] === $day), 404);

        $trainer->markDay($week, $day, (bool) $data['completed']);

        return response()->json(['completed_days' => $trainer->completedDays()]);
    }
}
