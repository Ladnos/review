<?php

namespace App\Http\Controllers;

use App\Http\Requests\MarkRequest;
use App\Http\Resources\QuestionSummaryResource;
use App\Models\Question;
use App\Support\StudyPlan;
use App\Support\Trainer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * @phpstan-import-type Day from StudyPlan
 */
class DayController extends Controller
{
    /** Главная: первый непройденный день плана. */
    public function today(Trainer $trainer): Response
    {
        $day = $trainer->currentDay();

        return $day ? $this->page($day) : $this->finished();
    }

    public function show(int $week, int $day): Response
    {
        return $this->page($this->find($week, $day));
    }

    public function finished(): Response
    {
        return Inertia::render('PlanFinishedPage');
    }

    public function update(MarkRequest $request, Trainer $trainer, int $week, int $day): RedirectResponse
    {
        $this->find($week, $day);
        $trainer->markDay($week, $day, $request->boolean('done'));

        return back();
    }

    /** @return Day */
    private function find(int $week, int $day): array
    {
        return collect(StudyPlan::days())->first(fn (array $d): bool => $d['week'] === $week && $d['day'] === $day) ?? abort(404);
    }

    /** @param Day $day */
    private function page(array $day): Response
    {
        $plan = StudyPlan::load();
        $lessons = array_column(StudyPlan::lessons(), 'title', 'slug');
        $parts = $day['php'] ? ['Час PHP' => $day['php'], 'Тема дня' => $day] : ['' => $day];
        $tasks = Question::whereIn('key', collect($parts)->flatMap(fn (array $part): array => $this->taskKeys($part)))->get()->keyBy('key');

        return Inertia::render('DayPage', [
            'day' => Arr::only($day, ['week', 'day', 'title']),
            'week' => Arr::except($plan['weeks'][$day['week'] - 1], 'days'),
            'outline' => array_map(fn (array $week): array => [
                'number' => $week['number'],
                'title' => $week['title'],
                'days' => array_column($week['days'], 'title'),
            ], $plan['weeks']),
            'schedule' => $plan['schedule'],
            'parts' => collect($parts)->map(fn (array $part, string $heading): array => [
                'heading' => $heading,
                'do' => $part['do'],
                'lessons' => array_map(fn (string $slug): array => ['slug' => $slug, 'title' => $lessons[$slug]], $part['lessons']),
                'tasks' => QuestionSummaryResource::collection(
                    collect($this->taskKeys($part))->map(fn (string $key): ?Question => $tasks->get($key))->filter()->values()
                )->resolve(),
            ])->values(),
            'questions' => QuestionSummaryResource::collection($this->questionsFor($day))->resolve(),
        ]);
    }

    /**
     * @param  array{tasks: list<string>}  $part
     * @return list<string>
     */
    private function taskKeys(array $part): array
    {
        return array_map(fn (string $slug): string => 'task:'.$slug, $part['tasks']);
    }

    /**
     * Теория на сегодня: вопросы по урокам дня, а если уроков нет — по темам дня из того, что уже прочитано по плану.
     *
     * @param  Day  $day
     * @return Collection<int, Question>
     */
    private function questionsFor(array $day): Collection
    {
        $order = array_flip(Question::LEVELS);
        $today = [...$day['lessons'], ...($day['php']['lessons'] ?? [])];
        $theory = Question::with('category')->where('type', 'theory')->orderBy('position')->get()->toBase()
            ->sortBy(fn (Question $question): int => $order[$question->level])
            ->groupBy(fn (Question $question): string => str($question->lesson ?? '')->before('#')->value());

        $fromLessons = $theory->only($today)->flatten(1);
        if ($fromLessons->isNotEmpty()) {
            return $fromLessons;
        }

        $read = collect(StudyPlan::days())
            ->takeUntil(fn (array $d): bool => [$d['week'], $d['day']] > [$day['week'], $day['day']])
            ->flatMap(fn (array $d): array => [...$d['lessons'], ...($d['php']['lessons'] ?? [])]);

        // По кругу из каждой темы, чтобы первая тема не вытеснила остальные.
        $byTopic = $theory->only(['', ...$read])->flatten(1)
            ->sortBy(fn (Question $question): int => $order[$question->level])
            ->groupBy('category.slug');

        return collect($day['topics'])
            ->flatMap(fn (string $slug): Collection => $byTopic->get($slug, collect())->values()->map(fn (Question $question, int $i): array => [$i, $question]))
            ->sortBy(fn (array $pair): int => $pair[0])
            ->map(fn (array $pair): Question => $pair[1])
            ->values();
    }
}
