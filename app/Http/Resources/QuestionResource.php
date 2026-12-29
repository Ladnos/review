<?php

namespace App\Http\Resources;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Вопрос или задание целиком, вместе с ответом.
 *
 * @mixin Question
 */
class QuestionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return $this->only([
            'key', 'type', 'title', 'question', 'answer', 'level', 'minutes', 'lesson',
            'source', 'origin', 'hints', 'rubric', 'files', 'run', 'flag',
        ]);
    }
}
