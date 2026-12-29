<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Читает практические задания: каждая папка database/data/tasks/<тема>/<задание> содержит task.php,
 * а у задач с автопроверкой ещё заготовку, эталонное решение и тесты.
 * Эталонные решения прогоняет scripts/verify_bank.py.
 *
 * @phpstan-import-type Item from QuestionBank
 */
class TaskBank
{
    /** Расширение решения => файл с тестами, язык подсветки и команда запуска. */
    private const RUNNERS = [
        'py' => ['test_solution.py', 'python', 'python3 -m pytest -q'],
        'go' => ['solution_test.go', 'go', 'go mod init task; go test -race .'],
        'php' => ['SolutionTest.php', 'php', 'vendor/bin/phpunit --no-configuration SolutionTest.php'],
        'mjs' => ['solution.test.mjs', 'js', 'node --test'],
    ];

    /** @return list<Item> */
    public static function load(string $topic): array
    {
        return array_map(
            fn (string $file): array => self::task($topic, dirname($file)),
            File::glob(database_path("data/tasks/{$topic}/*/task.php")),
        );
    }

    /** @return Item */
    private static function task(string $topic, string $directory): array
    {
        $task = require $directory.'/task.php';
        [$files, $run, $solution, $starter] = self::code($directory);

        return [
            'key' => 'task:'.$topic.'/'.basename($directory),
            'type' => $task['type'] ?? 'code',
            'title' => $task['title'],
            // {{starter}} в условии показывает код заготовки: в заданиях на поиск ошибок его читают до запуска.
            'question' => str_replace('{{starter}}', $starter, trim($task['q'])),
            'answer' => trim(trim($task['a']).$solution),
            'level' => $task['level'],
            'minutes' => $task['minutes'],
            'source' => $task['source'],
            'lesson' => $task['lesson'] ?? null,
            'origin' => QuestionBank::origin($task['origin'] ?? null),
            'hints' => $task['hints'] ?? [],
            'rubric' => array_map(fn (array $point): array => ['level' => $point[0], 'text' => $point[1]], $task['rubric'] ?? []),
            'files' => $files,
            'run' => $run,
        ];
    }

    /** @return array{0: list<array{title: string, name: string, code: string}>, 1: ?string, 2: string, 3: string} */
    private static function code(string $directory): array
    {
        if (File::exists($directory.'/expected.csv')) {
            return [
                [
                    ['title' => 'Ожидаемый результат', 'name' => 'expected.csv', 'code' => File::get($directory.'/expected.csv')],
                    ['title' => 'Учебная база', 'name' => 'schema.sql', 'code' => File::get(dirname($directory).'/schema.sql')],
                ],
                'psql -f schema.sql -f solution.sql --csv',
                self::solution('sql', File::get($directory.'/solution.sql')),
                '',
            ];
        }

        foreach (self::RUNNERS as $extension => [$tests, $language, $command]) {
            if (File::exists("{$directory}/{$tests}")) {
                return [
                    [
                        ['title' => 'Заготовка', 'name' => "solution.{$extension}", 'code' => File::get("{$directory}/starter.{$extension}")],
                        ['title' => 'Тесты', 'name' => $tests, 'code' => File::get("{$directory}/{$tests}")],
                    ],
                    $command,
                    self::solution($language, File::get("{$directory}/solution.{$extension}")),
                    self::block($language, File::get("{$directory}/starter.{$extension}")),
                ];
            }
        }

        return [[], null, '', ''];
    }

    private static function solution(string $language, string $code): string
    {
        return "\n\n**Эталонное решение**\n\n".self::block($language, $code);
    }

    private static function block(string $language, string $code): string
    {
        return "```{$language}\n".trim($code)."\n```";
    }
}
