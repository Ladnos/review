<?php

namespace App\Mcp\Tools;

use App\Mcp\QuestionPresenter;
use App\Models\Question;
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
#[Name('find_questions')]
#[Title('Найти вопрос')]
#[Description('Поиск вопросов и заданий по словам, теме или номеру. Ответов в результате нет.')]
class FindQuestionsTool extends Tool
{
    private const LIMIT = 20;

    public function handle(Request $request): ResponseFactory
    {
        $data = $request->validate([
            'question_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:200'],
            'topic' => ['nullable', 'string'],
            'type' => ['nullable', Rule::in(Question::TYPES)],
        ]);
        $words = preg_split('/\s+/u', mb_strtolower(trim($data['search'] ?? '')), flags: PREG_SPLIT_NO_EMPTY);

        // SQLite не умеет сравнивать кириллицу без учёта регистра, поэтому по словам фильтруем в PHP: вопросов всего несколько сотен.
        $found = Question::with('category')
            ->when($data['question_id'] ?? null, fn ($q, int $id) => $q->whereKey($id))
            ->when($data['topic'] ?? null, fn ($q, string $topic) => $q->whereRelation('category', 'slug', $topic))
            ->when($data['type'] ?? null, fn ($q, string $type) => $q->where('type', $type))
            ->orderBy('id')
            ->get()
            ->filter(function (Question $question) use ($words): bool {
                $text = mb_strtolower($question->title.' '.$question->question);

                return collect($words)->every(fn (string $word): bool => str_contains($text, $word));
            });

        return Response::structured([
            'total' => $found->count(),
            'questions' => $found->take(self::LIMIT)->map(fn (Question $question): array => QuestionPresenter::withoutAnswer($question))->values()->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question_id' => $schema->integer()->description('Номер вопроса, если он известен.'),
            'search' => $schema->string()->description('Слова из вопроса или названия задания.'),
            'topic' => $schema->string()->description('Тема: bug-hunt, php, oop, patterns, laravel, symfony, yii, db, python, python-web, go, go-web, rabbitmq, websockets, vue-js, react-node, http, security, architecture, devops, ai-agents, terms, algorithms, testing, interview.'),
            'type' => $schema->string()->enum(Question::TYPES),
        ];
    }
}
