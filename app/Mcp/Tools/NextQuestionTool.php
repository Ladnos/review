<?php

namespace App\Mcp\Tools;

use App\Mcp\QuestionPresenter;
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
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('next_question')]
#[Title('Следующий вопрос')]
#[Description('Следующий вопрос тренировки: сначала то, что пора повторить, потом новое по урокам, которые уже пройдены по плану. В поле theory — раздел урока, где это объяснено. Ответа в результате нет. Для заданий укажите type.')]
class NextQuestionTool extends Tool
{
    public function handle(Request $request, Trainer $trainer): ResponseFactory|Response
    {
        $data = $request->validate([
            'topic' => ['nullable', 'string', Rule::exists('categories', 'slug')],
            'type' => ['nullable', Rule::in(Question::TYPES)],
            'level' => ['nullable', Rule::in(Question::LEVELS)],
            'except_ids' => ['nullable', 'array'],
            'except_ids.*' => ['integer'],
        ]);

        $question = $trainer->next($data['topic'] ?? null, $data['type'] ?? null, $data['level'] ?? null, $data['except_ids'] ?? []);

        return $question
            ? Response::structured(QuestionPresenter::withoutAnswer($question))
            : Response::text('Под эти условия вопросов не осталось: по пройденным урокам всё спрошено, а срок повторения ещё не подошёл. Предложите отметить день и прочитать следующий урок или выбрать тему явно.');
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'topic' => $schema->string()->description('Тема: bug-hunt, php, oop, patterns, laravel, symfony, yii, db, python, python-web, go, go-web, rabbitmq, websockets, vue-js, react-node, http, security, architecture, devops, ai-agents, terms, algorithms, testing, interview.'),
            'type' => $schema->string()->enum(Question::TYPES)->description('theory — теория, code — задача на код, review — поиск ошибок в коде, design — проектирование.'),
            'level' => $schema->string()->enum(Question::LEVELS),
            'except_ids' => $schema->array()->items($schema->integer())->description('Вопросы, которые пользователь пропустил в этом занятии.'),
        ];
    }
}
