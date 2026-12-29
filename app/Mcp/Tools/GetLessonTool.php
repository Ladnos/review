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
#[Description('Текст урока теории или одного его раздела. Без slug возвращает список всех уроков. Раздел для вопроса указан в его поле theory.')]
class GetLessonTool extends Tool
{
    public function handle(Request $request): ResponseFactory|Response
    {
        $data = $request->validate(['slug' => ['nullable', 'string'], 'section' => ['nullable', 'string']]);
        $lessons = collect(StudyPlan::lessons());

        if (empty($data['slug'])) {
            return Response::structured(['lessons' => $lessons->map(fn (array $lesson): array => Arr::only($lesson, ['slug', 'title']))->all()]);
        }

        $lesson = $lessons->firstWhere('slug', $data['slug']);

        if (! $lesson) {
            return Response::error('Такого урока нет. Вызовите без slug, чтобы увидеть список.');
        }

        $text = empty($data['section']) ? $lesson['body'] : StudyPlan::section($lesson['body'], $data['section']);

        return $text === null
            ? Response::error('Такого раздела в уроке нет. Вызовите без section, чтобы получить урок целиком.')
            : Response::text("# {$lesson['title']}\n\n{$text}");
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('Например, python/01-start.'),
            'section' => $schema->string()->description('Точное название раздела, например «Окружение». Без него вернётся весь урок.'),
        ];
    }
}
