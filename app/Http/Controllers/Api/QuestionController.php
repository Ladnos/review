<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    /** Все категории и вопросы одним ответом: база небольшая, фильтрация и поиск идут на клиенте. */
    public function index(): JsonResponse
    {
        $categories = Category::orderBy('position')->get(['id', 'slug', 'name']);

        $questions = Question::orderBy('category_id')->orderBy('position')
            ->get()
            ->map(fn (Question $q) => [
                ...$q->only([
                    'id', 'key', 'category_id', 'type', 'title', 'question', 'answer', 'level',
                    'minutes', 'source', 'lesson', 'origin', 'hints', 'rubric', 'files', 'run', 'flag',
                ]),
                'learned' => $q->learned_at !== null,
                'answered' => $q->due_at !== null,
            ]);

        return response()->json(['categories' => $categories, 'questions' => $questions]);
    }

    public function setLearned(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate(['learned' => ['required', 'boolean']]);

        // Снятая отметка возвращает вопрос в новые: тренажёр задаст его снова.
        $question->update($data['learned'] ? ['learned_at' => now()] : ['learned_at' => null, 'box' => 0, 'due_at' => null]);

        return response()->json(['id' => $question->id, 'learned' => $question->learned_at !== null]);
    }

    public function resetLearned(): JsonResponse
    {
        Question::query()->update(['learned_at' => null, 'box' => 0, 'due_at' => null]);

        return response()->json(['ok' => true]);
    }
}
