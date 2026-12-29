<?php

namespace App\Mcp;

use App\Models\Question;
use App\Support\StudyPlan;

/** Готовит вопрос для агента так, чтобы ответ не попал в разговор раньше времени. */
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
            // В поиске ошибок название раздела подсказало бы ответ: оно придёт вместе с ключом.
            'theory' => $question->type === 'review' ? null : self::theory($question),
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
            'theory' => self::theory($question),
            'origin' => $question->origin,
            'flag' => $question->flag,
        ], fn (mixed $value): bool => ! empty($value));
    }

    /** @return array{lesson: string, title: string, section: string}|null Раздел урока, где это объяснено. */
    private static function theory(Question $question): ?array
    {
        if ($question->lesson === null) {
            return null;
        }

        [$slug, $section] = explode('#', $question->lesson, 2);
        $title = collect(StudyPlan::lessons())->firstWhere('slug', $slug)['title'] ?? $slug;

        return ['lesson' => $slug, 'title' => $title, 'section' => $section];
    }
}
