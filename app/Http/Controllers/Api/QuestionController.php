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
            ->get(['id', 'category_id', 'question', 'answer', 'level', 'learned_at'])
            ->map(fn (Question $q) => [
                'id' => $q->id,
                'category_id' => $q->category_id,
                'question' => $q->question,
                'answer' => $q->answer,
                'level' => $q->level,
                'learned' => $q->learned_at !== null,
            ]);

        return response()->json(['categories' => $categories, 'questions' => $questions]);
    }

    public function setLearned(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate(['learned' => ['required', 'boolean']]);

        $question->update(['learned_at' => $data['learned'] ? now() : null]);

        return response()->json(['id' => $question->id, 'learned' => $question->learned_at !== null]);
    }

    public function resetLearned(): JsonResponse
    {
        Question::query()->update(['learned_at' => null]);

        return response()->json(['ok' => true]);
    }
}
