<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Читает учебный план (database/data/plan.php) и уроки (database/data/lessons/<тема>/*.md). */
class StudyPlan
{
    /**
     * @return array{
     *     schedule: list<array{minutes: int, title: string, text: string}>,
     *     weeks: list<array{number: int, title: string, goal: string, project: string, days: list<array{week: int, day: int, title: string, lessons: list<string>, tasks: list<string>, topics: list<string>, do: string}>}>
     * }
     */
    public static function load(): array
    {
        $plan = require database_path('data/plan.php');

        foreach ($plan['weeks'] as $weekIndex => &$week) {
            $week = ['number' => $weekIndex + 1] + $week;
            foreach ($week['days'] as $dayIndex => &$day) {
                $day = ['week' => $weekIndex + 1, 'day' => $dayIndex + 1] + $day;
            }
            unset($day);
        }
        unset($week);

        return $plan;
    }

    /** @return list<array{week: int, day: int, title: string, lessons: list<string>, tasks: list<string>, topics: list<string>, do: string}> */
    public static function days(): array
    {
        return collect(self::load()['weeks'])->flatMap(fn (array $week): array => $week['days'])->all();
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
