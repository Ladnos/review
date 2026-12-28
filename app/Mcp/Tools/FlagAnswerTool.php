<?php

namespace App\Mcp\Tools;

use App\Models\Question;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Name('flag_answer')]
#[Title('Пометить сомнительный ответ')]
#[Description('Помечает ответ в базе как сомнительный, если в нём нашлась возможная ошибка. Пометку видно на сайте. Пустая note снимает пометку.')]
class FlagAnswerTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        Question::whereKey($data['question_id'])->update(['flag' => ($data['note'] ?? '') === '' ? null : $data['note']]);

        return Response::structured(['question_id' => $data['question_id'], 'flagged' => ($data['note'] ?? '') !== '']);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question_id' => $schema->integer()->required(),
            'note' => $schema->string()->description('Что именно неверно и ссылка на документацию.'),
        ];
    }
}
