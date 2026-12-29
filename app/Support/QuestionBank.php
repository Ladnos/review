<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Читает вопросы из database/data/questions/*.php и задания из database/data/tasks.
 * Используется сидером (наполнение БД) и командой questions:export (статическая версия для GitHub Pages).
 *
 * @phpstan-type Item array{key: string, type: string, title: ?string, question: string, answer: string, level: string, minutes: ?int, source: ?string, lesson: ?string, origin: ?array{name: string, url: string}, hints: list<string>, rubric: list<array{level: string, text: string}>, files: list<array{title: string, name: string, code: string}>, run: ?string}
 */
class QuestionBank
{
    /** @return list<array{slug: string, name: string, questions: list<Item>}> */
    public static function load(): array
    {
        return collect(File::files(database_path('data/questions')))
            ->filter(fn ($f) => $f->getExtension() === 'php')
            ->sortBy(fn ($f) => $f->getFilename())
            ->map(function ($file) {
                $data = require $file->getPathname();

                return [
                    'slug' => $data['slug'],
                    'name' => $data['name'],
                    'questions' => [
                        ...array_map(fn ($item) => self::question($data['slug'], $item), $data['questions']),
                        ...TaskBank::load($data['slug']),
                    ],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array{0: string, 1: string}|null  $origin
     * @return array{name: string, url: string}|null
     */
    public static function origin(?array $origin): ?array
    {
        return $origin === null ? null : ['name' => $origin[0], 'url' => $origin[1]];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return Item
     */
    private static function question(string $slug, array $item): array
    {
        return [
            // Стабильный ключ: по нему сохраняются отметки «выучено».
            'key' => $slug.':'.substr(md5($item['q']), 0, 12),
            'type' => 'theory',
            'title' => null,
            'question' => trim($item['q']),
            'answer' => trim($item['a']),
            'level' => $item['level'] ?? 'middle',
            'minutes' => null,
            'source' => $item['source'] ?? null,
            // Где это объяснено: «тема/урок#Заголовок раздела».
            'lesson' => $item['lesson'] ?? null,
            'origin' => self::origin($item['origin'] ?? null),
            'hints' => [],
            'rubric' => [],
            'files' => [],
            'run' => null,
        ];
    }
}
