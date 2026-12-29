<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Читает учебный план (database/data/plan.php) и уроки (database/data/lessons/<тема>/*.md).
 *
 * @phpstan-type PhpHour array{lessons: list<string>, tasks: list<string>, do: string}
 * @phpstan-type Day array{week: int, day: int, title: string, topics: list<string>, lessons: list<string>, tasks: list<string>, do: string, php: ?PhpHour}
 */
class StudyPlan
{
    /**
     * @return array{
     *     schedule: list<array{minutes: int, title: string, text: string}>,
     *     weeks: list<array{number: int, title: string, goal: string, project: string, extra: string, days: list<Day>}>
     * }
     */
    public static function load(): array
    {
        $plan = require database_path('data/plan.php');

        foreach ($plan['weeks'] as $weekIndex => &$week) {
            $week = ['number' => $weekIndex + 1] + $week;
            foreach ($week['days'] as $dayIndex => &$day) {
                $day = ['week' => $weekIndex + 1, 'day' => $dayIndex + 1] + $day + ['php' => null];
            }
            unset($day);
        }
        unset($week);

        return $plan;
    }

    /** @return list<Day> */
    public static function days(): array
    {
        return collect(self::load()['weeks'])->flatMap(fn (array $week): array => $week['days'])->all();
    }

    /**
     * @param  Day  $day
     * @return list<string> Все уроки дня вместе с часом PHP.
     */
    public static function lessonSlugs(array $day): array
    {
        return [...$day['lessons'], ...($day['php']['lessons'] ?? [])];
    }

    /** Раздел урока: заголовок «## …» и текст до следующего такого заголовка. */
    public static function section(string $body, string $heading): ?string
    {
        $section = [];
        $isCode = false;

        foreach (explode("\n", $body) as $line) {
            $isCode = str_starts_with($line, '```') ? ! $isCode : $isCode;

            if (! $isCode && str_starts_with($line, '## ')) {
                if ($section) {
                    break;
                }
                $section = $line === "## {$heading}" ? [$line] : [];
            } elseif ($section) {
                $section[] = $line;
            }
        }

        return $section ? trim(implode("\n", $section)) : null;
    }

    /** @return list<array{slug: string, topic: string, title: string, body: string}> */
    public static function lessons(): array
    {
        return array_map(function (string $file): array {
            $topic = basename(dirname($file));
            [$heading, $body] = explode("\n", File::get($file), 2);

            return [
                'slug' => $topic.'/'.basename($file, '.md'),
                'topic' => $topic,
                'title' => Str::after($heading, '# '),
                'body' => trim($body),
            ];
        }, File::glob(database_path('data/lessons/*/*.md')));
    }
}
