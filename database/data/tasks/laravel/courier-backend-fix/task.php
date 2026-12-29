<?php

return [
    'title' => 'Кейс «Курьер», часть 2: перепиши контроллер',
    'level' => 'middle',
    'type' => 'code',
    'language' => 'php',
    'minutes' => 60,
    'source' => 'https://laravel.com/docs/13.x/http-client#concurrent-requests',
    'lesson' => 'bug-hunt/02-traps#Observer не сбросил кеш',
    'origin' => ['По мотивам твоего прошлого собеса', ''],
    'q' => <<<'MD'
Исправьте контроллер из части 1. Пишите в своём Laravel-проекте или прямо в редакторе без запуска, но код должен быть реальным.

Требования:

- статистика считается одним агрегирующим запросом, без загрузки всей истории;
- последние 20 доставок отдельным запросом;
- кеш с разумным временем жизни; объясните выбор числа;
- внешние сервисы опрашиваются параллельно, с таймаутом; при сбое страница открывается, а поле приходит как `null`;
- риск видят только пользователи с правом `viewRisk`;
- ответ собирает API Resource, лишние поля не утекают;
- тест на три случая: обычный ответ, упавший сервис рейтинга, чужой пользователь без права на риск.
MD,
    'hints' => ['`COUNT(*)` и `SUM(CASE WHEN ... THEN 1 ELSE 0 END)` в одном `selectRaw`.', 'В `Http::pool` при ошибке соединения вместо ответа приходит **объект исключения**.', '`Cache::flexible` отдаёт старое значение и обновляет его в фоне.', '`Http::fake()` и `Http::preventStrayRequests()` в тестах.'],
    'rubric' => [
        ['critical', 'Агрегаты в SQL, сортировка и `limit` в SQL'],
        ['critical', 'Таймаут и обработка сбоя каждого внешнего сервиса'],
        ['critical', 'Проверка права до запроса или до выдачи данных о риске'],
        ['middle', 'Кеш с TTL; данные о риске не попадают в общий кеш'],
        ['middle', 'Нет деления на ноль; типы транспорта нормализуются в одном месте'],
        ['middle', 'Тонкий контроллер, логика в сервисе'],
        ['middle', 'Тесты проверяют сбой, а не только счастливый путь'],
        ['plus', 'Называет нужный индекс: `(courier_id, delivered_at)`'],
    ],
    'a' => <<<'MD'
Один из вариантов:

```php
final class CourierProfile
{
    /** @return array{total: int, on_time_rate: float|null} */
    public function stats(Courier $courier): array
    {
        return Cache::flexible("courier:{$courier->id}:stats", [60, 300], function () use ($courier): array {
            $row = DB::table('ext_deliveries')
                ->where('courier_id', $courier->id)
                ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN on_time THEN 1 ELSE 0 END) AS on_time')
                ->first();

            return [
                'total' => (int) $row->total,
                'on_time_rate' => $row->total > 0 ? round($row->on_time / $row->total * 100, 1) : null,
            ];
        });
    }

    /** @return array{rating: float|null, risk: string|null} */
    public function external(Courier $courier, bool $withRisk): array
    {
        $responses = Http::pool(fn (Pool $pool) => array_filter([
            $pool->as('rating')->timeout(2)->get("https://rating.internal/couriers/{$courier->id}"),
            $withRisk ? $pool->as('risk')->timeout(2)->get("https://risk.internal/couriers/{$courier->id}") : null,
        ]));

        $value = function (string $key, string $field) use ($responses): mixed {
            $response = $responses[$key] ?? null;

            return $response instanceof Response && $response->successful() ? $response->json($field) : null;
        };

        return ['rating' => $value('rating', 'score'), 'risk' => $value('risk', 'level')];
    }
}
```

`Cache::flexible(..., [60, 300])`: минуту значение свежее, ещё четыре отдаётся старое, а обновление идёт после отправки ответа.

Проверка `instanceof Response` обязательна: при ошибке соединения в массиве лежит исключение, и вызов `successful()` на нём упадёт.

Право проверяет контроллер: `$request->user()->can('viewRisk', $courier)`.
MD,
];
