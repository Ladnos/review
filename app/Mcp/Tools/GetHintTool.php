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
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('get_hint')]
#[Title('Подсказка')]
#[Description('Одна подсказка к заданию по номеру, начиная с первой. Не раскрывает остальные подсказки и ответ.')]
class GetHintTool extends Tool
{
    public function handle(Request $request): ResponseFactory|Response
    {
        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'number' => ['required', 'integer', 'min:1'],
        ]);
        $hints = Question::findOrFail($data['question_id'])->hints ?? [];

        return isset($hints[$data['number'] - 1])
            ? Response::structured(['hint' => $hints[$data['number'] - 1], 'left' => count($hints) - $data['number']])
            : Response::error('Готовых подсказок больше нет: помоги наводящим вопросом.');
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question_id' => $schema->integer()->required(),
            'number' => $schema->integer()->min(1)->description('Номер подсказки, начиная с 1.')->required(),
        ];
    }
}
