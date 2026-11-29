<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Читает вопросы из database/data/questions/*.php.
 * Используется сидером (наполнение БД) и командой questions:export (статическая версия для GitHub Pages).
 */
class QuestionBank
{
    /** @return list<array{slug: string, name: string, questions: list<array{key: string, question: string, answer: string, level: string}>}> */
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
                    'questions' => array_map(fn ($item) => [
                        // Стабильный ключ: по нему сохраняются отметки «выучено».
                        'key' => $data['slug'].':'.substr(md5($item['q']), 0, 12),
                        'question' => trim($item['q']),
                        'answer' => trim($item['a']),
                        'level' => $item['level'] ?? 'middle',
                    ], $data['questions']),
                ];
            })
            ->values()
            ->all();
    }
}
