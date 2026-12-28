<?php

namespace App\Mcp\Tools;

use App\Support\StudyPlan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('get_lesson')]
#[Title('Урок')]
#[Description('Текст урока теории. Без slug возвращает список всех уроков.')]
class GetLessonTool extends Tool
{
    public function handle(Request $request): ResponseFactory|Response
    {
        $data = $request->validate(['slug' => ['nullable', 'string']]);
        $lessons = collect(StudyPlan::lessons());

        if (empty($data['slug'])) {
            return Response::structured(['lessons' => $lessons->map(fn (array $lesson): array => Arr::only($lesson, ['slug', 'title']))->all()]);
        }

        $lesson = $lessons->firstWhere('slug', $data['slug']);

        return $lesson
            ? Response::text("# {$lesson['title']}\n\n{$lesson['body']}")
            : Response::error('Такого урока нет. Вызовите без slug, чтобы увидеть список.');
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('Например, python/01-start.'),
        ];
    }
}
