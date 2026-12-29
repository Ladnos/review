<?php

return [
    'title' => 'Кейс «Курьер», часть 1: найди проблемы в контроллере',
    'level' => 'middle',
    'type' => 'review',
    'minutes' => 25,
    'source' => 'https://laravel.com/docs/13.x/cache',
    'lesson' => 'bug-hunt/01-method#Что искать в Laravel',
    'origin' => ['По мотивам твоего прошлого собеса', ''],
    'q' => <<<'MD'
Страница профиля курьера показывает имя, статистику и последние доставки. Данные:

- `couriers` — своя таблица, Eloquent-модель `Courier`;
- `ext_deliveries` — доставки, которые **пишет напрямую в базу внешний сервис**. Тип транспорта в `raw_vehicle_type` приходит как попало: `Bike`, `bike `, `NULL`;
- два внешних HTTP-сервиса: рейтинг и риск мошенничества (виден только аналитикам).

```php
class CourierController extends Controller
{
    public function show($id)
    {
        $courier = Courier::find($id);

        $deliveries = Cache::rememberForever("courier:$id:deliveries", function () use ($id) {
            return DB::table('ext_deliveries')->where('courier_id', $id)->get();
        });

        $rating = Http::get("https://rating.internal/couriers/$id")->json();
        $risk = Http::get("https://risk.internal/couriers/$id")->json();

        return response()->json([
            'courier' => $courier,
            'stats' => [
                'total' => $deliveries->count(),
                'on_time_rate' => $deliveries->where('on_time', true)->count() / $deliveries->count() * 100,
                'by_vehicle' => $deliveries->groupBy('raw_vehicle_type')->map->count(),
            ],
            'recent' => $deliveries->take(20),
            'rating' => $rating['score'],
            'risk' => $risk,
        ]);
    }
}

// Сброс кеша
class DeliveryObserver
{
    public function saved(Delivery $delivery): void
    {
        Cache::forget("courier:{$delivery->courier_id}:deliveries");
    }
}
```

За 10 минут вслух перечислите проблемы. Для каждой: **что сломается**, **насколько это серьёзно**, **как чинить**. Начните с самых опасных.
MD,
    'hints' => ['Сработает ли observer, если строку вставил другой сервис?', 'Что будет с курьером, у которого 400 000 доставок? А с новым, у которого их ноль?', 'Сколько ждёт пользователь, если сервис риска завис?', 'Кто может открыть этот адрес и что он увидит в ответе?'],
    'rubric' => [
        ['critical', 'Кеш навсегда + observer: внешняя запись не вызывает события Eloquent, данные устареют навсегда'],
        ['critical', 'Риск мошенничества и модель целиком уходят любому: нет Policy и API Resource'],
        ['critical', 'Вся история грузится в память; считать нужно в базе'],
        ['critical', 'HTTP без таймаута и обработки ошибок: чужой сбой роняет страницу'],
        ['middle', '`find` возвращает `null`: нужен `findOrFail` или route model binding, чтобы вышло 404'],
        ['middle', '`take(20)` без сортировки — это не последние доставки'],
        ['middle', 'Деление на ноль у нового курьера'],
        ['middle', 'Два запроса идут по очереди, хотя независимы: `Http::pool`'],
        ['middle', 'Грязные типы транспорта дают разные группы'],
        ['plus', 'Сначала задаёт вопросы: какая нагрузка, насколько свежими должны быть данные'],
    ],
    'a' => <<<'MD'
Сильный ответ не просто перечисляет проблемы, а **сортирует их по риску**: утечка данных, вечно неверные цифры, падение страницы, затем производительность и стиль.

Ключевое место — кеш. События Eloquent срабатывают только при сохранении **через модель**. Внешний сервис пишет SQL-запросом, и `saved` никогда не вызовется. Не сработает он и при массовом `Delivery::where(...)->update(...)`.

Деление `0 / 0` в PHP 8 бросает `DivisionByZeroError`, то есть новый курьер получит 500.
MD,
];
