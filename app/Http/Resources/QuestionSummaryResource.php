<?php

namespace App\Http\Resources;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Вопрос в списке: без ответа и условия.
 *
 * @mixin Question
 */
class QuestionSummaryResource extends JsonResource
{
    /** @return array{key: string, type: string, title: string, level: string, minutes: ?int, lesson: ?string, flagged: bool} */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'type' => $this->type,
            'title' => $this->title ?? $this->question,
            'level' => $this->level,
            'minutes' => $this->minutes,
            'lesson' => $this->lesson,
            'flagged' => $this->flag !== null,
        ];
    }
}
