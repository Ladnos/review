<?php

namespace App\Mcp\Tools;

use App\Models\Question;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Name('start_practice')]
#[Title('Начать задачу на код')]
#[Description('Создаёт на компьютере папку с заготовкой и тестами для задачи на код и возвращает путь и команду запуска. Уже начатое решение не перезаписывает.')]
class StartPracticeTool extends Tool
{
    public function handle(Request $request): ResponseFactory|Response
    {
        $data = $request->validate(['question_id' => ['required', 'integer', 'exists:questions,id']]);
        $question = Question::findOrFail($data['question_id']);

        if (! $question->files) {
            return Response::error('У этого задания нет автотестов: решайте его в разговоре.');
        }

        $directory = storage_path('app/practice/'.Str::after($question->key, 'task:'));
        File::ensureDirectoryExists($directory);
        foreach ($question->files as $file) {
            if (! File::exists("{$directory}/{$file['name']}")) {
                File::put("{$directory}/{$file['name']}", $file['code']);
            }
        }

        return Response::structured([
            'directory' => $directory,
            'files' => array_column($question->files, 'name'),
            'run' => str_replace('vendor/bin', base_path('vendor/bin'), $question->run),
        ]);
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
