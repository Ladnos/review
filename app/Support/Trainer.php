<?php

namespace App\Support;

use App\Models\Attempt;
use App\Models\Category;
use App\Models\CompletedDay;
use App\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Логика тренажёра: что спросить дальше, когда повторить и какой общий прогресс.
 *
 * @phpstan-import-type Day from StudyPlan
 */
class Trainer
{
    /** Оценка, с которой ответ считается уровнем middle. */
    public const PASSING_SCORE = 4;

    /** Через сколько дней повторить после каждого подряд удачного ответа. */
    private const INTERVALS = [1, 3, 7, 16, 35, 70];

    /** После скольких удачных ответов вопрос считается выученным. */
    private const LEARNED_BOX = 3;

    /**
     * Следующий вопрос: сначала то, чему подошёл срок, затем новое по урокам текущего дня и по пройденным раньше.
     * О том, что ещё не проходили, спрашиваем, только если тему или вид задания выбрали явно.
     *
     * @param  list<int>  $exceptIds
     */
    public function next(?string $topic = null, ?string $type = null, ?string $level = null, array $exceptIds = []): ?Question
    {
        $query = fn (): Builder => Question::query()
            ->with('category')
            ->whereNotIn('id', $exceptIds)
            ->when($topic, fn (Builder $q) => $q->whereRelation('category', 'slug', $topic))
            ->when($type, fn (Builder $q) => $q->where('type', $type))
            ->when($level, fn (Builder $q) => $q->where('level', $level));

        $due = $query()->where('due_at', '<=', now())->orderBy('due_at')->orderBy('id')->first();
        if ($due) {
            return $due;
        }

        // Без явного типа новыми бывают только вопросы по теории: задания назначает план.
        $new = fn (): Builder => $query()
            ->whereNull('due_at')
            ->whereNull('learned_at')
            ->unless($type, fn (Builder $q) => $q->where('type', 'theory'))
            ->orderByRaw("CASE level WHEN 'junior' THEN 0 WHEN 'middle' THEN 1 ELSE 2 END")
            ->orderBy('position')
            ->orderBy('id');

        $day = $this->currentDay();
        $today = $day ? StudyPlan::lessonSlugs($day) : [];
        $studied = fn (): Builder => $new()->where(fn (Builder $q) => $this->aboutLessons($q, $this->studiedLessons())->orWhereNull('lesson'));
        $isChosen = $topic || ($type && $type !== 'theory');

        return ($today ? $new()->where(fn (Builder $q) => $this->aboutLessons($q, $today))->first() : null)
            ?? ($day ? $studied()->whereRelation('category', fn (Builder $q) => $q->whereIn('slug', $day['topics']))->first() : null)
            ?? $studied()->first()
            ?? ($isChosen ? $new()->first() : null);
    }

    /**
     * Сохраняет ответ с оценкой и назначает следующее повторение.
     *
     * @param  array{answer: string, score: int, feedback: string, mode?: string, missed?: list<string>}  $data
     */
    public function record(Question $question, array $data): Attempt
    {
        return DB::transaction(function () use ($question, $data): Attempt {
            $attempt = $question->attempts()->create($data);

            [$box, $days] = match (true) {
                $data['score'] >= self::PASSING_SCORE => $this->nextInterval($question->box),
                $data['score'] === 3 => [$question->box, 2],
                default => [0, 1],
            };

            $question->update([
                'box' => $box,
                'due_at' => today()->addDays($days),
                'learned_at' => match (true) {
                    $data['score'] <= 2 => null,
                    $box >= self::LEARNED_BOX => $question->learned_at ?? now(),
                    default => $question->learned_at,
                },
            ]);

            return $attempt;
        });
    }

    /** @return Day|null Первый непройденный день плана. */
    public function currentDay(): ?array
    {
        $completed = $this->completedDays();

        foreach (StudyPlan::days() as $day) {
            if (! in_array("{$day['week']}-{$day['day']}", $completed, true)) {
                return $day;
            }
        }

        return null;
    }

    /** @return list<string> Пройденные дни в виде «неделя-день». */
    public function completedDays(): array
    {
        return CompletedDay::orderBy('week')->orderBy('day')->get()
            ->map(fn (CompletedDay $day): string => "{$day->week}-{$day->day}")
            ->all();
    }

    public function markDay(int $week, int $day, bool $completed): void
    {
        if ($completed) {
            CompletedDay::firstOrCreate(['week' => $week, 'day' => $day]);
        } else {
            CompletedDay::where(['week' => $week, 'day' => $day])->delete();
        }
    }

    /**
     * Отметки, которые меняет сам человек, и срок повторения: их видят все страницы сайта.
     *
     * @return array{learned: list<string>, answered: list<string>, completedDays: list<string>, due: int}
     */
    public function marks(): array
    {
        return [
            'learned' => Question::whereNotNull('learned_at')->pluck('key')->all(),
            'answered' => Question::whereNotNull('due_at')->pluck('key')->all(),
            'completedDays' => $this->completedDays(),
            'due' => $this->dueCount(),
        ];
    }

    public function dueCount(): int
    {
        return Question::where('due_at', '<=', now())->count();
    }

    /**
     * @return array{
     *     due: int,
     *     answered: int,
     *     total: int,
     *     topics: list<array{slug: string, name: string, total: int, answered: int, learned: int, score: ?float}>,
     *     attempts: list<array{id: int, question_id: int, title: string, topic: string, mode: string, answer: string, score: int, feedback: string, missed: list<string>, created_at: string}>
     * }
     */
    public function progress(int $attemptsLimit = 30): array
    {
        // Для оценки темы берём только последнюю попытку по каждому вопросу: старые ошибки не тянут её вниз.
        $latest = Attempt::whereIn('id', Attempt::selectRaw('MAX(id)')->groupBy('question_id'))
            ->with('question:id,category_id')
            ->get()
            ->groupBy('question.category_id');

        $topics = Category::orderBy('position')
            ->withCount(['questions', 'questions as learned_count' => fn (Builder $q) => $q->whereNotNull('learned_at')])
            ->get()
            ->map(fn (Category $category): array => [
                'slug' => $category->slug,
                'name' => $category->name,
                'total' => $category->questions_count,
                'answered' => $latest->get($category->id)?->count() ?? 0,
                'learned' => $category->learned_count,
                'score' => $latest->has($category->id) ? round($latest[$category->id]->avg('score'), 1) : null,
            ]);

        return [
            'due' => $this->dueCount(),
            'answered' => $topics->sum('answered'),
            'total' => $topics->sum('total'),
            'topics' => $topics->all(),
            'attempts' => Attempt::with('question.category')->latest('id')->limit($attemptsLimit)->get()
                ->map(fn (Attempt $attempt): array => [
                    'id' => $attempt->id,
                    'question_id' => $attempt->question_id,
                    'title' => $attempt->question->title ?? $attempt->question->question,
                    'topic' => $attempt->question->category->name,
                    'mode' => $attempt->mode,
                    'answer' => $attempt->answer,
                    'score' => $attempt->score,
                    'feedback' => $attempt->feedback,
                    'missed' => $attempt->missed ?? [],
                    'created_at' => $attempt->created_at->toIso8601String(),
                ])->all(),
        ];
    }

    /** @return list<string> Уроки по текущий день включительно и уроки дней, отмеченных раньше срока. */
    private function studiedLessons(): array
    {
        $current = $this->currentDay();
        $completed = $this->completedDays();

        return collect(StudyPlan::days())
            ->filter(fn (array $day): bool => $day === $current || in_array("{$day['week']}-{$day['day']}", $completed, true))
            ->flatMap(fn (array $day): array => StudyPlan::lessonSlugs($day))
            ->values()
            ->all();
    }

    /**
     * @param  Builder<Question>  $query
     * @param  list<string>  $lessons
     * @return Builder<Question>
     */
    private function aboutLessons(Builder $query, array $lessons): Builder
    {
        foreach ($lessons as $lesson) {
            $query->orWhereLike('lesson', "{$lesson}#%");
        }

        return $query;
    }

    /** @return array{0: int, 1: int} Новый номер интервала и число дней до повторения. */
    private function nextInterval(int $box): array
    {
        $next = min($box + 1, count(self::INTERVALS));

        return [$next, self::INTERVALS[$next - 1]];
    }
}
