<?php

namespace App\Mcp;

use App\Models\Question;

/** Готовит вопрос для Claude так, чтобы ответ не попал в разговор раньше времени. */
class QuestionPresenter
{
    /** @return array<string, mixed> */
    public static function withoutAnswer(Question $question): array
    {
        return array_filter([
            'question_id' => $question->id,
            'topic' => $question->category->name,
            'type' => $question->type,
            'level' => $question->level,
            'title' => $question->title,
            'question' => $question->question,
            'minutes' => $question->minutes,
            'hints_available' => count($question->hints ?? []),
            'has_tests' => ! empty($question->files),
            'is_repeat' => $question->due_at !== null,
        ], fn (mixed $value): bool => $value !== null);
    }

    /** @return array<string, mixed> */
    public static function answerKey(Question $question): array
    {
        return array_filter([
            'question_id' => $question->id,
            'question' => $question->question,
            'answer' => $question->answer,
            'rubric' => $question->rubric,
            'hints' => $question->hints,
            'source' => $question->source,
            'origin' => $question->origin,
            'flag' => $question->flag,
        ], fn (mixed $value): bool => ! empty($value));
    }
}
