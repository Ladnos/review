<?php

namespace App\Mcp\Tools;

use App\Mcp\QuestionPresenter;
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
#[Name('get_answer_key')]
#[Title('Проверенный ответ')]
#[Description('Проверенный ответ, критерии оценки и источник. Вызывайте только после того, как пользователь ответил или сам попросил показать ответ.')]
class GetAnswerKeyTool extends Tool
{
    public function handle(Request $request): ResponseFactory
    {
        $data = $request->validate(['question_id' => ['required', 'integer', 'exists:questions,id']]);

        return Response::structured(QuestionPresenter::answerKey(Question::findOrFail($data['question_id'])));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question_id' => $schema->integer()->required(),
        ];
    }
}
