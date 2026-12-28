<?php

namespace App\Mcp\Tools;

use App\Models\Attempt;
use App\Models\Question;
use App\Support\Trainer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('record_answer')]
#[Title('Сохранить ответ')]
#[Description('Сохраняет ответ пользователя с оценкой и комментарием и назначает дату повторения. Вызывайте после каждого разобранного ответа.')]
class RecordAnswerTool extends Tool
{
    public function handle(Request $request, Trainer $trainer): ResponseFactory
    {
        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'answer' => ['required', 'string', 'max:20000'],
            'score' => ['required', 'integer', 'between:1,5'],
            'feedback' => ['required', 'string', 'max:5000'],
            'missed' => ['nullable', 'array', 'max:20'],
            'missed.*' => ['string', 'max:500'],
            'mode' => ['nullable', Rule::in(Attempt::MODES)],
        ]);
        $question = Question::findOrFail($data['question_id']);

        $trainer->record($question, [
            ...collect($data)->except('question_id')->all(),
            'mode' => $data['mode'] ?? 'text',
            'missed' => $data['missed'] ?? [],
        ]);

        return Response::structured([
            'saved' => true,
            'repeat_on' => $question->due_at->toDateString(),
            'learned' => $question->learned_at !== null,
            'due_questions' => $trainer->dueCount(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question_id' => $schema->integer()->required(),
            'answer' => $schema->string()->description('Ответ пользователя своими словами или код. Для устного ответа — краткий пересказ.')->required(),
            'score' => $schema->integer()->min(1)->max(5)->description('1 — не знает, 2 — серьёзные ошибки, 3 — основа верна, но есть пробелы, 4 — уровень middle, 5 — отлично.')->required(),
            'feedback' => $schema->string()->description('Комментарий: что верно, что упущено, как ответить лучше.')->required(),
            'missed' => $schema->array()->items($schema->string())->description('Короткий список упущенных мыслей.'),
            'mode' => $schema->string()->enum(Attempt::MODES)->description('text, voice или code.'),
        ];
    }
}
